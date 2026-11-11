<?php

namespace Tests\Feature\Admin;

use App\Authorization\Role;
use App\Livewire\Admin\Users\Index;
use App\Models\User;
use App\Services\Staff\StaffUserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_staff_with_roles(): void
    {
        $admin = $this->staff(Role::Admin);

        Livewire::actingAs($admin)->test(Index::class)
            ->call('create')
            ->set('form.name', 'سارة')
            ->set('form.email', 'Sara@Maliha.test')
            ->set('form.phone', '0771234567')
            ->set('form.password', 'Password123')
            ->set('form.roles', [Role::CustomerService->value])
            ->call('save')
            ->assertHasNoErrors();

        $user = User::where('email', 'sara@maliha.test')->firstOrFail();
        $this->assertTrue($user->hasRole(Role::CustomerService->value));
        $this->assertSame('+967771234567', $user->phone);
    }

    public function test_role_is_required_and_phone_is_validated(): void
    {
        $admin = $this->staff(Role::Admin);

        Livewire::actingAs($admin)->test(Index::class)
            ->call('create')
            ->set('form.name', 'x')
            ->set('form.email', 'x@maliha.test')
            ->set('form.phone', '123')
            ->set('form.password', 'Password123')
            ->set('form.roles', [])
            ->call('save')
            ->assertHasErrors(['form.roles', 'form.phone']);
    }

    public function test_non_admin_cannot_use_user_management_component(): void
    {
        $cs = $this->staff(Role::CustomerService);

        Livewire::actingAs($cs)->test(Index::class)->assertForbidden();
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $admin = $this->staff(Role::Admin);

        Livewire::actingAs($admin)->test(Index::class)
            ->call('toggleActive', $admin->id)
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_cannot_change_own_roles(): void
    {
        $admin = $this->staff(Role::Admin);
        $this->staff(Role::Admin); // مدير آخر حتى لا يكون السبب "آخر مدير"

        Livewire::actingAs($admin)->test(Index::class)
            ->call('edit', $admin->id)
            ->set('form.roles', [Role::Content->value])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue($admin->fresh()->hasRole(Role::Admin->value));
        $this->assertFalse($admin->fresh()->hasRole(Role::Content->value));
    }

    public function test_last_active_admin_cannot_be_demoted_or_deactivated(): void
    {
        $admin = $this->staff(Role::Admin);
        $other = $this->staff(Role::Admin);

        // الأول يوقف الثاني → مسموح لوجود مدير آخر نشط
        Livewire::actingAs($admin)->test(Index::class)->call('toggleActive', $other->id);
        $this->assertFalse($other->fresh()->is_active);

        // الثاني موقوف الآن؛ لا يمكن لأحد خفض آخر مدير نشط (نختبر عبر الخدمة مباشرة)
        $this->expectException(ValidationException::class);
        app(StaffUserService::class)->save($admin->fresh(), [
            'name' => $admin->name, 'email' => $admin->email, 'is_active' => true,
        ], [Role::Content->value]);
    }
}
