<?php

namespace Tests\Concerns;

use App\Enums\ProductStatus;
use App\Enums\SaleMode;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\ProductIndexer;

trait CreatesCatalog
{
    protected function color(string $slug = 'green', string $ar = 'أخضر', string $hex = '#0E4A3A'): Color
    {
        return Color::firstOrCreate(['slug' => $slug], ['name' => ['ar' => $ar, 'en' => ucfirst($slug)], 'hex' => $hex]);
    }

    protected function product(array $attributes = [], array $variants = [['stock' => 5]]): Product
    {
        $product = new Product(array_merge([
            'name' => ['ar' => 'شنطة اختبار', 'en' => 'Test bag'],
            'slug' => 'test-bag-'.uniqid(),
            'base_price' => 10000,
            'status' => ProductStatus::Active,
            'category_id' => Category::firstOrCreate(['slug' => 'bags'], ['name' => ['ar' => 'شنط', 'en' => 'Bags']])->id,
        ], $attributes));
        $product->published_at = $attributes['published_at'] ?? now()->subDay();
        $product->save();

        foreach ($variants as $i => $v) {
            $variant = new ProductVariant(array_merge([
                'sku' => 'SKU-'.uniqid().$i,
                'sale_mode' => SaleMode::Ready,
                'prep_days_min' => 1,
                'prep_days_max' => 2,
                'is_active' => true,
            ], collect($v)->except('stock', 'reserved')->all()));
            $variant->product()->associate($product);
            $variant->stock = $v['stock'] ?? 0;
            $variant->reserved = $v['reserved'] ?? 0;
            $variant->save();
        }

        app(ProductIndexer::class)->reindex($product->fresh());

        return $product->fresh(['variants']);
    }
}
