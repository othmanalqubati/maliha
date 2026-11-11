<?php

namespace App\Authorization;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * يزامن الأدوار والصلاحيات في قاعدة البيانات مع التعريفات في الكود.
 * آمن للتشغيل المتكرر (عند كل نشر).
 */
class PermissionSynchronizer
{
    public function sync(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () {
            foreach (Permissions::all() as $name) {
                Permission::findOrCreate($name, 'web');
            }

            Permission::query()
                ->where('guard_name', 'web')
                ->whereNotIn('name', Permissions::all())
                ->delete();

            foreach (Role::cases() as $role) {
                RoleModel::findOrCreate($role->value, 'web')->syncPermissions($role->permissions());
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
