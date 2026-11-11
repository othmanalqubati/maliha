<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    use HasTranslations;

    protected array $translatable = ['alt'];

    protected $fillable = ['color_id', 'path_large', 'path_medium', 'path_thumb', 'width', 'height', 'alt', 'sort_order'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function url(string $size = 'medium'): string
    {
        $path = match ($size) {
            'large' => $this->path_large,
            'thumb' => $this->path_thumb,
            default => $this->path_medium,
        };

        return Storage::disk('public')->url($path);
    }

    public function srcset(): string
    {
        if ($this->path_large === $this->path_thumb) {
            return ''; // صور SVG التوضيحية بمقاس واحد
        }

        return $this->url('thumb').' 400w, '.$this->url('medium').' 800w, '.$this->url('large').' 1600w';
    }

    public function altText(Product $product): string
    {
        return $this->tr('alt') ?: $product->tr('name');
    }
}
