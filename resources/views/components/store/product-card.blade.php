@props(['product', 'eager' => false])
@php
    $variants = $product->variants->where('is_active', true);
    $colors = $variants->pluck('color')->filter()->unique('id')->sortBy('sort_order')->take(5);
    $hasReady = $variants->contains(fn ($v) => $v->availability() === 'ready');
    $hasMade = $variants->contains(fn ($v) => $v->availability() === 'made_to_order');
    $soldOut = ! $hasReady && ! $hasMade;
    $range = (float) $product->max_price > (float) $product->min_price;
    $url = lroute('products.show', $product);
@endphp
<article {{ $attributes->merge(['class' => 'group relative']) }}>
    <a href="{{ $url }}" class="block focus-visible:outline-offset-4">
        <div class="arch relative aspect-[4/5] bg-sand-200">
            @if ($product->coverImage)
                <img src="{{ $product->coverImage->url('medium') }}"
                     @if ($product->coverImage->srcset()) srcset="{{ $product->coverImage->srcset() }}" sizes="(min-width: 1024px) 25vw, 50vw" @endif
                     alt="{{ $product->coverImage->altText($product) }}"
                     @if ($product->coverImage->width) width="{{ $product->coverImage->width }}" height="{{ $product->coverImage->height }}" @endif
                     loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async"
                     class="size-full object-cover transition duration-500 group-hover:scale-[1.03]">
            @else
                <div class="flex size-full items-center justify-center"><x-brand.mark class="size-16 opacity-30" /></div>
            @endif
            <div class="absolute start-3 bottom-3 flex flex-wrap gap-1">
                @if ($soldOut)
                    <span class="badge bg-white/95 text-muted">{{ __('catalog.badge.out_of_stock') }}</span>
                @else
                    @if ($hasReady)<span class="badge bg-white/95 text-brand-800">{{ __('catalog.badge.ready') }}</span>@endif
                    @if ($hasMade)<span class="badge bg-brand-800/90 text-white">{{ __('catalog.badge.made_to_order') }}</span>@endif
                @endif
            </div>
        </div>
        <div class="mt-3 px-1">
            <h3 class="text-sm font-semibold leading-6 text-ink sm:text-base">{{ $product->tr('name') }}</h3>
            <p class="mt-0.5 text-sm text-brand-700 tabular">
                @if ($range)<span class="text-xs text-muted">{{ __('catalog.shop.from') }}</span>@endif
                {{ money($product->min_price) }}
            </p>
        </div>
    </a>
    <div class="mt-2 flex items-center justify-between px-1">
        <div class="flex gap-1" aria-label="{{ __('catalog.product.color') }}">
            @foreach ($colors as $color)
                <span class="size-3.5 rounded-full {{ $color->isLight() ? 'ring-1 ring-sand-300' : '' }}" style="background: {{ $color->hex }}" title="{{ $color->tr('name') }}"></span>
            @endforeach
        </div>
        <x-store.wishlist-button :product-id="$product->id" class="-me-1" />
    </div>
</article>
