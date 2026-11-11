<x-layouts.store :title="$category ? $category->tr('name') : __('catalog.shop.title')"
                 :description="$category?->tr('description') ?: __('catalog.shop.intro')"
                 :canonical="$category ? lroute('shop', ['category' => $category->slug]) : lroute('shop')">
    <div class="container-page pt-8 pb-4 lg:pt-12">
        <h1 class="text-3xl font-bold text-brand-800 sm:text-4xl">{{ $category ? $category->tr('name') : __('catalog.shop.title') }}</h1>
        <p class="mt-2 max-w-2xl text-muted">{{ $category?->tr('description') ?: __('catalog.shop.intro') }}</p>
    </div>
    <livewire:store.shop />
</x-layouts.store>
