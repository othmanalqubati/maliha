<div>
    <x-admin.page-header title="المخزون" subtitle="المتاح للبيع = الرصيد − المحجوز لطلبات قائمة. كل تعديل يُسجَّل مع سببه ومنفّذه." />

    <div class="card mb-4 flex flex-wrap items-center gap-3 p-4">
        <label class="min-w-56 flex-1">
            <span class="sr-only">بحث</span>
            <input type="search" wire:model.live.debounce.400ms="search" class="field-input" placeholder="بحث بـ SKU أو اسم المنتج">
        </label>
        <label class="flex items-center gap-2 rounded-xl border border-sand-200 px-3 py-2 text-sm has-[:checked]:border-red-300 has-[:checked]:bg-red-50">
            <input type="checkbox" wire:model.live="low" class="accent-red-700"> المخزون المنخفض فقط
            <span class="badge bg-red-100 text-red-800 tabular">{{ $lowCount }}</span>
        </label>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[720px] text-sm">
            <thead class="border-b border-sand-200 bg-sand-100/60 text-right text-xs text-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">المنتج / الخيارات</th>
                    <th class="px-4 py-3 font-medium">SKU</th>
                    <th class="px-4 py-3 font-medium">حالة البيع</th>
                    <th class="px-4 py-3 font-medium">الرصيد</th>
                    <th class="px-4 py-3 font-medium">المحجوز</th>
                    <th class="px-4 py-3 font-medium">المتاح</th>
                    <th class="px-4 py-3"><span class="sr-only">إجراءات</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand-200">
                @forelse ($variants as $v)
                    <tr wire:key="inv-{{ $v->id }}">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.products.edit', $v->product) }}" wire:navigate class="font-medium hover:text-brand-700">{{ $v->product->tr('name', 'ar') }}</a>
                            <p class="text-xs text-muted">{{ $v->optionsLabel('ar') ?: '—' }}</p>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs" dir="ltr">{{ $v->sku }}</td>
                        <td class="px-4 py-3 text-xs">{{ $v->sale_mode->label('ar') }}</td>
                        <td class="px-4 py-3 tabular">{{ $v->stock }}</td>
                        <td class="px-4 py-3 tabular">{{ $v->reserved }}</td>
                        <td class="px-4 py-3 tabular">
                            <span @class(['font-semibold', 'text-red-700' => $v->isLowStock()])>{{ $v->available() }}</span>
                            @if ($v->isLowStock())<span class="badge bg-red-50 text-red-800">منخفض (حد {{ $v->effectiveLowStockThreshold() }})</span>@endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                @if ($canAdjust)
                                    <button type="button" wire:click="openAdjust({{ $v->id }})" class="btn btn-outline btn-sm">تعديل الكمية</button>
                                @endif
                                <button type="button" wire:click="showHistory({{ $v->id }})" class="btn btn-ghost btn-sm">السجل</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-muted">لا توجد نتائج.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $variants->links() }}</div>

    @if ($adjusting)
        <x-admin.modal title="تعديل كمية: {{ $adjusting->sku }}">
            <p class="mb-4 text-sm text-muted">{{ $adjusting->product->tr('name', 'ar') }} — الرصيد الحالي <strong class="tabular">{{ $adjusting->stock }}</strong>، المحجوز <strong class="tabular">{{ $adjusting->reserved }}</strong></p>
            <form wire:submit="saveAdjust" class="space-y-4">
                <fieldset class="flex gap-2">
                    <legend class="sr-only">الاتجاه</legend>
                    <label class="flex flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl border border-sand-200 p-3 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                        <input type="radio" value="in" wire:model="adjust.direction" class="accent-brand-700"> إضافة (+)
                    </label>
                    <label class="flex flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl border border-sand-200 p-3 text-sm has-[:checked]:border-red-400 has-[:checked]:bg-red-50">
                        <input type="radio" value="out" wire:model="adjust.direction" class="accent-red-700"> خصم (−)
                    </label>
                </fieldset>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="adj-qty" class="field-label">الكمية</label>
                        <input id="adj-qty" type="number" min="1" wire:model="adjust.quantity" class="field-input tabular">
                        @error('adjust.quantity') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="adj-type" class="field-label">نوع الحركة</label>
                        <select id="adj-type" wire:model="adjust.type" class="field-input">
                            @foreach ($manualTypes as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="adj-reason" class="field-label">السبب</label>
                    <textarea id="adj-reason" wire:model="adjust.reason" rows="2" class="field-input" placeholder="مثال: استلام دفعة جديدة من الورشة"></textarea>
                    @error('adjust.reason') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="closeForm" class="btn btn-ghost">إلغاء</button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">تسجيل الحركة</button>
                </div>
            </form>
        </x-admin.modal>
    @endif

    @if ($history)
        <x-admin.modal title="سجل حركات: {{ $history->sku }}" size="max-w-2xl">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-sm">
                    <thead class="text-right text-xs text-muted">
                        <tr>
                            <th class="py-2 font-medium">التاريخ</th>
                            <th class="py-2 font-medium">النوع</th>
                            <th class="py-2 font-medium">الرصيد</th>
                            <th class="py-2 font-medium">المحجوز</th>
                            <th class="py-2 font-medium">السبب / المنفّذ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sand-200">
                        @forelse ($history->movements as $m)
                            <tr>
                                <td class="py-2 text-xs text-muted">{{ local_datetime($m->created_at) }}</td>
                                <td class="py-2">{{ $m->type->label() }}</td>
                                <td class="py-2 tabular" dir="ltr">{{ $m->stock_change > 0 ? '+' : '' }}{{ $m->stock_change ?: '' }} → {{ $m->stock_after }}</td>
                                <td class="py-2 tabular" dir="ltr">{{ $m->reserved_change > 0 ? '+' : '' }}{{ $m->reserved_change ?: '' }} → {{ $m->reserved_after }}</td>
                                <td class="py-2 text-xs">{{ $m->reason ?? '—' }} <span class="text-muted">· {{ $m->user?->name ?? 'النظام' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-muted">لا توجد حركات.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.modal>
    @endif
</div>
