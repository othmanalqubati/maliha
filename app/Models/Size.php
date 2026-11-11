<?php

namespace App\Models;

use App\Models\Concerns\CatalogLookup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Size extends Model
{
    use CatalogLookup;

    protected $table = 'sizes';

    protected array $translatable = ['name', 'description'];

    protected $fillable = ['name', 'slug', 'description', 'sort_order', 'is_active'];

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }
}
