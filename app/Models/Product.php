<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\SaleMode;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Product extends Model
{
    use HasTranslations, LogsActivity;

    protected array $translatable = ['name', 'short_description', 'description', 'dimensions', 'care', 'meta_title', 'meta_description'];

    protected $fillable = [
        'category_id', 'product_model_id', 'name', 'slug', 'short_description', 'description', 'dimensions', 'care',
        'base_price', 'status', 'is_featured', 'sort_order', 'meta_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'base_price' => 'decimal:2',
            'min_price' => 'decimal:2',
            'max_price' => 'decimal:2',
            'is_featured' => 'boolean',
            'is_sample' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function productModel(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class);
    }

    public function variants(): HasMany
    {
        // chaperone: يربط كل متغير بمنتجه تلقائيًا (لحساب السعر دون استعلامات إضافية)
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id')->chaperone();
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function coverImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    /** منتجات ظاهرة في المتجر: نشطة ومنشورة ولها متغير نشط واحد على الأقل. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ProductStatus::Active)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereHas('variants', fn ($q) => $q->where('is_active', true));
    }

    public function isVisible(): bool
    {
        return $this->status === ProductStatus::Active
            && $this->published_at !== null
            && $this->published_at->lte(now())
            && ($this->relationLoaded('variants')
                ? $this->variants->contains('is_active', true)
                : $this->variants()->where('is_active', true)->exists());
    }

    /** المتغيرات القابلة للعرض في المتجر. */
    public function storefrontVariants()
    {
        return $this->variants->where('is_active', true)->values();
    }

    /** هل يتوفر شيء جاهز للشحن الآن؟ */
    public function hasReadyStock(): bool
    {
        return $this->storefrontVariants()->contains(fn (ProductVariant $v) => $v->availability() === 'ready');
    }

    public function hasMadeToOrder(): bool
    {
        return $this->storefrontVariants()->contains(fn (ProductVariant $v) => $v->sale_mode === SaleMode::MadeToOrder);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('products')
            ->logOnly(['name', 'slug', 'base_price', 'status', 'is_featured', 'category_id', 'product_model_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
