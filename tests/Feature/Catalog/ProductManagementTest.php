<?php

namespace Tests\Feature\Catalog;

use App\Authorization\Role;
use App\Enums\SaleMode;
use App\Livewire\Admin\Inventory\Index as InventoryIndex;
use App\Livewire\Admin\Products\Edit;
use App\Livewire\Admin\Products\Images;
use App\Livewire\Admin\Products\Variants;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    public function test_admin_creates_product_and_slug_is_generated(): void
    {
        $admin = $this->staff(Role::Admin);

        Livewire::actingAs($admin)->test(Edit::class)
            ->set('form.name.ar', 'شنطة جديدة')
            ->set('form.name.en', 'New Bag')
            ->set('form.base_price', '15000')
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::firstOrFail();
        $this->assertSame('new-bag', $product->slug);
        $this->assertSame('15000.00', $product->base_price);
    }

    public function test_content_role_cannot_change_prices_on_the_server(): void
    {
        $content = $this->staff(Role::Content);
        $product = $this->product(['base_price' => 10000]);

        Livewire::actingAs($content)->test(Edit::class, ['product' => $product])
            ->set('form.base_price', '1')
            ->set('form.name.ar', 'اسم معدل')
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame('10000.00', $product->base_price);
        $this->assertSame('اسم معدل', $product->name['ar']);
    }

    public function test_product_without_price_cannot_be_published(): void
    {
        $content = $this->staff(Role::Content);

        Livewire::actingAs($content)->test(Edit::class)
            ->set('form.name.ar', 'منتج بلا سعر')
            ->set('form.status', 'active')
            ->call('save')
            ->assertHasErrors('form.status');

        $this->assertSame(0, Product::count());
    }

    public function test_variant_validation_and_initial_stock_movement(): void
    {
        $admin = $this->staff(Role::Admin);
        $product = $this->product([], []);
        $color = $this->color();

        Livewire::actingAs($admin)->test(Variants::class, ['productId' => $product->id])
            ->call('create')
            ->set('variant.sku', 'mly-01')
            ->set('variant.color_id', $color->id)
            ->set('variant.price_delta', '2500')
            ->set('variant.prep_days_min', 5)
            ->set('variant.prep_days_max', 3)
            ->call('save')
            ->assertHasErrors('variant.prep_days_max')
            ->set('variant.prep_days_max', 8)
            ->set('variant.sale_mode', SaleMode::MadeToOrder->value)
            ->set('variant.initial_stock', 4)
            ->call('save')
            ->assertHasNoErrors();

        $variant = $product->variants()->firstOrFail();
        $this->assertSame('MLY-01', $variant->sku);
        $this->assertSame(4, $variant->stock);
        $this->assertSame('12500.00', $variant->unitPrice());
        $this->assertDatabaseHas('inventory_movements', ['product_variant_id' => $variant->id, 'type' => 'initial', 'stock_change' => 4]);
        $this->assertSame('12500.00', $product->fresh()->min_price);
    }

    public function test_duplicate_option_combination_is_rejected(): void
    {
        $admin = $this->staff(Role::Admin);
        $color = $this->color();
        $product = $this->product([], [['color_id' => $color->id]]);

        Livewire::actingAs($admin)->test(Variants::class, ['productId' => $product->id])
            ->call('create')
            ->set('variant.sku', 'OTHER-1')
            ->set('variant.color_id', $color->id)
            ->call('save')
            ->assertHasErrors('variant.color_id');
    }

    public function test_content_role_cannot_enter_initial_stock(): void
    {
        $content = $this->staff(Role::Content);
        $product = $this->product([], []);

        Livewire::actingAs($content)->test(Variants::class, ['productId' => $product->id])
            ->call('create')
            ->set('variant.sku', 'C-1')
            ->set('variant.initial_stock', 10)
            ->call('save')
            ->assertHasErrors('variant.initial_stock');

        $this->assertSame(0, $product->variants()->count());
    }

    public function test_inventory_adjustment_requires_permission(): void
    {
        $variant = $this->product()->variants->first();

        Livewire::actingAs($this->staff(Role::CustomerService))->test(InventoryIndex::class)
            ->call('openAdjust', $variant->id)
            ->assertForbidden();

        Livewire::actingAs($this->staff(Role::Admin))->test(InventoryIndex::class)
            ->call('openAdjust', $variant->id)
            ->set('adjust.direction', 'out')
            ->set('adjust.quantity', 2)
            ->set('adjust.type', 'damage')
            ->set('adjust.reason', 'تلف أثناء النقل')
            ->call('saveAdjust')
            ->assertHasNoErrors();

        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_image_upload_is_processed_to_webp_and_validated(): void
    {
        Storage::fake('public');
        $admin = $this->staff(Role::Admin);
        $product = $this->product();

        Livewire::actingAs($admin)->test(Images::class, ['productId' => $product->id])
            ->set('uploads', [UploadedFile::fake()->create('evil.php', 10, 'application/x-php')])
            ->call('upload')
            ->assertHasErrors('uploads.0');

        Livewire::actingAs($admin)->test(Images::class, ['productId' => $product->id])
            ->set('uploads', [UploadedFile::fake()->image('bag.jpg', 1200, 1500)])
            ->call('upload')
            ->assertHasNoErrors();

        $image = $product->images()->firstOrFail();
        $this->assertStringEndsWith('.webp', $image->path_large);
        Storage::disk('public')->assertExists([$image->path_large, $image->path_medium, $image->path_thumb]);
        $this->assertSame(1200, $image->width);
    }

    public function test_fulfillment_role_cannot_open_product_editor(): void
    {
        $product = $this->product();

        $this->actingAs($this->staff(Role::Fulfillment))
            ->get(route('admin.products.edit', $product))
            ->assertForbidden();
    }

    public function test_editing_product_shows_inline_status_and_warns_when_active_without_variants(): void
    {
        $admin = $this->staff(Role::Admin);
        $product = $this->product(['status' => \App\Enums\ProductStatus::Draft], []);

        Livewire::actingAs($admin)->test(Edit::class, ['product' => $product])
            ->set('form.status', \App\Enums\ProductStatus::Active->value)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('product-saved')
            ->assertSee('تم حفظ التعديلات.')
            ->assertSee('لن يظهر للعملاء في المتجر حتى يُضاف متغير نشط واحد على الأقل');

        $this->assertFalse($product->fresh()->isVisible());
    }

    public function test_pending_images_are_saved_on_product_saved_event_and_can_be_removed(): void
    {
        Storage::fake('public');
        $admin = $this->staff(Role::Admin);
        $product = $this->product();

        $imgA = UploadedFile::fake()->image('a.jpg', 800, 800);
        $imgB = UploadedFile::fake()->image('b.jpg', 800, 800);

        Livewire::actingAs($admin)->test(Images::class, ['productId' => $product->id])
            ->set('uploads', [$imgA, $imgB])
            ->call('removePendingUpload', 0)
            ->dispatch('product-saved')
            ->assertHasNoErrors()
            ->assertSee('تم رفع الصور وحفظها.');

        $this->assertSame(1, $product->images()->count());
        $image = $product->images()->firstOrFail();
        Storage::disk('public')->assertExists([$image->path_large, $image->path_medium, $image->path_thumb]);
    }
}
