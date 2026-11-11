<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Enums\SaleMode;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Color;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductModel;
use App\Models\Size;
use App\Services\Catalog\InventoryService;
use App\Services\Catalog\ProductIndexer;
use App\Support\DemoBagArt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * كتالوج توضيحي لتجربة المتجر قبل توفر المنتجات الحقيقية.
 * المنتجات معلَّمة is_sample وتظهر في «جاهزية الإطلاق» حتى تُستبدل أو تُؤرشف.
 * الصور رسومات توضيحية وليست صور منتجات حقيقية. الأسعار والمخزون أمثلة.
 *
 * التشغيل: php artisan db:seed --class=DemoCatalogSeeder
 */
class DemoCatalogSeeder extends Seeder
{
    public function run(InventoryService $inventory, ProductIndexer $indexer): void
    {
        $categories = $this->lookup(Category::class, [
            'handbags' => ['شنط يد', 'Handbags'],
            'shoulder' => ['شنط كتف', 'Shoulder bags'],
            'crossbody' => ['شنط كروس', 'Crossbody bags'],
            'evening' => ['كلتش وسهرة', 'Clutches & evening'],
        ]);

        $models = $this->lookup(ProductModel::class, [
            'tote' => ['توت', 'Tote'],
            'crossbody' => ['كروس', 'Crossbody'],
            'clutch' => ['كلتش', 'Clutch'],
            'hobo' => ['هوبو', 'Hobo'],
            'mini' => ['ميني بيد علوية', 'Mini top-handle'],
        ]);

        $materials = $this->lookup(Material::class, [
            'faux-leather' => ['جلد صناعي', 'Faux leather'],
            'canvas' => ['كانفاس', 'Canvas'],
            'velvet' => ['مخمل', 'Velvet'],
        ]);

        $sizes = $this->lookup(Size::class, [
            'small' => ['صغير', 'Small'],
            'medium' => ['وسط', 'Medium'],
            'large' => ['كبير', 'Large'],
        ]);

        $palette = [
            'maliha-green' => ['أخضر مليحة', 'Maliha green', '#0E4A3A'],
            'black' => ['أسود', 'Black', '#1D2622'],
            'beige' => ['بيج', 'Beige', '#D9C3A0'],
            'ivory' => ['عاجي', 'Ivory', '#F1EADC'],
            'burgundy' => ['عنابي', 'Burgundy', '#6E2233'],
            'dusty-rose' => ['وردي ترابي', 'Dusty rose', '#C98F86'],
            'navy' => ['كحلي', 'Navy', '#1F2D4A'],
            'brown' => ['بني', 'Brown', '#6B4630'],
        ];
        $colors = [];
        $i = 0;
        foreach ($palette as $slug => [$ar, $en, $hex]) {
            $colors[$slug] = Color::firstOrCreate(['slug' => $slug], ['name' => ['ar' => $ar, 'en' => $en], 'hex' => $hex, 'sort_order' => $i++]);
        }

        $care = [
            'ar' => "تُمسح بقطعة قماش جافة وناعمة.\nتُحفظ بعيدًا عن الشمس المباشرة والرطوبة، ويُفضَّل حشوها بالورق للحفاظ على شكلها.",
            'en' => "Wipe with a soft, dry cloth.\nStore away from direct sunlight and humidity; stuff with paper to keep its shape.",
        ];

        $products = $this->products();

        foreach ($products as $index => $p) {
            if (Product::where('slug', $p['slug'])->exists()) {
                continue;
            }

            $product = new Product([
                'category_id' => $categories[$p['category']]->id,
                'product_model_id' => $models[$p['model']]->id,
                'name' => $p['name'],
                'slug' => $p['slug'],
                'short_description' => $p['short'],
                'description' => $p['description'],
                'dimensions' => $p['dimensions'],
                'care' => $care,
                'base_price' => $p['price'],
                'status' => ProductStatus::Active,
                'is_featured' => $p['featured'] ?? false,
                'sort_order' => $index,
            ]);
            $product->is_sample = true;
            $product->published_at = now()->subDays(count($products) - $index);
            $product->save();

            foreach ($p['variants'] as $vi => $v) {
                $variant = $product->variants()->create([
                    'sku' => strtoupper('DEMO-'.$p['code'].'-'.($v['size'] ?? 'OS').'-'.$v['color']),
                    'color_id' => $colors[$v['color']]->id,
                    'size_id' => isset($v['size']) ? $sizes[$v['size']]->id : null,
                    'material_id' => $materials[$p['material']]->id,
                    'price_delta' => $v['delta'] ?? 0,
                    'sale_mode' => $v['mode'],
                    'prep_days_min' => $v['prep'][0],
                    'prep_days_max' => $v['prep'][1],
                    'is_customizable' => $p['customizable'] ?? false,
                    'is_active' => true,
                    'sort_order' => $vi,
                ]);

                if (($v['stock'] ?? 0) > 0) {
                    $inventory->adjust($variant, $v['stock'], StockMovementType::Initial, 'رصيد توضيحي', null);
                }
            }

            // صورتان توضيحيتان لكل لون
            $imageOrder = 0;
            foreach (collect($p['variants'])->pluck('color')->unique() as $colorSlug) {
                foreach ([1 => '#EDE6D8', 2 => '#DCE7E1'] as $n => $bg) {
                    $path = "products/demo/{$p['slug']}-{$colorSlug}-{$n}.svg";
                    Storage::disk('public')->put($path, DemoBagArt::svg($p['shape'], $palette[$colorSlug][2], $bg, $n));
                    $product->images()->create([
                        'color_id' => $colors[$colorSlug]->id,
                        'path_large' => $path, 'path_medium' => $path, 'path_thumb' => $path,
                        'width' => 800, 'height' => 1000,
                        'alt' => [
                            'ar' => 'رسم توضيحي: '.$p['name']['ar'].' — '.$palette[$colorSlug][0],
                            'en' => 'Illustration: '.$p['name']['en'].' — '.$palette[$colorSlug][1],
                        ],
                        'sort_order' => $imageOrder++,
                    ]);
                }
            }

            $indexer->reindex($product->fresh());
        }
    }

    /** @return array<string, Model> */
    private function lookup(string $class, array $items): array
    {
        $out = [];
        $i = 0;
        foreach ($items as $slug => [$ar, $en]) {
            $out[$slug] = $class::firstOrCreate(['slug' => $slug], ['name' => ['ar' => $ar, 'en' => $en], 'sort_order' => $i++]);
        }

        return $out;
    }

    private function products(): array
    {
        $dims = fn (string $ar, string $en) => ['ar' => $ar."\n(أبعاد توضيحية)", 'en' => $en."\n(Illustrative dimensions)"];

        return [
            [
                'slug' => 'maliha-tote', 'code' => 'TOT', 'shape' => 'tote', 'category' => 'handbags', 'model' => 'tote', 'material' => 'faux-leather',
                'name' => ['ar' => 'توت مليحة', 'en' => 'Maliha Tote'],
                'short' => ['ar' => 'شنطة يد واسعة بمقبضين للاستخدام اليومي.', 'en' => 'A roomy two-handle bag for every day.'],
                'description' => ['ar' => "تصميم واسع بمقبضين وجيب داخلي، يتسع لأغراضك اليومية.\n\nمتوفرة بمقاسين، وبعض الألوان تُجهَّز حسب الطلب.", 'en' => "A roomy design with two handles and an inner pocket that fits your everyday essentials.\n\nAvailable in two sizes; some colours are made to order."],
                'dimensions' => $dims("وسط: 34 × 28 × 13 سم\nكبير: 40 × 32 × 15 سم", "Medium: 34 × 28 × 13 cm\nLarge: 40 × 32 × 15 cm"),
                'price' => 28000, 'featured' => true, 'customizable' => true,
                'variants' => [
                    ['color' => 'maliha-green', 'size' => 'medium', 'mode' => SaleMode::Ready, 'stock' => 6, 'prep' => [1, 2]],
                    ['color' => 'maliha-green', 'size' => 'large', 'mode' => SaleMode::Ready, 'stock' => 3, 'prep' => [1, 2], 'delta' => 4000],
                    ['color' => 'black', 'size' => 'medium', 'mode' => SaleMode::Ready, 'stock' => 2, 'prep' => [1, 2]],
                    ['color' => 'beige', 'size' => 'medium', 'mode' => SaleMode::MadeToOrder, 'prep' => [5, 8]],
                    ['color' => 'beige', 'size' => 'large', 'mode' => SaleMode::MadeToOrder, 'prep' => [6, 9], 'delta' => 4000],
                ],
            ],
            [
                'slug' => 'daily-crossbody', 'code' => 'CRS', 'shape' => 'crossbody', 'category' => 'crossbody', 'model' => 'crossbody', 'material' => 'faux-leather',
                'name' => ['ar' => 'كروس اليومية', 'en' => 'Everyday Crossbody'],
                'short' => ['ar' => 'شنطة كروس عملية بغطاء وحزام قابل للتعديل.', 'en' => 'A practical flap crossbody with an adjustable strap.'],
                'description' => ['ar' => 'شنطة صغيرة بغطاء أمامي وحزام طويل قابل للتعديل، مناسبة للخروج السريع.', 'en' => 'A compact bag with a front flap and a long adjustable strap — ideal for quick outings.'],
                'dimensions' => $dims('24 × 18 × 8 سم — طول الحزام حتى 120 سم', '24 × 18 × 8 cm — strap up to 120 cm'),
                'price' => 19500, 'featured' => true,
                'variants' => [
                    ['color' => 'black', 'mode' => SaleMode::Ready, 'stock' => 10, 'prep' => [1, 1]],
                    ['color' => 'burgundy', 'mode' => SaleMode::Ready, 'stock' => 2, 'prep' => [1, 2]],
                    ['color' => 'ivory', 'mode' => SaleMode::MadeToOrder, 'prep' => [4, 6]],
                ],
            ],
            [
                'slug' => 'velvet-evening-clutch', 'code' => 'CLT', 'shape' => 'clutch', 'category' => 'evening', 'model' => 'clutch', 'material' => 'velvet',
                'name' => ['ar' => 'كلتش السهرة المخملية', 'en' => 'Velvet Evening Clutch'],
                'short' => ['ar' => 'كلتش بغطاء مثلث وسلسلة يد رفيعة.', 'en' => 'An envelope clutch with a slim wrist chain.'],
                'description' => ['ar' => 'كلتش للمناسبات بغطاء مثلث وقفل معدني صغير، مع سلسلة يد قابلة للفصل.', 'en' => 'An occasion clutch with an envelope flap, a small metal clasp and a detachable wrist chain.'],
                'dimensions' => $dims('26 × 15 × 4 سم', '26 × 15 × 4 cm'),
                'price' => 22000,
                'variants' => [
                    ['color' => 'navy', 'mode' => SaleMode::Ready, 'stock' => 4, 'prep' => [1, 2]],
                    ['color' => 'burgundy', 'mode' => SaleMode::MadeToOrder, 'prep' => [7, 10]],
                    ['color' => 'maliha-green', 'mode' => SaleMode::Ready, 'stock' => 0, 'prep' => [1, 2]],
                ],
            ],
            [
                'slug' => 'soft-hobo', 'code' => 'HOB', 'shape' => 'hobo', 'category' => 'shoulder', 'model' => 'hobo', 'material' => 'faux-leather',
                'name' => ['ar' => 'هوبو ناعمة', 'en' => 'Soft Hobo'],
                'short' => ['ar' => 'شنطة كتف بانسيابية ناعمة وحزام عريض.', 'en' => 'A slouchy shoulder bag with a wide strap.'],
                'description' => ['ar' => 'شكل هلالي انسيابي يُحمل على الكتف بحزام عريض مريح.', 'en' => 'A soft crescent shape carried on the shoulder with a comfortable wide strap.'],
                'dimensions' => $dims('36 × 30 × 12 سم', '36 × 30 × 12 cm'),
                'price' => 31000,
                'variants' => [
                    ['color' => 'brown', 'mode' => SaleMode::Ready, 'stock' => 5, 'prep' => [1, 2]],
                    ['color' => 'beige', 'mode' => SaleMode::Ready, 'stock' => 3, 'prep' => [1, 2]],
                    ['color' => 'dusty-rose', 'mode' => SaleMode::MadeToOrder, 'prep' => [5, 7]],
                ],
            ],
            [
                'slug' => 'mini-top-handle', 'code' => 'MIN', 'shape' => 'mini', 'category' => 'handbags', 'model' => 'mini', 'material' => 'faux-leather',
                'name' => ['ar' => 'ميني بيد علوية', 'en' => 'Mini Top-Handle'],
                'short' => ['ar' => 'شنطة صغيرة أنيقة بيد علوية وحزام إضافي.', 'en' => 'A small, polished top-handle bag with an extra strap.'],
                'description' => ['ar' => 'تصميم صغير بيد علوية وغطاء أمامي، مع حزام إضافي لحملها على الكتف.', 'en' => 'A small design with a top handle and front flap, plus an extra strap for shoulder wear.'],
                'dimensions' => $dims('22 × 17 × 9 سم', '22 × 17 × 9 cm'),
                'price' => 24500, 'customizable' => true,
                'variants' => [
                    ['color' => 'dusty-rose', 'size' => 'small', 'mode' => SaleMode::Ready, 'stock' => 4, 'prep' => [1, 2]],
                    ['color' => 'ivory', 'size' => 'small', 'mode' => SaleMode::Ready, 'stock' => 1, 'prep' => [1, 2]],
                    ['color' => 'maliha-green', 'size' => 'small', 'mode' => SaleMode::MadeToOrder, 'prep' => [5, 8]],
                ],
            ],
            [
                'slug' => 'canvas-tote', 'code' => 'CNV', 'shape' => 'tote', 'category' => 'handbags', 'model' => 'tote', 'material' => 'canvas',
                'name' => ['ar' => 'توت كانفاس', 'en' => 'Canvas Tote'],
                'short' => ['ar' => 'توت خفيفة للاستخدام اليومي والسفر.', 'en' => 'A light tote for daily use and travel.'],
                'description' => ['ar' => 'شنطة توت خفيفة بمقبضين، مناسبة للجامعة والعمل والسفر.', 'en' => 'A light two-handle tote, great for university, work and travel.'],
                'dimensions' => $dims('38 × 34 × 12 سم', '38 × 34 × 12 cm'),
                'price' => 15000,
                'variants' => [
                    ['color' => 'ivory', 'mode' => SaleMode::Ready, 'stock' => 12, 'prep' => [1, 1]],
                    ['color' => 'beige', 'mode' => SaleMode::Ready, 'stock' => 8, 'prep' => [1, 1]],
                ],
            ],
            [
                'slug' => 'chain-crossbody', 'code' => 'CHN', 'shape' => 'crossbody', 'category' => 'crossbody', 'model' => 'crossbody', 'material' => 'faux-leather',
                'name' => ['ar' => 'كروس بسلسلة', 'en' => 'Chain Crossbody'],
                'short' => ['ar' => 'كروس صغيرة تُجهَّز حسب الطلب.', 'en' => 'A small crossbody made to order.'],
                'description' => ['ar' => 'كروس صغيرة بغطاء أمامي وحزام سلسلة، تُجهَّز بعد تأكيد الطلب.', 'en' => 'A small flap crossbody with a chain strap, made after your order is confirmed.'],
                'dimensions' => $dims('20 × 14 × 6 سم', '20 × 14 × 6 cm'),
                'price' => 21000,
                'variants' => [
                    ['color' => 'black', 'mode' => SaleMode::MadeToOrder, 'prep' => [6, 9]],
                    ['color' => 'maliha-green', 'mode' => SaleMode::MadeToOrder, 'prep' => [6, 9]],
                ],
            ],
            [
                'slug' => 'quilted-shoulder-bag', 'code' => 'QLT', 'shape' => 'hobo', 'category' => 'shoulder', 'model' => 'hobo', 'material' => 'faux-leather',
                'name' => ['ar' => 'شنطة كتف مبطّنة', 'en' => 'Quilted Shoulder Bag'],
                'short' => ['ar' => 'شنطة كتف بحزام مريح وتصميم هادئ.', 'en' => 'A shoulder bag with a comfortable strap and a calm design.'],
                'description' => ['ar' => 'شنطة كتف متوسطة الحجم بحزام مريح، تناسب الإطلالات اليومية والرسمية.', 'en' => 'A medium shoulder bag with a comfortable strap that suits both daily and formal looks.'],
                'dimensions' => $dims('32 × 24 × 10 سم', '32 × 24 × 10 cm'),
                'price' => 27000, 'featured' => true,
                'variants' => [
                    ['color' => 'black', 'mode' => SaleMode::Ready, 'stock' => 7, 'prep' => [1, 2]],
                    ['color' => 'maliha-green', 'mode' => SaleMode::Ready, 'stock' => 5, 'prep' => [1, 2]],
                ],
            ],
        ];
    }
}
