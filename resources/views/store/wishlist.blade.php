<x-layouts.store :title="__('catalog.wishlist.title')">
    <x-slot:head><meta name="robots" content="noindex"></x-slot:head>
    <div class="container-page py-8 lg:py-12">
        <h1 class="text-3xl font-bold text-brand-800 sm:text-4xl">{{ __('catalog.wishlist.title') }}</h1>
        <p class="mt-2 mb-8 text-muted">{{ __('catalog.wishlist.intro') }}</p>
        <livewire:store.wishlist />
    </div>
</x-layouts.store>
