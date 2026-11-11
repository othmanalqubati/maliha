<?php

namespace App\Models;

use App\Models\Concerns\CatalogLookup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Color extends Model
{
    use CatalogLookup;

    protected array $translatable = ['name'];

    protected $fillable = ['name', 'slug', 'hex', 'sort_order', 'is_active'];

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** لون فاتح يحتاج إطارًا ليظهر على الخلفية الفاتحة. */
    public function isLight(): bool
    {
        $hex = ltrim($this->hex, '#');
        [$r, $g, $b] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 200;
    }
}
