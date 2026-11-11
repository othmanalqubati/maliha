@props(['model', 'label', 'textarea' => false, 'rows' => 3, 'required' => false, 'hint' => null])
{{-- حقل مترجم: عربي (أساسي) + إنجليزي (اختياري، يعود للعربي عند فراغه) --}}
<div>
    <p class="field-label">{{ $label }} @if ($required)<span class="text-red-700" aria-hidden="true">*</span>@endif</p>
    <div class="grid gap-3 md:grid-cols-2">
        @foreach (\App\Support\Locales::all() as $code => $locale)
            <label class="block">
                <span class="mb-1 block text-xs text-muted">{{ $locale['name'] }}{{ $code !== 'ar' ? ' (اختياري)' : '' }}</span>
                @if ($textarea)
                    <textarea wire:model="{{ $model }}.{{ $code }}" rows="{{ $rows }}" dir="{{ $locale['dir'] }}" class="field-input"></textarea>
                @else
                    <input wire:model="{{ $model }}.{{ $code }}" dir="{{ $locale['dir'] }}" class="field-input">
                @endif
                @error($model.'.'.$code) <span class="field-error block">{{ $message }}</span> @enderror
            </label>
        @endforeach
    </div>
    @if ($hint)
        <p class="field-hint">{{ $hint }}</p>
    @endif
</div>
