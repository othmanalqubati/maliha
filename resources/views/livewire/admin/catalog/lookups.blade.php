<div>
    <x-admin.page-header :title="$config['label']" subtitle="البيانات المرجعية للكتالوج. الإيقاف يخفي العنصر من الاختيارات دون حذف بياناته.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="btn btn-primary btn-sm">+ إضافة {{ $config['single'] }}</button>
        </x-slot:actions>
    </x-admin.page-header>

    <nav class="mb-5 flex gap-1 overflow-x-auto rounded-2xl bg-white p-1.5" aria-label="البيانات المرجعية">
        @foreach ($types as $key => $t)
            <a href="{{ route('admin.catalog.lookups', $key) }}" wire:navigate
               @class(['whitespace-nowrap rounded-xl px-4 py-2 text-sm', 'bg-brand-700 text-white' => $type === $key, 'text-muted hover:bg-sand-100' => $type !== $key])>{{ $t['label'] }}</a>
        @endforeach
    </nav>

    @error('delete')
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[560px] text-sm">
            <thead class="border-b border-sand-200 bg-sand-100/60 text-right text-xs text-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">الاسم</th>
                    <th class="px-4 py-3 font-medium">الرابط</th>
                    <th class="px-4 py-3 font-medium">الاستخدام</th>
                    <th class="px-4 py-3 font-medium">الترتيب</th>
                    <th class="px-4 py-3 font-medium">الحالة</th>
                    <th class="px-4 py-3"><span class="sr-only">إجراءات</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand-200">
                @forelse ($items as $item)
                    <tr wire:key="lk-{{ $item->id }}">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                @if ($config['hex'] ?? false)
                                    <span class="size-5 rounded-full ring-1 ring-sand-300" style="background: {{ $item->hex }}"></span>
                                @endif
                                <span class="font-medium">{{ $item->tr('name', 'ar') }}</span>
                                @if (! empty($item->name['en']))<span class="text-xs text-muted" dir="ltr">{{ $item->name['en'] }}</span>@endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs text-muted" dir="ltr">{{ $item->slug }}</td>
                        <td class="px-4 py-3 text-xs text-muted tabular">{{ $item->{$config['usage'].'_count'} }}</td>
                        <td class="px-4 py-3 tabular">{{ $item->sort_order }}</td>
                        <td class="px-4 py-3">
                            <span @class(['badge', 'bg-brand-100 text-brand-800' => $item->is_active, 'bg-sand-200 text-muted' => ! $item->is_active])>{{ $item->is_active ? 'نشط' : 'موقوف' }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <button type="button" wire:click="edit({{ $item->id }})" class="btn btn-ghost btn-sm">تعديل</button>
                                <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="حذف «{{ $item->tr('name', 'ar') }}» نهائيًا؟" class="btn btn-ghost btn-sm text-red-700">حذف</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-muted">لا توجد عناصر بعد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($showForm)
        <x-admin.modal :title="($editingId ? 'تعديل ' : 'إضافة ').$config['single']">
            <form wire:submit="save" class="space-y-4">
                <x-admin.translated-input model="form.name" label="الاسم" required />
                @if ($config['description'] ?? false)
                    <x-admin.translated-input model="form.description" label="وصف مختصر" textarea :rows="2" />
                @endif
                @if ($config['hex'] ?? false)
                    <div>
                        <label for="lk-hex" class="field-label">اللون</label>
                        <div class="flex items-center gap-3">
                            <input type="color" wire:model.live="form.hex" class="h-10 w-14 cursor-pointer rounded-lg border border-sand-300" aria-label="منتقي اللون">
                            <input id="lk-hex" wire:model.live="form.hex" dir="ltr" class="field-input max-w-32" placeholder="#0E4A3A">
                        </div>
                        @error('form.hex') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="lk-slug" class="field-label">الرابط (اختياري)</label>
                        <input id="lk-slug" wire:model="form.slug" dir="ltr" class="field-input" placeholder="يُولَّد تلقائيًا">
                        @error('form.slug') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="lk-sort" class="field-label">الترتيب</label>
                        <input id="lk-sort" type="number" min="0" wire:model="form.sort_order" class="field-input">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="accent-brand-700"> نشط</label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeForm" class="btn btn-ghost">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ</button>
                </div>
            </form>
        </x-admin.modal>
    @endif
</div>
