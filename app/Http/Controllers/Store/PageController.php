<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Page;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('store.about');
    }

    public function contact(): View
    {
        return view('store.contact');
    }

    public function faq(): View
    {
        return view('store.faq', ['faqs' => Faq::active()->get()]);
    }

    public function show(Page $page): View
    {
        abort_unless($page->is_published, 404);

        return view('store.page', ['page' => $page]);
    }
}
