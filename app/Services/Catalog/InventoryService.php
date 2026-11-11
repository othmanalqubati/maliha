<?php

namespace App\Services\Catalog;

use App\Enums\StockMovementType;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * المصدر الوحيد لتغيير المخزون. كل تغيير:
 *  - داخل معاملة قاعدة بيانات،
 *  - يقفل صف المتغير (SELECT ... FOR UPDATE) لمنع التعارض بين العمليات المتزامنة،
 *  - يُسجَّل في inventory_movements مع السبب والمنفّذ والرصيد بعد الحركة.
 *
 * حجز المخزون للطلبات (المرحلة 2) يستخدم reserve()/release() بتحديث مشروط ذري:
 *   UPDATE ... SET reserved = reserved + q WHERE id = ? AND stock - reserved >= q
 * فإذا لم يتأثر صف، تكون الكمية قد نفدت — ويستحيل بيع آخر قطعة لعميلين.
 */
class InventoryService
{
    /**
     * تعديل يدوي للرصيد الفعلي (توريد، تسوية جرد، تالف، مرتجع، رصيد افتتاحي).
     */
    public function adjust(ProductVariant $variant, int $change, StockMovementType $type, ?string $reason, ?User $user = null): InventoryMovement
    {
        if ($change === 0) {
            throw ValidationException::withMessages(['change' => 'الكمية يجب ألا تكون صفرًا.']);
        }

        if ($type !== StockMovementType::Initial && trim((string) $reason) === '') {
            throw ValidationException::withMessages(['reason' => 'سبب التعديل مطلوب.']);
        }

        return DB::transaction(function () use ($variant, $change, $type, $reason, $user) {
            /** @var ProductVariant $locked */
            $locked = ProductVariant::query()->lockForUpdate()->findOrFail($variant->getKey());

            $newStock = $locked->stock + $change;

            if ($newStock < 0) {
                throw ValidationException::withMessages(['change' => "لا يمكن أن يصبح الرصيد سالبًا (الرصيد الحالي {$locked->stock})."]);
            }

            if ($newStock < $locked->reserved) {
                throw ValidationException::withMessages([
                    'change' => "لا يمكن أن يقل الرصيد عن الكمية المحجوزة لطلبات قائمة ({$locked->reserved}).",
                ]);
            }

            $locked->stock = $newStock;
            $locked->saveQuietly();

            $variant->setRawAttributes($locked->getAttributes(), true);

            return $this->record($locked, $type, $change, 0, $reason, $user?->getKey());
        });
    }

    /**
     * حجز كمية لطلب. يُستدعى داخل معاملة إنشاء الطلب. يرجع false إذا لم تكفِ الكمية.
     */
    public function reserve(ProductVariant $variant, int $quantity, ?int $orderId = null): bool
    {
        if ($quantity <= 0) {
            return false;
        }

        $affected = DB::table('product_variants')
            ->where('id', $variant->getKey())
            ->whereRaw('CAST(stock AS SIGNED) - CAST(reserved AS SIGNED) >= ?', [$quantity])
            ->update(['reserved' => DB::raw('reserved + '.(int) $quantity), 'updated_at' => now()]);

        if ($affected === 0) {
            return false;
        }

        $fresh = $variant->fresh();
        $this->record($fresh, StockMovementType::Reservation, 0, $quantity, null, null, $orderId);

        return true;
    }

    /** تحرير حجز (إلغاء الطلب أو انتهاء مهلة الدفع). */
    public function release(ProductVariant $variant, int $quantity, ?int $orderId = null, ?string $reason = null): void
    {
        DB::transaction(function () use ($variant, $quantity, $orderId, $reason) {
            $locked = ProductVariant::query()->lockForUpdate()->findOrFail($variant->getKey());
            $qty = min($quantity, $locked->reserved);

            if ($qty <= 0) {
                return;
            }

            $locked->reserved -= $qty;
            $locked->saveQuietly();

            $this->record($locked, StockMovementType::ReservationRelease, 0, -$qty, $reason, auth()->id(), $orderId);
        });
    }

    /** تحويل المحجوز إلى مباع عند الشحن: يُخصم من الرصيد ومن المحجوز معًا. */
    public function commit(ProductVariant $variant, int $quantity, ?int $orderId = null): void
    {
        DB::transaction(function () use ($variant, $quantity, $orderId) {
            $locked = ProductVariant::query()->lockForUpdate()->findOrFail($variant->getKey());
            $qty = min($quantity, $locked->reserved, $locked->stock);

            $locked->reserved -= $qty;
            $locked->stock -= $qty;
            $locked->saveQuietly();

            $this->record($locked, StockMovementType::Sale, -$qty, -$qty, null, auth()->id(), $orderId);
        });
    }

    private function record(ProductVariant $variant, StockMovementType $type, int $stockChange, int $reservedChange, ?string $reason, ?int $userId, ?int $orderId = null): InventoryMovement
    {
        return InventoryMovement::create([
            'product_variant_id' => $variant->getKey(),
            'type' => $type,
            'stock_change' => $stockChange,
            'reserved_change' => $reservedChange,
            'stock_after' => $variant->stock,
            'reserved_after' => $variant->reserved,
            'reason' => $reason ? mb_substr(trim($reason), 0, 500) : null,
            'user_id' => $userId,
            'order_id' => $orderId,
        ]);
    }
}
