<?php

namespace Database\Seeders;

use App\Authorization\PermissionSynchronizer;
use Illuminate\Database\Seeder;

/**
 * البيانات الأساسية اللازمة للتشغيل فقط (آمنة على الإنتاج).
 * حساب المدير يُنشأ بالأمر: php artisan maliha:create-admin
 * بيانات العرض التجريبية (منتجات توضيحية) تُضاف بـ DemoSeeder في مرحلة الكتالوج.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionSynchronizer::class)->sync();
    }
}
