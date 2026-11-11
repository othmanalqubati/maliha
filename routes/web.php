<?php

use App\Http\Controllers\Store\SitemapController;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

/*
| واجهة المتجر — تُسجَّل مرة لكل لغة:
|   العربية (الافتراضية): /about        الاسم: about
|   الإنجليزية:           /en/about     الاسم: en.about
| في Blade استخدم lroute('about') ليختار مسار اللغة الحالية تلقائيًا.
*/
foreach (Locales::codes() as $locale) {
    $prefix = Locales::prefix($locale);

    Route::middleware("locale:{$locale}")
        ->prefix($prefix)
        ->name($prefix === '' ? '' : $prefix.'.')
        ->group(base_path('routes/store.php'));
}

/*
| ملفات محركات البحث (خارج مجموعات اللغات)
*/
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('robots.txt', fn () => response(
    "User-agent: *\nDisallow: /admin\nDisallow: /wishlist\nDisallow: /en/wishlist\n\nSitemap: ".route('sitemap')."\n",
    200, ['Content-Type' => 'text/plain; charset=UTF-8']
))->name('robots');
