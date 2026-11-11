<?php

namespace Tests\Feature\Admin;

use App\Authorization\Permissions;
use App\Authorization\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_staff_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_staff_can_log_in_and_last_login_is_recorded(): void
    {
        $user = $this->staff(Role::CustomerService, ['email' => 'cs@maliha.test', 'password' => 'Secret12345']);

        $this->post(route('admin.login.store'), ['email' => 'CS@maliha.test', 'password' => 'Secret12345'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->staff(Role::Admin, ['email' => 'a@maliha.test', 'password' => 'Secret12345']);

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), ['email' => 'a@maliha.test', 'password' => 'wrong-password'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $this->staff(Role::Admin, ['email' => 'a@maliha.test', 'password' => 'Secret12345']);

        foreach (range(1, 5) as $_) {
            $this->post(route('admin.login.store'), ['email' => 'a@maliha.test', 'password' => 'nope-nope-1']);
        }

        $this->post(route('admin.login.store'), ['email' => 'a@maliha.test', 'password' => 'Secret12345'])
            ->assertStatus(429);
    }

    public function test_user_without_role_cannot_log_in(): void
    {
        User::factory()->create(['email' => 'norole@maliha.test', 'password' => 'Secret12345']);

        $this->post(route('admin.login.store'), ['email' => 'norole@maliha.test', 'password' => 'Secret12345'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_staff_is_logged_out_on_next_request(): void
    {
        $user = $this->staff(Role::Admin);
        $user->update(['is_active' => false]);

        $this->actingAs($user)->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_permissions_are_enforced_on_the_server_per_role(): void
    {
        $fulfillment = $this->staff(Role::Fulfillment);

        $this->actingAs($fulfillment)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($fulfillment)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($fulfillment)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($fulfillment)->get(route('admin.activity'))->assertForbidden();

        $content = $this->staff(Role::Content);
        $this->actingAs($content)->get(route('admin.settings'))->assertForbidden();

        $admin = $this->staff(Role::Admin);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.settings', 'store'))->assertOk();
        $this->actingAs($admin)->get(route('admin.activity'))->assertOk();
    }

    public function test_fulfillment_role_cannot_see_amounts(): void
    {
        $fulfillment = $this->staff(Role::Fulfillment);
        $finance = $this->staff(Role::Finance);

        $this->assertFalse($fulfillment->can(Permissions::ORDERS_VIEW_AMOUNTS));
        $this->assertTrue($finance->can(Permissions::ORDERS_VIEW_AMOUNTS));
    }
}
