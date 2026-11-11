<?php

namespace Tests\Feature\Store;

use App\Authorization\Role;
use App\Enums\ProductStatus;
use App\Enums\SaleMode;
use App\Livewire\Store\Shop;
use App\Livewire\Store\Wishlist;
use App\Models\Page;
use App\Support\CatalogPresenter;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

class CatalogStorefrontTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    public function test_product_page_shows_price_availability_and_separate_prep_time(): void
    {
        $product = $this->product(['slug' => 'tote', 'name' => ['ar' => 'توت', 'en' => 'Tote']], [
            ['stock' => 3, 'prep_days_min' => 1, 'prep_days_max' => 3],
            ['sale_mode' => SaleMode::MadeToOrder, 'prep_days_min' => 5, 'prep_days_max' => 8, 'price_delta' => 2000, 'color_id' => $this->color('beige', 'بيج', '#D9C3A0')->id],
        ]);

        $this->get('/products/tote')
            ->assertOk()
            ->assertSee('توت')
            ->assertSee('10,000 ر.ي')
            ->assertSee('جاهز للشحن')
            ->assertSee('جاهز — يُسلَّم لجهة التوصيل خلال 1–3 أيام عمل')
            ->assertSee('مدة التجهيز منفصلة عن مدة التوصيل')
            ->assertSee('application/ld+json', false);

        $this->get('/en/products/tote')->assertOk()->assertSee('Tote')->assertSee('Ready — handed to the courier within 1–3 working days');

        // نص المتغير المُجهَّز حسب الطلب (يظهر عند اختياره)
        app()->setLocale('ar');
        $made = $product->fresh(['variants'])->variants->firstWhere('sale_mode', SaleMode::MadeToOrder);
        $this->assertSame('مدة التجهيز 5–8 أيام عمل بعد تأكيد الطلب', CatalogPresenter::prepText($made));
        $this->assertSame('12000.00', $made->unitPrice());
    }

    public function test_draft_products_are_hidden_but_staff_can_preview(): void
    {
        $this->product(['slug' => 'secret', 'status' => ProductStatus::Draft]);

        $this->get('/products/secret')->assertNotFound();
        $this->actingAs($this->staff(Role::Content))->get('/products/secret')->assertOk()->assertSee('معاينة لفريق العمل');
    }

    public function test_product_without_active_variants_is_not_listed(): void
    {
        $this->product(['slug' => 'no-variants', 'name' => ['ar' => 'بلا متغيرات']], [['is_active' => false]]);

        Livewire::test(Shop::class)->assertDontSee('بلا متغيرات');
    }

    public function test_shop_filters_by_availability_color_and_normalized_arabic_search(): void
    {
        $green = $this->color('green', 'أخضر');
        $black = $this->color('black', 'أسود', '#111111');

        $this->product(['name' => ['ar' => 'شنطة جاهزة خضراء', 'en' => 'Ready']], [['stock' => 2, 'color_id' => $green->id]]);
        $this->product(['name' => ['ar' => 'شنطة حسب الطلب', 'en' => 'Made']], [['sale_mode' => SaleMode::MadeToOrder, 'color_id' => $black->id]]);
        $this->product(['name' => ['ar' => 'شنطة نفدت', 'en' => 'Sold out']], [['stock' => 0, 'color_id' => $black->id]]);

        Livewire::test(Shop::class)
            ->set('availability', 'ready')
            ->assertSee('شنطة جاهزة خضراء')
            ->assertDontSee('شنطة حسب الطلب')
            ->assertDontSee('شنطة نفدت');

        Livewire::test(Shop::class)
            ->set('colors', ['black'])
            ->assertSee('شنطة حسب الطلب')
            ->assertDontSee('شنطة جاهزة خضراء');

        // البحث يتجاهل الهمزات والتاء المربوطة
        Livewire::test(Shop::class)
            ->set('q', 'شنطه جاهزه')
            ->assertSee('شنطة جاهزة خضراء')
            ->assertDontSee('شنطة حسب الطلب');
    }

    public function test_price_filter_and_sorting(): void
    {
        $this->product(['name' => ['ar' => 'رخيصة'], 'base_price' => 5000]);
        $this->product(['name' => ['ar' => 'غالية'], 'base_price' => 50000]);

        Livewire::test(Shop::class)->set('max', '10000')->assertSee('رخيصة')->assertDontSee('غالية');
        $names = Livewire::test(Shop::class)->set('sort', 'price_desc')->viewData('products')->map(fn ($p) => $p->name['ar'])->all();
        $this->assertSame(['غالية', 'رخيصة'], $names);
    }

    public function test_wishlist_shows_only_visible_products(): void
    {
        $visible = $this->product(['name' => ['ar' => 'ظاهرة']]);
        $draft = $this->product(['name' => ['ar' => 'مخفية'], 'status' => ProductStatus::Draft]);

        Livewire::test(Wishlist::class)
            ->call('load', [$visible->id, $draft->id, 'x', -5])
            ->assertSee('ظاهرة')
            ->assertDontSee('مخفية');
    }

    public function test_policy_pages_faq_sitemap_and_robots(): void
    {
        $this->seed(ContentSeeder::class);
        $product = $this->product(['slug' => 'in-sitemap']);

        $this->get('/pages/returns-policy')->assertOk()->assertSee('سياسة الاستبدال والاسترجاع');
        $this->get('/en/pages/returns-policy')->assertOk()->assertSee('Exchange & returns policy');
        $this->get('/faq')->assertOk()->assertSee('FAQPage', false);

        Page::where('slug', 'terms')->update(['is_published' => false]);
        $this->get('/pages/terms')->assertNotFound();

        $this->get('/sitemap.xml')->assertOk()->assertSee(url('/products/in-sitemap'), false)->assertSee(url('/en/products/in-sitemap'), false);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap:');
    }

    public function test_home_lists_latest_and_featured_products(): void
    {
        $this->product(['name' => ['ar' => 'منتج مميز'], 'is_featured' => true]);

        $this->get('/')->assertOk()->assertSee('أحدث الموديلات')->assertSee('اخترنا لكِ')->assertSee('منتج مميز');
    }
}
