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

    Route::get('users', Admin\Users\Index::class)->middleware('can:'.P::USERS_MANAGE)->name('users.index');

    Route::get('settings/{group?}', Admin\Settings\Edit::class)
        ->middleware('can:'.P::SETTINGS_MANAGE)
        ->whereIn('group', array_keys(SettingsRegistry::GROUPS))
        ->name('settings');

    Route::get('activity', Admin\Activity\Index::class)->middleware('can:'.P::ACTIVITY_VIEW)->name('activity');
});
