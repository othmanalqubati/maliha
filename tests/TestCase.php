<?php

namespace Tests;

use App\Authorization\PermissionSynchronizer;
use App\Authorization\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function syncPermissions(): void
    {
        app(PermissionSynchronizer::class)->sync();
    }

    protected function staff(Role $role, array $attributes = []): User
    {
        $this->syncPermissions();

        return User::factory()->withRole($role)->create($attributes)->fresh();
    }
}
