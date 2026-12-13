<section class="card p-5 sm:p-6" aria-labelledby="images-title">
    <div class="mb-4">
        <h2 id="images-title" class="text-base font-bold text-brand-800">الصور</h2>
        <p class="text-xs text-muted">الصورة الأولى هي الغلاف. اربطي الصور باللون لتتغير عند اختيار العميل للون. تُحوَّل الصور تلقائيًا إلى WebP بثلاثة مقاسات.</p>
    </div>

    <form wire:submit="upload" class="mb-5 space-y-3 rounded-xl border border-dashed border-sand-300 p-4">
        <div class="grid gap-3 sm:grid-cols-[1fr_auto_auto] sm:items-end">
            <div>
                <label for="img-files" class="field-label">اختيار صور (JPG / PNG / WebP، حتى 5MB وبأبعاد لا تقل عن 400×400 بكسل)</label>
                <input id="img-files" wire:key="img-files-{{ $uploadIteration }}" type="file" wire:model="uploads" multiple accept="image/jpeg,image/png,image/webp" class="block w-full text-sm file:me-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-brand-700">
                <div wire:loading wire:target="uploads" class="mt-1 text-xs text-muted">جارٍ تجهيز الملفات…</div>
                @error('uploads') <p class="field-error">{{ $message }}</p> @enderror
                @error('uploads.*') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="img-color" class="field-label">مرتبطة باللون</label>
                <select id="img-color" wire:model="uploadColorId" class="field-input">
                    <option value="">كل الألوان</option>
                    @foreach ($colors as $c)<option value="{{ $c->id }}">{{ $c->tr('name', 'ar') }}</option>@endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled" wire:target="upload,uploads">رفع</button>
        </div>

        @if (! empty($uploads))
            <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-3">
                <p class="mb-2 text-xs font-medium text-amber-900">صور جاهزة للرفع ({{ count($uploads) }}) — اضغطي «رفع» أو «حفظ التعديلات» لتثبيتها:</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($uploads as $idx => $file)
                        <div wire:key="pending-{{ $idx }}" class="relative flex items-center gap-2 rounded-lg border border-sand-200 bg-white p-1.5 pe-7 text-xs">
                            @if ($file->isPreviewable())
                                <img src="{{ $file->temporaryUrl() }}" alt="" class="size-10 rounded object-cover">
                            @endif
                            <span class="max-w-36 truncate" dir="ltr">{{ $file->getClientOriginalName() }}</span>
                            <button type="button" wire:click="removePendingUpload({{ $idx }})" class="absolute top-1 end-1 rounded px-1 text-red-700 hover:bg-red-50" aria-label="إزالة">×</button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </form>

    @if (session('image-status'))
        <p class="mb-3 text-sm text-brand-700" role="status">{{ session('image-status') }}</p>
    @endif

    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @forelse ($images as $i => $image)
            <li wire:key="img-{{ $image->id }}" class="overflow-hidden rounded-xl border border-sand-200 bg-white">
                <div class="relative aspect-square bg-sand-100">
                    <img src="{{ $image->url('thumb') }}" alt="{{ $image->tr('alt', 'ar') }}" class="size-full object-cover" loading="lazy">
                    @if ($i === 0)<span class="badge absolute top-2 start-2 bg-brand-700 text-white">الغلاف</span>@endif
                    @if ($image->color)
                        <span class="absolute bottom-2 start-2 inline-flex items-center gap-1 rounded-full bg-white/90 px-2 py-0.5 text-xs">
                            <span class="size-3 rounded-full ring-1 ring-sand-300" style="background: {{ $image->color->hex }}"></span>{{ $image->color->tr('name', 'ar') }}
                        </span>
                    @endif
                </div>
                <div class="flex items-center justify-between gap-1 p-1.5">
                    <div class="flex">
                        <button type="button" wire:click="move({{ $image->id }}, -1)" class="rounded p-1.5 hover:bg-sand-100 disabled:opacity-30" @disabled($i === 0) aria-label="تقديم">→</button>
                        <button type="button" wire:click="move({{ $image->id }}, 1)" class="rounded p-1.5 hover:bg-sand-100 disabled:opacity-30" @disabled($loop->last) aria-label="تأخير">←</button>
                    </div>
                    <div class="flex">
                        <button type="button" wire:click="edit({{ $image->id }})" class="rounded px-2 py-1 text-xs hover:bg-sand-100">تعديل</button>
                        <button type="button" wire:click="delete({{ $image->id }})" wire:confirm="حذف هذه الصورة نهائيًا؟" class="rounded px-2 py-1 text-xs text-red-700 hover:bg-red-50">حذف</button>
                    </div>
                </div>
            </li>
        @empty
            <li class="col-span-full py-6 text-center text-sm text-muted">لا توجد صور بعد.</li>
        @endforelse
    </ul>

    @if ($editingId)
        <x-admin.modal title="تعديل الصورة">
            <form wire:submit="saveImage" class="space-y-4">
                <div>
                    <label for="ie-color" class="field-label">اللون المرتبط</label>
                    <select id="ie-color" wire:model="editForm.color_id" class="field-input">
                        <option value="">كل الألوان</option>
                        @foreach ($colors as $c)<option value="{{ $c->id }}">{{ $c->tr('name', 'ar') }}</option>@endforeach
                    </select>
                </div>
                <x-admin.translated-input model="editForm.alt" label="وصف الصورة (لقارئات الشاشة ومحركات البحث)" />
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="closeForm" class="btn btn-ghost">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ</button>
                </div>
            </form>
        </x-admin.modal>
    @endif
</section>
