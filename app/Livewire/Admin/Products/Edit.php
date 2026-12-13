<?php

namespace App\Livewire\Admin\Products;

use App\Authorization\Permissions;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductModel;
use App\Services\Catalog\ProductService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Edit extends Component
{
    #[Locked]
    public ?int $productId = null;

    public array $form = [];

    public function mount(?Product $product = null): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);

        $blank = ['ar' => '', 'en' => ''];

        if ($product?->exists) {
            $this->productId = $product->id;
            $this->form = [
                'name' => array_merge($blank, (array) $product->name),
                'short_description' => array_merge($blank, (array) $product->short_description),
                'description' => array_merge($blank, (array) $product->description),
                'dimensions' => array_merge($blank, (array) $product->dimensions),
                'care' => array_merge($blank, (array) $product->care),
                'meta_title' => array_merge($blank, (array) $product->meta_title),
                'meta_description' => array_merge($blank, (array) $product->meta_description),
                'slug' => $product->slug,
                'category_id' => $product->category_id,
                'product_model_id' => $product->product_model_id,
                'base_price' => (string) $product->base_price,
                'status' => $product->status->value,
                'is_featured' => $product->is_featured,
                'sort_order' => $product->sort_order,
            ];
        } else {
            $this->form = [
                'name' => $blank, 'short_description' => $blank, 'description' => $blank, 'dimensions' => $blank,
                'care' => $blank, 'meta_title' => $blank, 'meta_description' => $blank,
                'slug' => '', 'category_id' => null, 'product_model_id' => null, 'base_price' => '',
                'status' => ProductStatus::Draft->value, 'is_featured' => false, 'sort_order' => 0,
            ];
        }
    }

    public function save(ProductService $service): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $canPrice = auth()->user()->can(Permissions::PRODUCTS_PRICING);

        $this->validate([
            'form.name.ar' => ['required', 'string', 'max:120'],
            'form.name.en' => ['nullable', 'string', 'max:120'],
            'form.short_description.*' => ['nullable', 'string', 'max:300'],
            'form.description.*' => ['nullable', 'string', 'max:5000'],
            'form.dimensions.*' => ['nullable', 'string', 'max:1000'],
            'form.care.*' => ['nullable', 'string', 'max:1000'],
            'form.meta_title.*' => ['nullable', 'string', 'max:70'],
            'form.meta_description.*' => ['nullable', 'string', 'max:170'],
            'form.slug' => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9-]+$/', Rule::unique('products', 'slug')->ignore($this->productId)],
            'form.category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'form.product_model_id' => ['nullable', 'integer', 'exists:product_models,id'],
            'form.base_price' => $canPrice ? ['required', 'numeric', 'min:0', 'max:9999999999'] : ['nullable'],
            'form.status' => ['required', Rule::enum(ProductStatus::class)],
            'form.is_featured' => ['boolean'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [], [
            'form.name.ar' => 'اسم المنتج بالعربية', 'form.base_price' => 'السعر الأساسي', 'form.slug' => 'الرابط',
            'form.status' => 'الحالة',
        ]);

        $product = $this->productId ? Product::findOrFail($this->productId) : null;
        $data = $this->form;
        $data['category_id'] = $data['category_id'] ?: null;
        $data['product_model_id'] = $data['product_model_id'] ?: null;

        $saved = $service->saveProduct($product, $data, auth()->user());

        if (! $this->productId) {
            session()->flash('status', 'تم حفظ المنتج.');
            $this->redirectRoute('admin.products.edit', $saved, navigate: true);

            return;
        }

        session()->flash('edit-status', 'تم حفظ التعديلات.');
        $this->form['slug'] = $saved->slug;
        $this->dispatch('product-saved');
    }

    #[On('variants-updated')]
    public function refreshProduct(): void
    {
        // يعاد الرسم لتحديث حالة توفر متغيرات نشطة ورابط المعاينة
    }

    public function render()
    {
        $product = $this->productId ? Product::with('variants')->find($this->productId) : null;

        return view('livewire.admin.products.edit', [
            'product' => $product,
            'categories' => Category::ordered()->get(),
            'models' => ProductModel::ordered()->get(),
            'statuses' => ProductStatus::cases(),
            'canPrice' => auth()->user()->can(Permissions::PRODUCTS_PRICING),
        ])->title($product ? 'تعديل: '.$product->tr('name', 'ar') : 'منتج جديد');
    }
}
