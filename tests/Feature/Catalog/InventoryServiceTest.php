<?php

namespace Tests\Feature\Catalog;

use App\Enums\StockMovementType;
use App\Models\InventoryMovement;
use App\Services\Catalog\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    private InventoryService $inventory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inventory = app(InventoryService::class);
    }

    public function test_adjustment_updates_stock_and_records_movement_with_reason(): void
    {
        $variant = $this->product()->variants->first();

        $this->inventory->adjust($variant, 3, StockMovementType::Restock, 'دفعة جديدة');

        $this->assertSame(8, $variant->fresh()->stock);
        $this->assertDatabaseHas('inventory_movements', [
            'product_variant_id' => $variant->id, 'type' => 'restock', 'stock_change' => 3, 'stock_after' => 8, 'reason' => 'دفعة جديدة',
        ]);
    }

    public function test_manual_adjustment_requires_a_reason(): void
    {
        $variant = $this->product()->variants->first();

        $this->expectException(ValidationException::class);
        $this->inventory->adjust($variant, -1, StockMovementType::Damage, '  ');
    }

    public function test_stock_cannot_go_negative_or_below_reserved(): void
    {
        $variant = $this->product([], [['stock' => 5, 'reserved' => 3]])->variants->first();

        try {
            $this->inventory->adjust($variant, -3, StockMovementType::Adjustment, 'جرد');
            $this->fail('Expected below-reserved adjustment to be rejected');
        } catch (ValidationException) {
        }

        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(0, InventoryMovement::count());

        $this->inventory->adjust($variant, -2, StockMovementType::Adjustment, 'جرد');
        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_reservation_never_oversells_the_last_piece(): void
    {
        $variant = $this->product([], [['stock' => 1]])->variants->first();

        // عميلتان تطلبان آخر قطعة: الأولى تنجح والثانية تُرفض
        $this->assertTrue($this->inventory->reserve($variant, 1, orderId: 101));
        $this->assertFalse($this->inventory->reserve($variant, 1, orderId: 102));

        $fresh = $variant->fresh();
        $this->assertSame(1, $fresh->reserved);
        $this->assertSame(0, $fresh->available());
        $this->assertSame('out_of_stock', $fresh->availability());
    }

    public function test_release_and_commit_keep_stock_consistent(): void
    {
        $variant = $this->product([], [['stock' => 4]])->variants->first();

        $this->inventory->reserve($variant, 3, orderId: 1);
        $this->inventory->release($variant, 1, orderId: 1, reason: 'إلغاء جزئي');
        $this->assertSame(2, $variant->fresh()->reserved);

        $this->inventory->commit($variant, 2, orderId: 1);
        $fresh = $variant->fresh();
        $this->assertSame(2, $fresh->stock);
        $this->assertSame(0, $fresh->reserved);

        $types = InventoryMovement::orderBy('id')->pluck('type')->map->value->all();
        $this->assertSame(['reservation', 'reservation_release', 'sale'], $types);
    }
}
