<?php

namespace Database\Seeders;

use App\Authorization\PermissionSynchronizer;
use Illuminate\Database\Seeder;

/**
 * البيانات الأساسية اللازمة للتشغيل فقط (آمنة على الإنتاج وقابلة للتكرار).
 * حساب المدير يُنشأ بالأمر: php artisan maliha:create-admin
 * المنتجات التوضيحية تُضاف منفصلة: php artisan db:seed --class=DemoCatalogSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionSynchronizer::class)->sync();
        $this->call(ContentSeeder::class);
    }
}
