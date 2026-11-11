<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        // أقسام المنتجات والعروض تُضاف هنا مع وحدة الكتالوج (المرحلة 1)
        return view('store.home');
    }
}
