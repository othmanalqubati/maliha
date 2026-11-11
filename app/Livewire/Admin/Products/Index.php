<?php

namespace App\Livewire\Admin\Products;

use App\Authorization\Permissions;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Support\ArabicText;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('المنتجات')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $category = '';

    public function mount(): void
    {
        $this->authorize(Permissions::PRODUCTS_VIEW);
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'category'], true)) {
            $this->resetPage();
        }
    }

    public function toggleFeatured(int $id): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $product = Product::findOrFail($id);
        $product->update(['is_featured' => ! $product->is_featured]);
    }

    public function render()
    {
        $products = Product::query()
            ->with(['category', 'coverImage', 'variants'])
            ->when($this->search !== '', fn ($q) => $q->where('search_text', 'like', '%'.addcslashes(ArabicText::normalize($this->search), '%_\\').'%'))
            ->when(ProductStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s))
            ->when($this->category !== '', fn ($q) => $q->where('category_id', (int) $this->category))
            ->orderBy('sort_order')
            ->latest('id')
            ->paginate(20);

        return view('livewire.admin.products.index', [
            'products' => $products,
            'categories' => Category::ordered()->get(),
            'statuses' => ProductStatus::cases(),
            'canManage' => auth()->user()->can(Permissions::PRODUCTS_MANAGE),
        ]);
    }
}
