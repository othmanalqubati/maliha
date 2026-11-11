<?php

namespace App\Models;

use App\Models\Concerns\CatalogLookup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use CatalogLookup;

    protected $table = 'categories';

    protected array $translatable = ['name', 'description'];

    protected $fillable = ['name', 'slug', 'description', 'sort_order', 'is_active'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
