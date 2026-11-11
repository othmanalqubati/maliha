<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * رفع صور المنتجات: تُعاد معالجة الصورة بالكامل (يزيل أي بيانات أو محتوى مخفي)،
 * وتُحفظ بصيغة WebP بثلاثة مقاسات للتحميل المناسب على الجوال والاتصالات الضعيفة.
 */
class ProductImageService
{
    public const SIZES = ['large' => 1600, 'medium' => 800, 'thumb' => 400];

    public function store(Product $product, UploadedFile $file, ?int $colorId = null): ProductImage
    {
        $manager = new ImageManager(new Driver);
        $base = 'products/'.$product->getKey().'/'.Str::uuid();
        $paths = [];
        $width = $height = null;

        foreach (self::SIZES as $name => $max) {
            $image = $manager->read($file->getRealPath())->orient()->scaleDown(width: $max, height: $max);

            if ($name === 'large') {
                [$width, $height] = [$image->width(), $image->height()];
            }

            $path = "{$base}-{$name}.webp";
            Storage::disk('public')->put($path, (string) $image->toWebp(quality: 82));
            $paths[$name] = $path;
        }

        return $product->images()->create([
            'color_id' => $colorId,
            'path_large' => $paths['large'],
            'path_medium' => $paths['medium'],
            'path_thumb' => $paths['thumb'],
            'width' => $width,
            'height' => $height,
            'sort_order' => (int) $product->images()->max('sort_order') + 1,
        ]);
    }

    public function delete(ProductImage $image): void
    {
        Storage::disk('public')->delete(array_unique([$image->path_large, $image->path_medium, $image->path_thumb]));
        $image->delete();
    }
}
