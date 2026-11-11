<?php

namespace App\Http\Controllers\Store;

use App\Authorization\Permissions;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->filled('category')
            ? Category::active()->where('slug', $request->string('category'))->first()
            : null;

        return view('store.shop', ['category' => $category]);
    }

    public function show(Request $request, Product $product): View
    {
        // المسودات تظهر فقط لفريق العمل للمعاينة
        $isPreview = ! $product->isVisible();
        if ($isPreview && ! $request->user()?->can(Permissions::PRODUCTS_VIEW)) {
            abort(404);
        }

        $product->load(['images', 'variants.color', 'variants.size', 'variants.material', 'category', 'productModel']);

        $related = Product::visible()
            ->with(['coverImage', 'variants.color'])
            ->whereKeyNot($product->id)
            ->where(fn ($q) => $q
                ->when($product->category_id, fn ($q) => $q->orWhere('category_id', $product->category_id))
                ->when($product->product_model_id, fn ($q) => $q->orWhere('product_model_id', $product->product_model_id)))
            ->latest('published_at')
            ->limit(4)
            ->get();

        return view('store.product', compact('product', 'related', 'isPreview'));
    }

    public function wishlist(): View
    {
        return view('store.wishlist');
    }
}
