<?php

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
