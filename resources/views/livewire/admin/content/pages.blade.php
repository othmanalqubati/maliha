<div>
    <x-admin.page-header title="الصفحات والسياسات" subtitle="نصوص السياسات المرفقة مسودات أولية للمراجعة وليست نصوصًا قانونية معتمدة.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="btn btn-primary btn-sm">+ صفحة</button>
        </x-slot:actions>
    </x-admin.page-header>

    @error('delete')
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <div class="card divide-y divide-sand-200">
        @forelse ($pages as $page)
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3" wire:key="pg-{{ $page->id }}">
                <div>
                    <p class="font-medium">{{ $page->tr('title', 'ar') }}</p>
                    <p class="text-xs text-muted" dir="ltr">/pages/{{ $page->slug }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge {{ $page->type === 'policy' ? 'bg-brand-50 text-brand-700' : 'bg-sand-100 text-muted' }}">{{ $page->type === 'policy' ? 'سياسة' : 'صفحة' }}</span>
                    @if ($page->needs_review)<span class="badge bg-sand-200 text-champagne">مسودة للمراجعة</span>@endif
                    <span @class(['badge', 'bg-brand-100 text-brand-800' => $page->is_published, 'bg-sand-200 text-muted' => ! $page->is_published])>{{ $page->is_published ? 'منشورة' : 'غير منشورة' }}</span>
                    @if ($page->is_published)
                        <a href="{{ lroute('pages.show', $page, 'ar') }}" target="_blank" class="btn btn-ghost btn-sm">عرض</a>
                    @endif
                    <button type="button" wire:click="edit({{ $page->id }})" class="btn btn-ghost btn-sm">تعديل</button>
                    @unless (in_array($page->slug, \App\Models\Page::POLICY_SLUGS, true))
                        <button type="button" wire:click="delete({{ $page->id }})" wire:confirm="حذف هذه الصفحة؟" class="btn btn-ghost btn-sm text-red-700">حذف</button>
                    @endunless
                </div>
            </div>
        @empty
            <p class="px-4 py-10 text-center text-muted">لا توجد صفحات.</p>
        @endforelse
    </div>

    @if ($showForm)
        <x-admin.modal :title="$editingId ? 'تعديل صفحة' : 'صفحة جديدة'" size="max-w-4xl">
            <form wire:submit="save" class="space-y-4">
                <x-admin.translated-input model="form.title" label="العنوان" required />
                <x-admin.translated-input model="form.body" label="النص" textarea :rows="14"
                    hint="افصلي بين الفقرات بسطر فارغ. ابدئي العنوان الفرعي بـ ## والقائمة بـ - في بداية كل سطر." />
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="pg-slug" class="field-label">الرابط</label>
                        <input id="pg-slug" wire:model="form.slug" dir="ltr" class="field-input" @readonly($isPolicy)>
                        @error('form.slug') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="pg-type" class="field-label">النوع</label>
                        <select id="pg-type" wire:model="form.type" class="field-input">
                            <option value="page">صفحة</option>
                            <option value="policy">سياسة (تظهر في تذييل الموقع)</option>
                        </select>
                    </div>
                    <div>
                        <label for="pg-sort" class="field-label">الترتيب</label>
                        <input id="pg-sort" type="number" min="0" wire:model="form.sort_order" class="field-input">
                    </div>
                </div>
                <div class="flex flex-wrap gap-5 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" wire:model="form.is_published" class="accent-brand-700"> منشورة</label>
                    <label class="flex items-center gap-2"><input type="checkbox" wire:model="form.needs_review" class="accent-brand-700"> تحتاج مراجعة (تظهر في جاهزية الإطلاق)</label>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="closeForm" class="btn btn-ghost">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ</button>
                </div>
            </form>
        </x-admin.modal>
    @endif
</div>
