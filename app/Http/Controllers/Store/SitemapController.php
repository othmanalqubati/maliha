<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Support\Locales;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * خريطة الموقع لمحركات البحث — كل رابط بكل اللغات مع وسوم hreflang البديلة.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $entries = [];
            $add = function (string $route, array $params = [], $lastmod = null) use (&$entries) {
                $entries[] = [
                    'urls' => collect(Locales::codes())->mapWithKeys(fn ($l) => [$l => lroute($route, $params, $l)])->all(),
                    'lastmod' => $lastmod?->toAtomString(),
                ];
            };

            foreach (['home', 'shop', 'about', 'contact', 'faq'] as $route) {
                $add($route);
            }
            foreach (Category::active()->whereHas('products', fn ($q) => $q->visible())->get() as $category) {
                $add('shop', ['category' => $category->slug], $category->updated_at);
            }
            foreach (Product::visible()->get(['id', 'slug', 'updated_at']) as $product) {
                $add('products.show', [$product], $product->updated_at);
            }
            foreach (Page::published()->get(['id', 'slug', 'updated_at']) as $page) {
                $add('pages.show', [$page], $page->updated_at);
            }

            return view('store.sitemap', ['entries' => $entries])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
