<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Support\ArabicText;

/**
 * يحدّث الحقول المشتقة للمنتج بعد أي تعديل على المنتج أو متغيراته:
 * نص البحث الموحد (عربي + إنجليزي + SKU + القسم + الموديل + الألوان)، وأدنى/أعلى سعر.
 */
class ProductIndexer
{
    public function reindex(Product $product): void
    {
        $product->loadMissing(['variants.color', 'variants.material', 'category', 'productModel']);

        $active = $product->variants->where('is_active', true);
        $prices = $active->map(fn ($v) => (float) $v->unitPrice());

        $parts = [];
        foreach (['name', 'short_description'] as $field) {
            foreach ((array) $product->{$field} as $text) {
                $parts[] = $text;
            }
        }
        foreach ([$product->category, $product->productModel] as $related) {
            foreach ((array) $related?->name as $text) {
                $parts[] = $text;
            }
        }
        foreach ($product->variants as $variant) {
            $parts[] = $variant->sku;
            foreach ([$variant->color, $variant->material] as $option) {
                foreach ((array) $option?->name as $text) {
                    $parts[] = $text;
                }
            }
        }

        $product->forceFill([
            'search_text' => ArabicText::normalize(implode(' ', array_unique(array_filter($parts)))),
            'min_price' => $prices->min() ?? $product->base_price,
            'max_price' => $prices->max() ?? $product->base_price,
        ])->saveQuietly();
    }
}
