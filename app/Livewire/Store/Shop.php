<?php

namespace App\Livewire\Store;

use App\Enums\SaleMode;
use App\Models\Category;
use App\Models\Color;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductModel;
use App\Models\Size;
use App\Support\ArabicText;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * قائمة المنتجات مع البحث والفلترة. كل الفلاتر في الرابط (قابلة للمشاركة وزر الرجوع يعمل).
 */
class Shop extends Component
{
    public const PER_PAGE = 12;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $model = '';

    #[Url(except: [])]
    public array $colors = [];

    #[Url(except: '')]
    public string $material = '';

    #[Url(except: '')]
    public string $size = '';

    #[Url(except: '')]
    public string $availability = '';

    #[Url(except: '')]
    public string $min = '';

    #[Url(except: '')]
    public string $max = '';

    #[Url(except: 'newest')]
    public string $sort = 'newest';

    public int $limit = self::PER_PAGE;

    public function updated($property): void
    {
        if ($property !== 'limit') {
            $this->limit = self::PER_PAGE;
        }
    }

    public function loadMore(): void
    {
        $this->limit += self::PER_PAGE;
    }

    public function clearFilters(): void
    {
        $this->reset(['q', 'category', 'model', 'colors', 'material', 'size', 'availability', 'min', 'max', 'sort']);
        $this->limit = self::PER_PAGE;
    }

    public function activeFilterCount(): int
    {
        return collect([$this->category, $this->model, $this->material, $this->size, $this->availability, $this->min, $this->max])
            ->filter(fn ($v) => $v !== '')->count() + count($this->colors);
    }

    private function query(): Builder
    {
        $variantFilter = function (Builder $v) {
            $v->where('is_active', true)->where('sale_mode', '!=', SaleMode::Unavailable);

            if ($this->colors) {
                $v->whereHas('color', fn ($c) => $c->whereIn('slug', $this->colors));
            }
            if ($this->material !== '') {
                $v->whereHas('material', fn ($m) => $m->where('slug', $this->material));
            }
            if ($this->size !== '') {
                $v->whereHas('size', fn ($s) => $s->where('slug', $this->size));
            }
            if ($this->availability === 'ready') {
                $v->where('sale_mode', SaleMode::Ready)->whereRaw('CAST(stock AS SIGNED) - CAST(reserved AS SIGNED) > 0');
            } elseif ($this->availability === 'made_to_order') {
                $v->where('sale_mode', SaleMode::MadeToOrder);
            }
        };

        return Product::query()
            ->visible()
            ->whereHas('variants', $variantFilter)
            ->when($this->q !== '', fn ($q) => $q->where('search_text', 'like', '%'.addcslashes(ArabicText::normalize($this->q), '%_\\').'%'))
            ->when($this->category !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $this->category)->where('is_active', true)))
            ->when($this->model !== '', fn ($q) => $q->whereHas('productModel', fn ($m) => $m->where('slug', $this->model)))
            ->when(is_numeric($this->min), fn ($q) => $q->where('max_price', '>=', (float) $this->min))
            ->when(is_numeric($this->max), fn ($q) => $q->where('min_price', '<=', (float) $this->max))
            ->when($this->sort === 'price_asc', fn ($q) => $q->orderBy('min_price'))
            ->when($this->sort === 'price_desc', fn ($q) => $q->orderByDesc('max_price'))
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    public function render()
    {
        $query = $this->query();
        $total = (clone $query)->count();

        return view('livewire.store.shop', [
            'products' => $query->with(['coverImage', 'variants.color'])->limit($this->limit)->get(),
            'total' => $total,
            'categories' => Category::active()->ordered()->whereHas('products', fn ($q) => $q->visible())->get(),
            'models' => ProductModel::active()->ordered()->whereHas('products', fn ($q) => $q->visible())->get(),
            'colorOptions' => Color::active()->ordered()->whereHas('variants', fn ($q) => $q->where('is_active', true)->whereHas('product', fn ($p) => $p->visible()))->get(),
            'materials' => Material::active()->ordered()->whereHas('variants', fn ($q) => $q->where('is_active', true))->get(),
            'sizes' => Size::active()->ordered()->whereHas('variants', fn ($q) => $q->where('is_active', true))->get(),
        ]);
    }
}
