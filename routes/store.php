<?php

use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\PageController;
use Illuminate\Support\Facades\Route;

/*
| مسارات المتجر (تُضمَّن لكل لغة من routes/web.php — لا تضع بادئة لغة هنا).
*/
Route::get('/', HomeController::class)->name('home');
Route::get('about', [PageController::class, 'about'])->name('about');
Route::get('contact', [PageController::class, 'contact'])->name('contact');
