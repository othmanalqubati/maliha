@props(['productId', 'size' => 'size-5'])
{{-- المفضلة تُحفظ على جهاز الزائرة (localStorage) دون حساب --}}
<button type="button" x-data
        @click="$store.wishlist.toggle({{ (int) $productId }})"
        :aria-pressed="$store.wishlist.has({{ (int) $productId }}).toString()"
        :aria-label="$store.wishlist.has({{ (int) $productId }}) ? @js(__('catalog.product.remove_wishlist')) : @js(__('catalog.product.add_wishlist'))"
        aria-label="{{ __('catalog.product.add_wishlist') }}"
        {{ $attributes->merge(['class' => 'rounded-full p-2 text-brand-700 transition hover:bg-sand-200']) }}>
    <svg class="{{ $size }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"
         :fill="$store.wishlist.has({{ (int) $productId }}) ? 'currentColor' : 'none'" fill="none">
        <path d="M12 20s-7-4.4-9-8.5C1.5 8.4 3.6 5 7 5c2 0 3.3 1 5 3 1.7-2 3-3 5-3 3.4 0 5.5 3.4 4 6.5-2 4.1-9 8.5-9 8.5Z"/>
    </svg>
</button>
