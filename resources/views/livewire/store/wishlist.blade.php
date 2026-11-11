<div x-data x-init="$wire.load(Array.from($store.wishlist.ids))" @wishlist-changed.window="$wire.load($event.detail)">
    @if (! $loaded)
        <div class="grid grid-cols-2 gap-6 md:grid-cols-4" aria-hidden="true">
            @foreach (range(1, 4) as $_)
                <div class="arch aspect-[4/5] animate-pulse bg-sand-200"></div>
            @endforeach
        </div>
    @elseif ($products->isEmpty())
        <div class="card flex flex-col items-center gap-4 px-6 py-16 text-center">
            <x-icon name="heart" class="size-10 text-sand-300" />
            <p class="text-muted">{{ __('catalog.wishlist.empty') }}</p>
            <a href="{{ lroute('shop') }}" class="btn btn-primary btn-sm">{{ __('catalog.wishlist.browse') }}</a>
        </div>
    @else
        <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 md:grid-cols-4">
            @foreach ($products as $product)
                <x-store.product-card :product="$product" wire:key="wl-{{ $product->id }}" />
            @endforeach
        </div>
    @endif
</div>
