<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** سجل حركات المخزون — للإضافة فقط، لا يُعدَّل ولا يُحذف. */
class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'product_variant_id', 'type', 'stock_change', 'reserved_change', 'stock_after', 'reserved_after',
        'reason', 'user_id', 'order_id',
    ];

    protected function casts(): array
    {
        return ['type' => StockMovementType::class];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
