<div>
    <x-admin.page-header title="المنتجات" subtitle="المنتجات ومتغيراتها وصورها. المنتج يظهر في المتجر عندما يكون نشطًا وله متغير نشط.">
        @if ($canManage)
            <x-slot:actions>
                <a href="{{ route('admin.products.create') }}" wire:navigate class="btn btn-primary btn-sm">+ منتج جديد</a>
            </x-slot:actions>
        @endif
    </x-admin.page-header>

    <div class="card mb-4 grid gap-3 p-4 sm:grid-cols-4">
        <label class="sm:col-span-2">
            <span class="sr-only">بحث</span>
            <input type="search" wire:model.live.debounce.400ms="search" class="field-input" placeholder="بحث بالاسم أو SKU أو اللون">
        </label>
        <label>
            <span class="sr-only">الحالة</span>
            <select wire:model.live="status" class="field-input">
                <option value="">كل الحالات</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="sr-only">القسم</span>
            <select wire:model.live="category" class="field-input">
                <option value="">كل الأقسام</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}">{{ $c->tr('name', 'ar') }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[720px] text-sm">
            <thead class="border-b border-sand-200 bg-sand-100/60 text-right text-xs text-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">المنتج</th>
                    <th class="px-4 py-3 font-medium">القسم</th>
                    <th class="px-4 py-3 font-medium">السعر</th>
                    <th class="px-4 py-3 font-medium">المتغيرات / المتاح</th>
                    <th class="px-4 py-3 font-medium">الحالة</th>
                    <th class="px-4 py-3 font-medium">مختار</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand-200">
                @forelse ($products as $product)
                    @php
                        $active = $product->variants->where('is_active', true);
                        $lowCount = $active->filter->isLowStock()->count();
                    @endphp
                    <tr wire:key="p-{{ $product->id }}">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.products.edit', $product) }}" wire:navigate class="flex items-center gap-3 hover:text-brand-700">
                                <span class="size-12 shrink-0 overflow-hidden rounded-lg bg-sand-100">
                                    @if ($product->coverImage)
                                        <img src="{{ $product->coverImage->url('thumb') }}" alt="" class="size-full object-cover" loading="lazy">
                                    @endif
                                </span>
                                <span>
                                    <span class="block font-medium">{{ $product->tr('name', 'ar') }}</span>
                                    @if ($product->is_sample)<span class="badge bg-sand-200 text-champagne">توضيحي</span>@endif
                                </span>
                            </a>
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $product->category?->tr('name', 'ar') ?? '—' }}</td>
                        <td class="px-4 py-3 tabular">
                            {{ money($product->min_price, 'ر.ي') }}
                            @if ((float) $product->max_price > (float) $product->min_price)<span class="text-xs text-muted"> – {{ money($product->max_price, '') }}</span>@endif
                        </td>
                        <td class="px-4 py-3 tabular">
                            {{ $active->count() }} / {{ $active->sum(fn ($v) => $v->available()) }}
                            @if ($lowCount)<span class="badge mr-1 bg-red-50 text-red-800">{{ $lowCount }} منخفض</span>@endif
                        </td>
                        <td class="px-4 py-3"><span class="badge {{ $product->status->badgeClass() }}">{{ $product->status->label() }}</span></td>
                        <td class="px-4 py-3">
                            <button type="button" @if ($canManage) wire:click="toggleFeatured({{ $product->id }})" @else disabled @endif
                                    class="rounded-full p-1.5 {{ $product->is_featured ? 'text-champagne' : 'text-sand-300' }} hover:bg-sand-100"
                                    aria-pressed="{{ $product->is_featured ? 'true' : 'false' }}" aria-label="منتج مختار">
                                <x-icon name="sparkle" />
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-muted">لا توجد منتجات.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
</div>
