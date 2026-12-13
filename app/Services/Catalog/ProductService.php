<?php

namespace App\Services\Catalog;

use App\Authorization\Permissions;
use App\Enums\ProductStatus;
use App\Enums\SaleMode;
use App\Enums\StockMovementType;
use App\Models\Concerns\HasTranslations;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Slug;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * حفظ المنتجات والمتغيرات مع تطبيق قيود الصلاحيات على الخادم:
 *  - تعديل الأسعار يتطلب products.pricing (دور المحتوى يعدّل البيانات دون الأسعار).
 *  - الرصيد الافتتاحي يتطلب inventory.adjust ويُسجَّل كحركة مخزون.
 */
class ProductService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ProductIndexer $indexer,
    ) {}

    /** @param array<string, mixed> $data بيانات مُتحقق منها */
    public function saveProduct(?Product $product, array $data, User $actor): Product
    {
        return DB::transaction(function () use ($product, $data, $actor) {
            $product ??= new Product;
            $canPrice = $actor->can(Permissions::PRODUCTS_PRICING);

            $translated = ['name', 'short_description', 'description', 'dimensions', 'care', 'meta_title', 'meta_description'];
            foreach ($translated as $field) {
                if (array_key_exists($field, $data)) {
                    $product->{$field} = HasTranslations::cleanTranslations($data[$field]);
                }
            }

            $product->fill([
                'category_id' => $data['category_id'] ?? null,
                'product_model_id' => $data['product_model_id'] ?? null,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            if ($canPrice && array_key_exists('base_price', $data)) {
                $product->base_price = $data['base_price'];
            } elseif (! $product->exists) {
                $product->base_price = 0;
            }

            $product->slug = Slug::unique(Product::class, $product->name, $product->id, $data['slug'] ?? null);

            $status = ProductStatus::from($data['status'] ?? ProductStatus::Draft->value);
            if ($status === ProductStatus::Active && (float) $product->base_price <= 0) {
                throw ValidationException::withMessages([
                    'form.status' => 'لا يمكن نشر منتج بدون سعر. يحدد السعر من لديه صلاحية الأسعار.',
                ]);
            }

            $product->status = $status;
            if ($status === ProductStatus::Active && ! $product->published_at) {
                $product->published_at = now();
            }

            $product->save();
            $this->indexer->reindex($product->fresh());

            return $product;
        });
    }

    /** @param array<string, mixed> $data */
    public function saveVariant(Product $product, ?ProductVariant $variant, array $data, User $actor): ProductVariant
    {
        return DB::transaction(function () use ($product, $variant, $data, $actor) {
            $isNew = ! $variant;
            $variant ??= new ProductVariant;
            $variant->product()->associate($product);

            $duplicate = ProductVariant::query()
                ->where('product_id', $product->id)
                ->when($variant->exists, fn ($q) => $q->whereKeyNot($variant->id))
                ->where(fn ($q) => $data['color_id'] ? $q->where('color_id', $data['color_id']) : $q->whereNull('color_id'))
                ->where(fn ($q) => $data['size_id'] ? $q->where('size_id', $data['size_id']) : $q->whereNull('size_id'))
                ->where(fn ($q) => $data['material_id'] ? $q->where('material_id', $data['material_id']) : $q->whereNull('material_id'))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages(['variant.color_id' => 'يوجد متغير بنفس اللون والمقاس والخامة لهذا المنتج.']);
            }

            $saleMode = SaleMode::from($data['sale_mode']);

            $variant->fill([
                'sku' => strtoupper(trim($data['sku'])),
                'color_id' => $data['color_id'] ?: null,
                'size_id' => $data['size_id'] ?: null,
                'material_id' => $data['material_id'] ?: null,
                'low_stock_threshold' => $data['low_stock_threshold'] === '' || $data['low_stock_threshold'] === null ? null : (int) $data['low_stock_threshold'],
                'sale_mode' => $saleMode,
                'prep_days_min' => (int) $data['prep_days_min'],
                'prep_days_max' => (int) $data['prep_days_max'],
                'is_customizable' => (bool) ($data['is_customizable'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            if ($actor->can(Permissions::PRODUCTS_PRICING)) {
                $variant->price_delta = filled($data['price_delta'] ?? null) ? $data['price_delta'] : 0;
            } elseif ($isNew) {
                $variant->price_delta = 0;
            }

            $variant->save();

            $initial = (int) ($data['initial_stock'] ?? 0);
            if ($isNew && $initial > 0) {
                if (! $actor->can(Permissions::INVENTORY_ADJUST)) {
                    throw ValidationException::withMessages(['variant.initial_stock' => 'إدخال المخزون يتطلب صلاحية تعديل المخزون.']);
                }

                $this->inventory->adjust($variant, $initial, StockMovementType::Initial, 'رصيد افتتاحي عند إنشاء المتغير', $actor);
            }

            $this->indexer->reindex($product->fresh());

            return $variant;
        });
    }
}
