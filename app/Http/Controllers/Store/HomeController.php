<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $with = ['coverImage', 'variants.color'];

        return view('store.home', [
            'categories' => Category::active()->ordered()
                ->whereHas('products', fn ($q) => $q->visible())
                ->with(['products' => fn ($q) => $q->visible()->with('coverImage')->orderBy('sort_order')->limit(1)])
                ->get(),
            'latest' => Product::visible()->with($with)->latest('published_at')->limit(8)->get(),
            'featured' => Product::visible()->with($with)->where('is_featured', true)->orderBy('sort_order')->limit(8)->get(),
            // «العروض الفعالة» تُضاف مع وحدة العروض والكوبونات
        ]);
    }
}
