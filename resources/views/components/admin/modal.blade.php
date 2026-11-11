@props(['title', 'close' => 'closeForm', 'size' => 'max-w-lg'])
{{-- نافذة حوار للوحة التحكم: تُغلق بـ Esc وتحبس التركيز بداخلها --}}
<div class="fixed inset-0 z-50 flex items-end justify-center bg-brand-900/40 sm:items-center sm:p-4"
     x-data x-trap.noscroll="true" @keydown.escape.window="$wire.{{ $close }}()" role="dialog" aria-modal="true" aria-label="{{ $title }}">
    <div {{ $attributes->merge(['class' => "max-h-[92dvh] w-full {$size} overflow-y-auto rounded-t-2xl bg-white p-6 sm:rounded-2xl"]) }}>
        <div class="mb-5 flex items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-brand-800">{{ $title }}</h2>
            <button type="button" wire:click="{{ $close }}" class="rounded-lg p-1.5 text-muted hover:bg-sand-100" aria-label="إغلاق">
                <x-icon name="close" />
            </button>
        </div>
        {{ $slot }}
    </div>
</div>
