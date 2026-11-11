<section class="card p-5 sm:p-6" aria-labelledby="variants-title">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 id="variants-title" class="text-base font-bold text-brand-800">المتغيرات</h2>
            <p class="text-xs text-muted">لكل لون/مقاس/خامة: رمز وسعر وحالة بيع ومدة تجهيز خاصة. يمكن أن يكون لون جاهزًا وآخر حسب الطلب.</p>
        </div>
        <button type="button" wire:click="create" class="btn btn-outline btn-sm">+ متغير</button>
    </div>

    @if (session('variant-status'))
        <p class="mb-3 text-sm text-brand-700" role="status">{{ session('variant-status') }}</p>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-sm">
            <thead class="border-b border-sand-200 text-right text-xs text-muted">
                <tr>
                    <th class="px-3 py-2 font-medium">الخيارات</th>
                    <th class="px-3 py-2 font-medium">SKU</th>
                    <th class="px-3 py-2 font-medium">السعر</th>
                    <th class="px-3 py-2 font-medium">حالة البيع</th>
                    <th class="px-3 py-2 font-medium">التجهيز (أيام)</th>
                    <th class="px-3 py-2 font-medium">المخزون / المحجوز</th>
                    <th class="px-3 py-2"><span class="sr-only">إجراءات</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand-200">
                @forelse ($product->variants as $v)
                    <tr wire:key="v-{{ $v->id }}" @class(['opacity-50' => ! $v->is_active])>
                        <td class="px-3 py-2.5">
                            <div class="flex items-center gap-2">
                                @if ($v->color)<span class="size-4 rounded-full ring-1 ring-sand-300" style="background: {{ $v->color->hex }}"></span>@endif
                                {{ $v->optionsLabel('ar') ?: 'بدون خيارات' }}
                                @unless ($v->is_active)<span class="badge bg-sand-200 text-muted">موقوف</span>@endunless
                                @if ($v->is_customizable)<span class="badge bg-brand-50 text-brand-700">قابل للتخصيص</span>@endif
                            </div>
                        </td>
                        <td class="px-3 py-2.5 font-mono text-xs" dir="ltr">{{ $v->sku }}</td>
                        <td class="px-3 py-2.5 tabular">
                            {{ money($v->unitPrice(), '') }}
                            @if ((float) $v->price_delta != 0)<span class="text-xs text-muted" dir="ltr">({{ (float) $v->price_delta > 0 ? '+' : '' }}{{ (float) $v->price_delta }})</span>@endif
                        </td>
                        <td class="px-3 py-2.5">{{ $v->sale_mode->label('ar') }}</td>
                        <td class="px-3 py-2.5 tabular">{{ $v->prep_days_min }}–{{ $v->prep_days_max }}</td>
                        <td class="px-3 py-2.5 tabular">
                            {{ $v->stock }} / {{ $v->reserved }}
                            @if ($v->isLowStock())<span class="badge bg-red-50 text-red-800">منخفض</span>@endif
                        </td>
                        <td class="px-3 py-2.5 text-left">
                            <button type="button" wire:click="edit({{ $v->id }})" class="btn btn-ghost btn-sm">تعديل</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-8 text-center text-muted">لا توجد متغيرات. أضيفي متغيرًا واحدًا على الأقل ليظهر المنتج في المتجر.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($product->variants->isNotEmpty())
        <p class="mt-3 text-xs text-muted">لتعديل كميات المخزون استخدمي <a href="{{ route('admin.inventory.index', ['q' => $product->variants->first()->sku]) }}" wire:navigate class="text-brand-700 underline">شاشة المخزون</a> — كل تعديل يُسجَّل مع سببه.</p>
    @endif

    @if ($showForm)
        <x-admin.modal :title="$editingId ? 'تعديل متغير' : 'متغير جديد'" size="max-w-2xl">
            <form wire:submit="save" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="v-color" class="field-label">اللون</label>
                        <select id="v-color" wire:model="variant.color_id" class="field-input">
                            <option value="">—</option>
                            @foreach ($colors as $c)<option value="{{ $c->id }}">{{ $c->tr('name', 'ar') }}</option>@endforeach
                        </select>
                        @error('variant.color_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="v-size" class="field-label">المقاس</label>
                        <select id="v-size" wire:model="variant.size_id" class="field-input">
                            <option value="">—</option>
                            @foreach ($sizes as $s)<option value="{{ $s->id }}">{{ $s->tr('name', 'ar') }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="v-mat" class="field-label">الخامة</label>
                        <select id="v-mat" wire:model="variant.material_id" class="field-input">
                            <option value="">—</option>
                            @foreach ($materials as $m)<option value="{{ $m->id }}">{{ $m->tr('name', 'ar') }}</option>@endforeach
                        </select>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="v-sku" class="field-label">SKU</label>
                        <input id="v-sku" wire:model="variant.sku" dir="ltr" class="field-input font-mono uppercase">
                        @error('variant.sku') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="v-delta" class="field-label">فرق السعر عن الأساسي</label>
                        <input id="v-delta" type="number" step="0.01" dir="ltr" wire:model="variant.price_delta" class="field-input tabular" @disabled(! $canPrice)>
                        <p class="field-hint">السعر الأساسي {{ money($product->base_price, '') }} — اكتبي 0 إذا كان مساويًا.</p>
                        @error('variant.price_delta') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="v-mode" class="field-label">حالة البيع</label>
                        <select id="v-mode" wire:model="variant.sale_mode" class="field-input">
                            @foreach ($saleModes as $m)<option value="{{ $m->value }}">{{ $m->label('ar') }}</option>@endforeach
                        </select>
                    </div>
                </div>

                <fieldset class="grid gap-4 sm:grid-cols-3">
                    <legend class="field-label sm:col-span-3">مدة التجهيز بأيام العمل (منفصلة عن مدة التوصيل)</legend>
                    <div>
                        <label for="v-pmin" class="mb-1 block text-xs text-muted">من</label>
                        <input id="v-pmin" type="number" min="0" wire:model="variant.prep_days_min" class="field-input tabular">
                        @error('variant.prep_days_min') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="v-pmax" class="mb-1 block text-xs text-muted">إلى</label>
                        <input id="v-pmax" type="number" min="0" wire:model="variant.prep_days_max" class="field-input tabular">
                        @error('variant.prep_days_max') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="v-low" class="mb-1 block text-xs text-muted">حد تنبيه المخزون (فارغ = الافتراضي)</label>
                        <input id="v-low" type="number" min="0" wire:model="variant.low_stock_threshold" class="field-input tabular">
                    </div>
                </fieldset>

                @unless ($editingId)
                    <div>
                        <label for="v-init" class="field-label">الرصيد الافتتاحي</label>
                        <input id="v-init" type="number" min="0" wire:model="variant.initial_stock" class="field-input tabular max-w-40" @disabled(! $canStock)>
                        <p class="field-hint">{{ $canStock ? 'يُسجَّل كحركة مخزون «رصيد افتتاحي».' : 'إدخال المخزون يتطلب صلاحية تعديل المخزون.' }}</p>
                        @error('variant.initial_stock') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endunless

                <div class="flex flex-wrap gap-5 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" wire:model="variant.is_active" class="accent-brand-700"> نشط</label>
                    <label class="flex items-center gap-2"><input type="checkbox" wire:model="variant.is_customizable" class="accent-brand-700"> قابل للتخصيص (يُستخدم في «صمّمي شنطتك»)</label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeForm" class="btn btn-ghost">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ المتغير</button>
                </div>
            </form>
        </x-admin.modal>
    @endif
</section>
