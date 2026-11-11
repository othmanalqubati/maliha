<?php

use App\Authorization\Permissions as P;
use App\Http\Controllers\Admin\AuthController;
use App\Livewire\Admin;
use App\Settings\SettingsRegistry;
use Illuminate\Support\Facades\Route;

/*
| لوحة التحكم — كل المسارات محمية على الخادم بالصلاحيات (middleware can + Policies).
| البادئة: /admin   الاسم: admin.*
*/

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->middleware('throttle:staff-login')->name('login.store');
});

Route::middleware(['auth', 'staff'])->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', Admin\Dashboard::class)->middleware('can:'.P::DASHBOARD_VIEW)->name('dashboard');

    // الكتالوج والمخزون
    Route::get('products', Admin\Products\Index::class)->middleware('can:'.P::PRODUCTS_VIEW)->name('products.index');
    Route::get('products/create', Admin\Products\Edit::class)->middleware('can:'.P::PRODUCTS_MANAGE)->name('products.create');
    Route::get('products/{product:id}/edit', Admin\Products\Edit::class)->middleware('can:'.P::PRODUCTS_MANAGE)->name('products.edit');
    Route::get('catalog/{type}', Admin\Catalog\Lookups::class)
        ->middleware('can:'.P::PRODUCTS_MANAGE)
        ->whereIn('type', array_keys(Admin\Catalog\Lookups::TYPES))
        ->name('catalog.lookups');
    Route::get('inventory', Admin\Inventory\Index::class)->middleware('can:'.P::PRODUCTS_VIEW)->name('inventory.index');

    // المحتوى
    Route::get('pages', Admin\Content\Pages::class)->middleware('can:'.P::CONTENT_MANAGE)->name('pages.index');
    Route::get('faqs', Admin\Content\Faqs::class)->middleware('can:'.P::CONTENT_MANAGE)->name('faqs.index');

    Route::get('users', Admin\Users\Index::class)->middleware('can:'.P::USERS_MANAGE)->name('users.index');

    Route::get('settings/{group?}', Admin\Settings\Edit::class)
        ->middleware('can:'.P::SETTINGS_MANAGE)
        ->whereIn('group', array_keys(SettingsRegistry::GROUPS))
        ->name('settings');

    Route::get('activity', Admin\Activity\Index::class)->middleware('can:'.P::ACTIVITY_VIEW)->name('activity');
});
