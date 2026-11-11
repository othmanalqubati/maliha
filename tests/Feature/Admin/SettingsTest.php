<?php

namespace Tests\Feature\Admin;

use App\Authorization\Role;
use App\Livewire\Admin\Settings\Edit;
use App\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_defaults_are_used_until_overridden_and_flagged_for_review(): void
    {
        $settings = app(Settings::class);

        $this->assertSame('أناقة تشبهك', $settings->get('general.slogan', locale: 'ar'));
        $this->assertSame('Elegance that resembles you', $settings->get('general.slogan', locale: 'en'));
        $this->assertTrue($settings->isSample('contact.whatsapp'));
        $this->assertArrayHasKey('contact.whatsapp', $settings->pendingReview());
    }

    public function test_admin_saves_contact_settings_with_normalized_phone(): void
    {
        $admin = $this->staff(Role::Admin);

        Livewire::actingAs($admin)->test(Edit::class, ['group' => 'contact'])
            ->set('values.contact__whatsapp', '٠٧٧١٢٣٤٥٦٧')
            ->set('values.contact__address.ar', 'صنعاء')
            ->set('values.contact__address.en', '')
            ->call('save')
            ->assertHasNoErrors();

        $settings = app(Settings::class);
        $settings->flush();

        $this->assertSame('+967771234567', $settings->get('contact.whatsapp'));
        $this->assertFalse($settings->isSample('contact.whatsapp'));
        // الإنجليزية الفارغة تعود للعربية
        $this->assertSame('صنعاء', $settings->get('contact.address', locale: 'en'));
    }

    public function test_invalid_values_are_rejected(): void
    {
        $admin = $this->staff(Role::Admin);

        Livewire::actingAs($admin)->test(Edit::class, ['group' => 'store'])
            ->set('values.store__stock_hold_hours', 0)
            ->set('values.store__timezone', 'Mars/Base')
            ->call('save')
            ->assertHasErrors(['values.store__stock_hold_hours', 'values.store__timezone']);
    }

    public function test_settings_component_requires_permission(): void
    {
        $cs = $this->staff(Role::CustomerService);

        Livewire::actingAs($cs)->test(Edit::class, ['group' => 'general'])->assertForbidden();
    }

    public function test_settings_changes_are_logged(): void
    {
        $admin = $this->staff(Role::Admin);

        Livewire::actingAs($admin)->test(Edit::class, ['group' => 'social'])
            ->set('values.social__instagram', 'https://instagram.com/example')
            ->call('save');

        $this->assertDatabaseHas('activity_log', ['log_name' => 'settings', 'causer_id' => $admin->id]);
    }
}
