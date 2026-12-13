<?php

namespace App\Livewire\Admin\Products;

use App\Authorization\Permissions;
use App\Models\Color;
use App\Models\Concerns\HasTranslations;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Catalog\ProductImageService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Images extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $productId;

    /** @var array<TemporaryUploadedFile> */
    public array $uploads = [];

    public ?int $uploadColorId = null;

    #[Locked]
    public ?int $editingId = null;

    public int $uploadIteration = 0;

    public array $editForm = [];

    public function mount(int $productId): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $this->productId = $productId;
    }

    public function upload(ProductImageService $service): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);

        $max = config('maliha.uploads.max_image_kb');
        $this->validate([
            'uploads' => ['required', 'array', 'max:10'],
            'uploads.*' => ['image', 'mimes:jpg,jpeg,png,webp', "max:{$max}", 'dimensions:min_width=400,min_height=400,max_width=8000,max_height=8000'],
            'uploadColorId' => ['nullable', 'integer', 'exists:colors,id'],
        ], [
            'uploads.*.dimensions' => 'أبعاد الصورة يجب أن تكون بين 400 و8000 بكسل.',
            'uploads.*.max' => 'حجم الصورة يجب ألا يتجاوز :max كيلوبايت.',
        ], ['uploads' => 'الصور', 'uploads.*' => 'الصورة']);

        $product = Product::findOrFail($this->productId);
        foreach ($this->uploads as $file) {
            $service->store($product, $file, $this->uploadColorId ?: null);
        }

        $this->reset('uploads');
        $this->uploadIteration++;
        session()->flash('image-status', 'تم رفع الصور وحفظها.');
    }

    #[On('product-saved')]
    public function syncOnProductSave(ProductImageService $service): void
    {
        if (! empty($this->uploads)) {
            $this->upload($service);
        }
    }

    #[On('variants-updated')]
    public function refreshColors(): void
    {
        // يعاد الرسم لتحديث قائمة ألوان المتغيرات المتاحة للربط
    }

    public function removePendingUpload(int $index): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);

        if (isset($this->uploads[$index])) {
            unset($this->uploads[$index]);
            $this->uploads = array_values($this->uploads);
        }
    }

    public function move(int $id, int $direction): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);

        DB::transaction(function () use ($id, $direction) {
            $images = ProductImage::where('product_id', $this->productId)->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get()->values();
            $index = $images->search(fn ($img) => $img->id === $id);
            $target = $index + $direction;

            if ($index === false || ! isset($images[$target])) {
                return;
            }

            $order = $images->pluck('id')->all();
            [$order[$index], $order[$target]] = [$order[$target], $order[$index]];

            foreach ($order as $position => $imageId) {
                ProductImage::whereKey($imageId)->update(['sort_order' => $position]);
            }
        });
    }

    public function edit(int $id): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $image = ProductImage::where('product_id', $this->productId)->findOrFail($id);
        $this->editingId = $image->id;
        $this->editForm = [
            'color_id' => $image->color_id,
            'alt' => array_merge(['ar' => '', 'en' => ''], (array) $image->alt),
        ];
    }

    public function saveImage(): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $this->validate([
            'editForm.color_id' => ['nullable', 'integer', 'exists:colors,id'],
            'editForm.alt.*' => ['nullable', 'string', 'max:150'],
        ]);

        ProductImage::where('product_id', $this->productId)->findOrFail($this->editingId)->update([
            'color_id' => $this->editForm['color_id'] ?: null,
            'alt' => HasTranslations::cleanTranslations($this->editForm['alt']),
        ]);

        $this->closeForm();
        session()->flash('image-status', 'تم حفظ تعديلات الصورة.');
    }

    public function delete(int $id, ProductImageService $service): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $service->delete(ProductImage::where('product_id', $this->productId)->findOrFail($id));
    }

    public function closeForm(): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $this->editingId = null;
        $this->editForm = [];
    }

    public function render()
    {
        $product = Product::with(['images.color', 'variants.color'])->findOrFail($this->productId);

        return view('livewire.admin.products.images', [
            'images' => $product->images,
            'colors' => Color::whereIn('id', $product->variants->pluck('color_id')->filter())->ordered()->get(),
        ]);
    }
}
