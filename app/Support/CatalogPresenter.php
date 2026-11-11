<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;

/**
 * تحويل بيانات الكتالوج إلى نصوص وبيانات عرض بلغة الصفحة.
 */
class CatalogPresenter
{
    public static function days(int $min, int $max): string
    {
        return $min === $max
            ? trans_choice('catalog.days', $max, ['count' => $max])
            : __('catalog.days_range', ['min' => $min, 'max' => $max]);
    }

    /** نص مدة التجهيز للاختيار الفعلي — منفصل دائمًا عن مدة التوصيل. */
    public static function prepText(ProductVariant $variant): string
    {
        return match ($variant->availability()) {
            'ready' => $variant->prep_days_max <= 1
                ? __('catalog.prep.ready_same')
                : __('catalog.prep.ready', ['days' => self::days(max(1, $variant->prep_days_min), $variant->prep_days_max)]),
            'made_to_order' => __('catalog.prep.made', ['days' => self::days($variant->prep_days_min, $variant->prep_days_max)]),
            default => '',
        };
    }

    /** بيانات المتغيرات لواجهة اختيار الخيارات في صفحة المنتج (Alpine). */
    public static function variantsPayload(Product $product): array
    {
        return $product->storefrontVariants()->map(fn (ProductVariant $v) => [
            'id' => $v->id,
            'sku' => $v->sku,
            'color' => $v->color_id,
            'size' => $v->size_id,
            'material' => $v->material_id,
            'price' => (float) $v->unitPrice(),
            'priceText' => money($v->unitPrice()),
            'availability' => $v->availability(),
            'availabilityText' => __('catalog.availability.'.$v->availability()),
            'lowText' => $v->availability() === 'ready' && $v->available() <= 3 ? __('catalog.only_left', ['count' => $v->available()]) : null,
            'maxQty' => $v->availability() === 'ready' ? min(10, $v->available()) : ($v->availability() === 'made_to_order' ? 10 : 0),
            'prepText' => self::prepText($v),
            'options' => $v->optionsLabel(),
        ])->values()->all();
    }

    public static function imagesPayload(Product $product): array
    {
        return $product->images->map(fn (ProductImage $img) => [
            'id' => $img->id,
            'color' => $img->color_id,
            'thumb' => $img->url('thumb'),
            'medium' => $img->url('medium'),
            'large' => $img->url('large'),
            'srcset' => $img->srcset(),
            'alt' => $img->altText($product),
            'w' => $img->width,
            'h' => $img->height,
        ])->values()->all();
    }

    /** الخيارات المتاحة فعليًا (من المتغيرات النشطة) مرتبة. */
    public static function optionGroups(Product $product): array
    {
        $variants = $product->storefrontVariants();
        $groups = [];

        foreach (['color' => 'color', 'size' => 'size', 'material' => 'material'] as $key => $relation) {
            $items = $variants->pluck($relation)->filter()->unique('id')->sortBy('sort_order')->values();
            if ($items->isNotEmpty()) {
                $groups[$key] = $items->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->tr('name'),
                    'hex' => $m->hex ?? null,
                    'light' => $key === 'color' ? $m->isLight() : false,
                ])->all();
            }
        }

        return $groups;
    }

    /** بيانات Schema.org للمنتج (تحسين الظهور في محركات البحث). */
    public static function jsonLd(Product $product): array
    {
        $variants = $product->storefrontVariants();
        $availability = match (true) {
            $product->hasReadyStock() => 'https://schema.org/InStock',
            $product->hasMadeToOrder() => 'https://schema.org/PreOrder',
            default => 'https://schema.org/OutOfStock',
        };

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->tr('name'),
            'description' => $product->tr('short_description') ?: str($product->tr('description'))->limit(300)->value(),
            'sku' => $variants->first()?->sku,
            'image' => $product->images->map(fn ($i) => $i->url('large'))->values()->all(),
            'brand' => ['@type' => 'Brand', 'name' => setting('general.store_name')],
            'offers' => [
                '@type' => 'AggregateOffer',
                'priceCurrency' => setting('store.currency_code'),
                'lowPrice' => (float) $product->min_price,
                'highPrice' => (float) $product->max_price,
                'offerCount' => $variants->count(),
                'availability' => $availability,
            ],
        ]);
    }
}
