<?php

namespace App\Livewire\Admin\Products;

use App\Authorization\Permissions;
use App\Enums\SaleMode;
use App\Models\Color;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Services\Catalog\ProductService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * متغيرات المنتج: لكل تركيبة لون/مقاس/خامة — SKU، فرق السعر، حالة البيع، مدة التجهيز.
 * المخزون لا يُعدَّل هنا (عدا الرصيد الافتتاحي عند الإنشاء) — التعديل من شاشة المخزون مع السبب.
 */
class Variants extends Component
{
    #[Locked]
    public int $productId;

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public array $variant = [];

    public function mount(int $productId): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $this->productId = $productId;
        $this->resetForm();
    }

    #[On('product-saved')]
    public function refreshPrices(): void
    {
        // يُعاد الرسم لتحديث الأسعار المحسوبة بعد تعديل السعر الأساسي
    }

    public function create(): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $v = ProductVariant::where('product_id', $this->productId)->findOrFail($id);

        $this->resetValidation();
        $this->editingId = $v->id;
        $this->variant = [
            'sku' => $v->sku, 'color_id' => $v->color_id, 'size_id' => $v->size_id, 'material_id' => $v->material_id,
            'price_delta' => (string) $v->price_delta, 'sale_mode' => $v->sale_mode->value,
            'prep_days_min' => $v->prep_days_min, 'prep_days_max' => $v->prep_days_max,
            'low_stock_threshold' => $v->low_stock_threshold, 'is_customizable' => $v->is_customizable,
            'is_active' => $v->is_active, 'sort_order' => $v->sort_order, 'initial_stock' => 0,
        ];
        $this->showForm = true;
    }

    public function save(ProductService $service): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);

        $this->validate([
            'variant.sku' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('product_variants', 'sku')->ignore($this->editingId)],
            'variant.color_id' => ['nullable', 'integer', 'exists:colors,id'],
            'variant.size_id' => ['nullable', 'integer', 'exists:sizes,id'],
            'variant.material_id' => ['nullable', 'integer', 'exists:materials,id'],
            'variant.price_delta' => ['nullable', 'numeric', 'min:-9999999999', 'max:9999999999'],
            'variant.sale_mode' => ['required', Rule::enum(SaleMode::class)],
            'variant.prep_days_min' => ['required', 'integer', 'min:0', 'max:365'],
            'variant.prep_days_max' => ['required', 'integer', 'min:0', 'max:365', 'gte:variant.prep_days_min'],
            'variant.low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'variant.initial_stock' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'variant.is_customizable' => ['boolean'],
            'variant.is_active' => ['boolean'],
            'variant.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'variant.prep_days_max.gte' => 'الحد الأعلى لمدة التجهيز يجب أن يكون أكبر من الحد الأدنى أو مساويًا له.',
            'variant.sku.regex' => 'الرمز يقبل الحروف الإنجليزية والأرقام و - _ . فقط.',
        ], [
            'variant.sku' => 'SKU', 'variant.prep_days_min' => 'أدنى مدة تجهيز', 'variant.prep_days_max' => 'أعلى مدة تجهيز',
            'variant.price_delta' => 'فرق السعر', 'variant.initial_stock' => 'الرصيد الافتتاحي',
        ]);

        $product = Product::findOrFail($this->productId);
        $existing = $this->editingId ? ProductVariant::where('product_id', $product->id)->findOrFail($this->editingId) : null;

        $service->saveVariant($product, $existing, $this->variant, auth()->user());

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('variants-updated');
        session()->flash('variant-status', 'تم حفظ المتغير.');
    }

    public function closeForm(): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->variant = [
            'sku' => '', 'color_id' => null, 'size_id' => null, 'material_id' => null, 'price_delta' => '0',
            'sale_mode' => SaleMode::Ready->value, 'prep_days_min' => 1, 'prep_days_max' => 2,
            'low_stock_threshold' => null, 'is_customizable' => false, 'is_active' => true, 'sort_order' => 0,
            'initial_stock' => 0,
        ];
    }

    public function render()
    {
        $product = Product::with(['variants.color', 'variants.size', 'variants.material'])->findOrFail($this->productId);
        $user = auth()->user();

        return view('livewire.admin.products.variants', [
            'product' => $product,
            'colors' => Color::ordered()->get(),
            'sizes' => Size::ordered()->get(),
            'materials' => Material::ordered()->get(),
            'saleModes' => SaleMode::cases(),
            'canPrice' => $user->can(Permissions::PRODUCTS_PRICING),
            'canStock' => $user->can(Permissions::INVENTORY_ADJUST),
        ]);
    }
}
