<div>
    <x-admin.page-header :title="$product ? $product->tr('name', 'ar') : 'منتج جديد'">
        <x-slot:actions>
            <a href="{{ route('admin.products.index') }}" wire:navigate class="btn btn-ghost btn-sm">← كل المنتجات</a>
            @if ($product && $product->isVisible())
                <a href="{{ lroute('products.show', $product, 'ar') }}" target="_blank" class="btn btn-outline btn-sm"><x-icon name="external" class="size-4" /> عرض في المتجر</a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('edit-status'))
        <div class="mb-5 flex items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800" role="status">
            <x-icon name="check" class="size-5 shrink-0" /> {{ session('edit-status') }}
        </div>
    @endif

    @if ($product?->is_sample)
        <div class="draft-note mb-5">منتج توضيحي أُضيف لتجربة المتجر — استبدليه بمنتج حقيقي أو أرشفيه قبل الإطلاق.</div>
    @endif

    @if ($product && $product->status === \App\Enums\ProductStatus::Active && $product->variants->where('is_active', true)->isEmpty())
        <div class="draft-note mb-5">المنتج مضبوط على «نشط»، لكنه لن يظهر للعملاء في المتجر حتى يُضاف متغير نشط واحد على الأقل من قسم «المتغيرات» أدناه.</div>
    @endif

    <form wire:submit="save" class="card space-y-6 p-5 sm:p-6">
        <h2 class="text-base font-bold text-brand-800">البيانات الأساسية</h2>

        <x-admin.translated-input model="form.name" label="اسم المنتج" required />
        <x-admin.translated-input model="form.short_description" label="وصف مختصر (يظهر تحت الاسم)" textarea :rows="2" />
        <x-admin.translated-input model="form.description" label="الوصف" textarea :rows="5" hint="اكتبي الوصف كما هو فعلًا — بدون ادعاءات عن الخامة أو الجودة غير مؤكدة." />

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="p-cat" class="field-label">القسم</label>
                <select id="p-cat" wire:model="form.category_id" class="field-input">
                    <option value="">—</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->tr('name', 'ar') }}{{ $c->is_active ? '' : ' (موقوف)' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="p-model" class="field-label">الموديل</label>
                <select id="p-model" wire:model="form.product_model_id" class="field-input">
                    <option value="">—</option>
                    @foreach ($models as $m)
                        <option value="{{ $m->id }}">{{ $m->tr('name', 'ar') }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="p-price" class="field-label">السعر الأساسي ({{ setting('store.currency_symbol', null, 'ar') }})</label>
                <input id="p-price" type="number" step="0.01" min="0" dir="ltr" wire:model="form.base_price" class="field-input tabular" @disabled(! $canPrice)>
                @unless ($canPrice)<p class="field-hint">تعديل الأسعار يتطلب صلاحية الأسعار.</p>@endunless
                @error('form.base_price') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="p-status" class="field-label">الحالة</label>
                <select id="p-status" wire:model="form.status" class="field-input">
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}">{{ $s->label() }}</option>
                    @endforeach
                </select>
                @error('form.status') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <details class="rounded-xl border border-sand-200 p-4" @if ($errors->hasAny(['form.dimensions.*', 'form.care.*'])) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-brand-800">الأبعاد وطريقة العناية</summary>
            <div class="mt-4 space-y-4">
                <x-admin.translated-input model="form.dimensions" label="الأبعاد والمقاسات" textarea :rows="3" hint="مثال: العرض 30 سم × الارتفاع 22 سم × العمق 12 سم. سطر لكل مقاس إن تعددت." />
                <x-admin.translated-input model="form.care" label="طريقة العناية" textarea :rows="3" />
            </div>
        </details>

        <details class="rounded-xl border border-sand-200 p-4">
            <summary class="cursor-pointer text-sm font-semibold text-brand-800">الرابط ومحركات البحث والترتيب</summary>
            <div class="mt-4 space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label for="p-slug" class="field-label">الرابط</label>
                        <input id="p-slug" wire:model="form.slug" dir="ltr" class="field-input" placeholder="يُولَّد من الاسم الإنجليزي">
                        @error('form.slug') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="p-sort" class="field-label">ترتيب العرض</label>
                        <input id="p-sort" type="number" min="0" wire:model="form.sort_order" class="field-input">
                    </div>
                </div>
                <x-admin.translated-input model="form.meta_title" label="عنوان الصفحة لمحركات البحث (اختياري)" />
                <x-admin.translated-input model="form.meta_description" label="وصف الصفحة لمحركات البحث (اختياري)" textarea :rows="2" />
            </div>
        </details>

        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_featured" class="accent-brand-700"> منتج مختار (يظهر في «اخترنا لكِ» بالرئيسية)</label>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-sand-200 pt-5">
            @if (session('edit-status'))
                <span class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700" role="status">
                    <x-icon name="check" class="size-4" /> {{ session('edit-status') }}
                </span>
            @endif
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ $product ? 'حفظ التعديلات' : 'إنشاء المنتج' }}</button>
        </div>
    </form>

    @if ($product)
        <div class="mt-6">
            <livewire:admin.products.variants :product-id="$product->id" :key="'variants-'.$product->id" />
        </div>
        <div class="mt-6">
            <livewire:admin.products.images :product-id="$product->id" :key="'images-'.$product->id" />
        </div>
    @else
        <p class="draft-note mt-6">بعد إنشاء المنتج ستظهر هنا أقسام المتغيرات (الألوان والمقاسات والمخزون) والصور.</p>
    @endif
</div>
