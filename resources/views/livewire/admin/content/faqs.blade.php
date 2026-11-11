<div>
    <x-admin.page-header title="الأسئلة الشائعة" subtitle="تظهر في صفحة الأسئلة الشائعة بالترتيب المحدد.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="btn btn-primary btn-sm">+ سؤال</button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="card divide-y divide-sand-200">
        @forelse ($faqs as $faq)
            <div class="flex flex-wrap items-start justify-between gap-3 px-4 py-3" wire:key="faq-{{ $faq->id }}">
                <div class="min-w-0 flex-1">
                    <p class="font-medium"><span class="text-xs text-muted tabular">{{ $faq->sort_order }}.</span> {{ $faq->tr('question', 'ar') }}</p>
                    <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $faq->tr('answer', 'ar') }}</p>
                </div>
                <div class="flex items-center gap-1">
                    @unless ($faq->is_active)<span class="badge bg-sand-200 text-muted">مخفي</span>@endunless
                    <button type="button" wire:click="edit({{ $faq->id }})" class="btn btn-ghost btn-sm">تعديل</button>
                    <button type="button" wire:click="delete({{ $faq->id }})" wire:confirm="حذف هذا السؤال؟" class="btn btn-ghost btn-sm text-red-700">حذف</button>
                </div>
            </div>
        @empty
            <p class="px-4 py-10 text-center text-muted">لا توجد أسئلة بعد.</p>
        @endforelse
    </div>

    @if ($showForm)
        <x-admin.modal :title="$editingId ? 'تعديل سؤال' : 'سؤال جديد'" size="max-w-3xl">
            <form wire:submit="save" class="space-y-4">
                <x-admin.translated-input model="form.question" label="السؤال" required />
                <x-admin.translated-input model="form.answer" label="الإجابة" textarea :rows="5" required />
                <div class="flex items-end gap-5">
                    <div>
                        <label for="faq-sort" class="field-label">الترتيب</label>
                        <input id="faq-sort" type="number" min="0" wire:model="form.sort_order" class="field-input max-w-28">
                    </div>
                    <label class="flex items-center gap-2 pb-2.5 text-sm"><input type="checkbox" wire:model="form.is_active" class="accent-brand-700"> ظاهر</label>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="closeForm" class="btn btn-ghost">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ</button>
                </div>
            </form>
        </x-admin.modal>
    @endif
</div>
