<?php

namespace App\Livewire\Store;

use App\Models\Product;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * المفضلة محفوظة على جهاز الزائرة؛ تُرسل المعرّفات عند فتح الصفحة فقط لعرض المنتجات الظاهرة.
 */
class Wishlist extends Component
{
    public array $ids = [];

    public bool $loaded = false;

    #[On('wishlist-load')]
    public function load(array $ids = []): void
    {
        $this->ids = array_slice(array_values(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)), 0, 100);
        $this->loaded = true;
    }

    public function render()
    {
        $products = $this->ids
            ? Product::visible()->with(['coverImage', 'variants.color'])->whereIn('id', $this->ids)->get()
                ->sortBy(fn ($p) => array_search($p->id, $this->ids))->values()
            : collect();

        return view('livewire.store.wishlist', ['products' => $products]);
    }
}
