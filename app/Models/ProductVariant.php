<?php

namespace App\Models;

use App\Enums\SaleMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * المتغير = تركيبة فعلية (لون/مقاس/خامة) لها SKU وسعر ومخزون وحالة بيع ومدة تجهيز خاصة.
 * المخزون (stock/reserved) لا يُعدَّل مباشرة — فقط عبر App\Services\Catalog\InventoryService.
 */
class ProductVariant extends Model
{
    use LogsActivity;

    protected $fillable = [
        'sku', 'color_id', 'size_id', 'material_id', 'price_delta', 'low_stock_threshold',
        'sale_mode', 'prep_days_min', 'prep_days_max', 'is_customizable', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sale_mode' => SaleMode::class,
            'price_delta' => 'decimal:2',
            'stock' => 'integer',
            'reserved' => 'integer',
            'low_stock_threshold' => 'integer',
            'prep_days_min' => 'integer',
            'prep_days_max' => 'integer',
            'is_customizable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class)->latest('id');
    }

    public function available(): int
    {
        return max(0, $this->stock - $this->reserved);
    }

    /** سعر الوحدة قبل أي عروض: سعر المنتج + الفرق، ولا يقل عن صفر. */
    public function unitPrice(): string
    {
        $price = bcadd((string) $this->product->base_price, (string) $this->price_delta, 2);

        return bccomp($price, '0', 2) < 0 ? '0.00' : $price;
    }

    /**
     * التوفر الفعلي المعروض للعميل:
     * ready (جاهز ومتوفر) | made_to_order (يُجهّز بعد التأكيد) | out_of_stock (جاهز لكن نفد) | unavailable
     */
    public function availability(): string
    {
        if (! $this->is_active || $this->sale_mode === SaleMode::Unavailable) {
            return 'unavailable';
        }

        if ($this->sale_mode === SaleMode::MadeToOrder) {
            return 'made_to_order';
        }

        return $this->available() > 0 ? 'ready' : 'out_of_stock';
    }

    public function isPurchasable(): bool
    {
        return in_array($this->availability(), ['ready', 'made_to_order'], true);
    }

    public function effectiveLowStockThreshold(): int
    {
        return $this->low_stock_threshold ?? (int) setting('store.low_stock_threshold');
    }

    public function isLowStock(): bool
    {
        return $this->sale_mode === SaleMode::Ready && $this->is_active
            && $this->available() <= $this->effectiveLowStockThreshold();
    }

    public function scopeLowStock(Builder $query): void
    {
        $default = (int) setting('store.low_stock_threshold');

        $query->where('sale_mode', SaleMode::Ready)
            ->where('is_active', true)
            ->whereRaw('(CAST(stock AS SIGNED) - CAST(reserved AS SIGNED)) <= COALESCE(low_stock_threshold, ?)', [$default]);
    }

    /** وصف الخيارات: «أخضر · كبير · جلد صناعي» */
    public function optionsLabel(?string $locale = null): string
    {
        return collect([$this->color, $this->size, $this->material])
            ->filter()
            ->map(fn ($m) => $m->tr('name', $locale))
            ->join(' · ');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('products')
            ->logOnly(['sku', 'price_delta', 'sale_mode', 'prep_days_min', 'prep_days_max', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
