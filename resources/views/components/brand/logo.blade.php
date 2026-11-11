@props(['tone' => 'brand', 'size' => 'md'])
@php
    $markSize = ['sm' => 'size-8', 'md' => 'size-10', 'lg' => 'size-14'][$size];
    $textSize = ['sm' => 'text-lg', 'md' => 'text-xl', 'lg' => 'text-3xl'][$size];
    $color = $tone === 'light' ? 'text-white' : 'text-brand-700';
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <x-brand.mark :class="$markSize" :tone="$tone" />
    <span class="font-display font-bold leading-none {{ $textSize }} {{ $color }}">{{ setting('general.store_name') }}</span>
</span>
