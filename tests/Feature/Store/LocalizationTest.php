<?php

namespace Tests\Feature\Store;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_is_default_and_rtl(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('أناقة تشبهك')
            ->assertSee('hreflang="en"', false);
    }

    public function test_english_pages_are_ltr_and_translated(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('Elegance that resembles you');

        $this->get('/en/about')->assertOk()->assertSee('About Maliha');
        $this->get('/en/contact')->assertOk()->assertSee('Contact us');
    }

    public function test_language_switch_keeps_the_same_page(): void
    {
        $this->get('/about')->assertSee(url('/en/about'), false);
        $this->get('/en/contact')->assertSee(url('/contact'), false);
    }

    public function test_admin_is_always_arabic(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('<html lang="ar" dir="rtl">', false);
    }
}
