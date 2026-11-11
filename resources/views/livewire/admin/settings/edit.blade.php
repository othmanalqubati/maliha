<div>
    <x-admin.page-header title="الإعدادات" subtitle="بيانات المتجر والتواصل والتشغيل. النصوص المترجمة تظهر حسب لغة الصفحة، وإذا تُركت الإنجليزية فارغة تُعرض العربية." />

    <nav class="mb-5 flex gap-1 overflow-x-auto rounded-2xl bg-white p-1.5" aria-label="أقسام الإعدادات">
        @foreach ($groups as $key => $label)
            <a href="{{ route('admin.settings', $key) }}" wire:navigate
               @class(['whitespace-nowrap rounded-xl px-4 py-2 text-sm transition', 'bg-brand-700 text-white' => $group === $key, 'text-muted hover:bg-sand-100' => $group !== $key])
               @if ($group === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <form wire:submit="save" class="card space-y-6 p-5 sm:p-6">
        @foreach ($definitions as $key => $definition)
            @php
                $field = \App\Livewire\Admin\Settings\Edit::field($key);
                $model = 'values.'.$field;
                $isSample = $settings->isSample($key);
            @endphp
            <div wire:key="setting-{{ $field }}">
                <div class="mb-1.5 flex flex-wrap items-center gap-2">
                    <span class="text-sm font-medium">{{ $definition['label'] }}</span>
                    @if ($isSample)
                        <span class="badge bg-sand-200 text-champagne">قيمة افتراضية — للمراجعة</span>
                    @endif
                </div>

                @if ($definition['translatable'] ?? false)
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach ($locales as $code => $locale)
                            <label class="block">
                                <span class="mb-1 block text-xs text-muted">{{ $locale['name'] }}{{ $code !== 'ar' ? ' (اختياري)' : '' }}</span>
                                @if ($definition['type'] === 'text')
                                    <textarea wire:model="{{ $model }}.{{ $code }}" rows="4" dir="{{ $locale['dir'] }}" class="field-input"></textarea>
                                @else
                                    <input wire:model="{{ $model }}.{{ $code }}" dir="{{ $locale['dir'] }}" class="field-input">
                                @endif
                            </label>
                            @error($model.'.'.$code) <p class="field-error md:col-span-2">{{ $message }}</p> @enderror
                        @endforeach
                    </div>
                @elseif ($definition['type'] === 'text')
                    <textarea id="{{ $field }}" wire:model="{{ $model }}" rows="4" class="field-input" aria-label="{{ $definition['label'] }}"></textarea>
                @elseif ($definition['type'] === 'bool')
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="{{ $model }}" class="accent-brand-700"> مفعّل
                    </label>
                @elseif ($definition['type'] === 'weekdays')
                    <div class="flex flex-wrap gap-2">
                        @foreach ($weekdays as $num => $dayName)
                            <label class="flex items-center gap-2 rounded-xl border border-sand-200 px-3 py-2 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                <input type="checkbox" value="{{ $num }}" wire:model="{{ $model }}" class="accent-brand-700"> {{ $dayName }}
                            </label>
                        @endforeach
                    </div>
                @elseif ($definition['type'] === 'timezone')
                    <select wire:model="{{ $model }}" class="field-input max-w-xs" aria-label="{{ $definition['label'] }}">
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}">{{ $tz }}</option>
                        @endforeach
                    </select>
                @else
                    <input wire:model="{{ $model }}" aria-label="{{ $definition['label'] }}"
                           type="{{ ['int' => 'number', 'url' => 'url', 'phone' => 'tel'][$definition['type']] ?? 'text' }}"
                           @if (in_array($definition['type'], ['url', 'phone', 'int'])) dir="ltr" @endif
                           class="field-input">
                @endif

                @if (! empty($definition['hint']))
                    <p class="field-hint">{{ $definition['hint'] }}</p>
                @endif
                @error($model) <p class="field-error">{{ $message }}</p> @enderror
            </div>
        @endforeach

        <div class="flex justify-end border-t border-sand-200 pt-5">
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">حفظ الإعدادات</span>
                <span wire:loading wire:target="save">جارٍ الحفظ…</span>
            </button>
        </div>
    </form>
</div>
