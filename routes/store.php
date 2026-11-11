<?php

use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\PageController;
use App\Http\Controllers\Store\ProductController;
use Illuminate\Support\Facades\Route;

/*
| مسارات المتجر (تُضمَّن لكل لغة من routes/web.php — لا تضع بادئة لغة هنا).
*/
Route::get('/', HomeController::class)->name('home');

Route::get('shop', [ProductController::class, 'index'])->name('shop');
Route::get('products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('wishlist', [ProductController::class, 'wishlist'])->name('wishlist');

Route::get('about', [PageController::class, 'about'])->name('about');
Route::get('contact', [PageController::class, 'contact'])->name('contact');
Route::get('faq', [PageController::class, 'faq'])->name('faq');
Route::get('pages/{page:slug}', [PageController::class, 'show'])->name('pages.show');
