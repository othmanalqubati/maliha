<div class="container-page" x-data="{ filters: false }" @keydown.escape.window="filters = false">
    {{-- شريط البحث والترتيب --}}
    <div class="sticky top-16 z-20 -mx-4 flex items-center gap-2 border-b border-sand-200 bg-ivory/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-2xl sm:border sm:px-3 lg:top-20">
        <label class="relative flex-1">
            <span class="sr-only">{{ __('store.nav.search') }}</span>
            <x-icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-5 -translate-y-1/2 text-muted" />
            <input type="search" wire:model.live.debounce.400ms="q" class="field-input ps-10" placeholder="{{ __('catalog.shop.search') }}">
        </label>
        <button type="button" @click="filters = true" class="btn btn-outline btn-sm lg:hidden" :aria-expanded="filters" aria-controls="shop-filters">
            {{ __('catalog.shop.filters') }}
            @if ($this->activeFilterCount())<span class="badge bg-brand-700 text-white tabular">{{ $this->activeFilterCount() }}</span>@endif
        </button>
        <label class="hidden sm:block">
            <span class="sr-only">{{ __('catalog.shop.sort') }}</span>
            <select wire:model.live="sort" class="field-input">
                <option value="newest">{{ __('catalog.shop.sort_newest') }}</option>
                <option value="price_asc">{{ __('catalog.shop.sort_price_asc') }}</option>
                <option value="price_desc">{{ __('catalog.shop.sort_price_desc') }}</option>
            </select>
        </label>
    </div>

    <div class="mt-6 grid gap-8 lg:grid-cols-[16rem_1fr]">
        {{-- الفلاتر: لوحة جانبية على الكمبيوتر، ودرج منزلق على الجوال --}}
        <div x-show="filters" x-cloak class="fixed inset-0 z-40 bg-brand-900/40 lg:hidden" @click="filters = false"></div>
        <aside id="shop-filters"
               class="fixed inset-y-0 end-0 z-50 w-[88%] max-w-sm translate-x-full overflow-y-auto bg-ivory p-5 shadow-xl transition-transform rtl:-translate-x-full lg:static lg:z-auto lg:w-auto lg:max-w-none lg:translate-x-0 lg:overflow-visible lg:bg-transparent lg:p-0 lg:shadow-none lg:rtl:translate-x-0"
               :class="filters && '!translate-x-0'" aria-label="{{ __('catalog.shop.filters') }}">
            <div class="mb-4 flex items-center justify-between lg:hidden">
                <h2 class="text-lg font-bold text-brand-800">{{ __('catalog.shop.filters') }}</h2>
                <button type="button" @click="filters = false" class="rounded-full p-2 hover:bg-sand-200" aria-label="{{ __('catalog.product.close') }}"><x-icon name="close" /></button>
            </div>

            <div class="space-y-6">
                <label class="block sm:hidden">
                    <span class="field-label">{{ __('catalog.shop.sort') }}</span>
                    <select wire:model.live="sort" class="field-input">
                        <option value="newest">{{ __('catalog.shop.sort_newest') }}</option>
                        <option value="price_asc">{{ __('catalog.shop.sort_price_asc') }}</option>
                        <option value="price_desc">{{ __('catalog.shop.sort_price_desc') }}</option>
                    </select>
                </label>

                <fieldset>
                    <legend class="field-label">{{ __('catalog.shop.availability') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['' => __('catalog.shop.all'), 'ready' => __('catalog.badge.ready'), 'made_to_order' => __('catalog.badge.made_to_order')] as $value => $label)
                            <label class="cursor-pointer rounded-full border border-sand-300 px-3 py-1.5 text-sm has-[:checked]:border-brand-700 has-[:checked]:bg-brand-700 has-[:checked]:text-white">
                                <input type="radio" wire:model.live="availability" value="{{ $value }}" class="sr-only"> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                @if ($categories->isNotEmpty())
                    <label class="block">
                        <span class="field-label">{{ __('catalog.shop.category') }}</span>
                        <select wire:model.live="category" class="field-input">
                            <option value="">{{ __('catalog.shop.all') }}</option>
                            @foreach ($categories as $c)<option value="{{ $c->slug }}">{{ $c->tr('name') }}</option>@endforeach
                        </select>
                    </label>
                @endif

                @if ($models->isNotEmpty())
                    <label class="block">
                        <span class="field-label">{{ __('catalog.shop.model') }}</span>
                        <select wire:model.live="model" class="field-input">
                            <option value="">{{ __('catalog.shop.all') }}</option>
                            @foreach ($models as $m)<option value="{{ $m->slug }}">{{ $m->tr('name') }}</option>@endforeach
                        </select>
                    </label>
                @endif

                @if ($colorOptions->isNotEmpty())
                    <fieldset>
                        <legend class="field-label">{{ __('catalog.shop.color') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($colorOptions as $color)
                                <label class="group cursor-pointer" title="{{ $color->tr('name') }}">
                                    <input type="checkbox" wire:model.live="colors" value="{{ $color->slug }}" class="peer sr-only">
                                    <span class="sr-only">{{ $color->tr('name') }}</span>
                                    <span class="block size-8 rounded-full ring-offset-2 ring-offset-ivory peer-checked:ring-2 peer-checked:ring-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400 {{ $color->isLight() ? 'border border-sand-300' : '' }}" style="background: {{ $color->hex }}"></span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                @if ($materials->isNotEmpty())
                    <label class="block">
                        <span class="field-label">{{ __('catalog.shop.material') }}</span>
                        <select wire:model.live="material" class="field-input">
                            <option value="">{{ __('catalog.shop.all') }}</option>
                            @foreach ($materials as $m)<option value="{{ $m->slug }}">{{ $m->tr('name') }}</option>@endforeach
                        </select>
                    </label>
                @endif

                @if ($sizes->isNotEmpty())
                    <fieldset>
                        <legend class="field-label">{{ __('catalog.shop.size') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            <label class="cursor-pointer rounded-full border border-sand-300 px-3 py-1.5 text-sm has-[:checked]:border-brand-700 has-[:checked]:bg-brand-700 has-[:checked]:text-white">
                                <input type="radio" wire:model.live="size" value="" class="sr-only"> {{ __('catalog.shop.all') }}
                            </label>
                            @foreach ($sizes as $s)
                                <label class="cursor-pointer rounded-full border border-sand-300 px-3 py-1.5 text-sm has-[:checked]:border-brand-700 has-[:checked]:bg-brand-700 has-[:checked]:text-white">
                                    <input type="radio" wire:model.live="size" value="{{ $s->slug }}" class="sr-only"> {{ $s->tr('name') }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <fieldset>
                    <legend class="field-label">{{ __('catalog.shop.price') }} ({{ setting('store.currency_symbol') }})</legend>
                    <div class="grid grid-cols-2 gap-2">
                        <label><span class="sr-only">{{ __('catalog.shop.price_min') }}</span>
                            <input type="number" min="0" inputmode="numeric" wire:model.live.debounce.600ms="min" class="field-input tabular" placeholder="{{ __('catalog.shop.price_min') }}"></label>
                        <label><span class="sr-only">{{ __('catalog.shop.price_max') }}</span>
                            <input type="number" min="0" inputmode="numeric" wire:model.live.debounce.600ms="max" class="field-input tabular" placeholder="{{ __('catalog.shop.price_max') }}"></label>
                    </div>
                </fieldset>

                <div class="flex gap-2">
                    @if ($this->activeFilterCount() || $q !== '')
                        <button type="button" wire:click="clearFilters" class="btn btn-ghost btn-sm">{{ __('catalog.shop.clear') }}</button>
                    @endif
                    <button type="button" @click="filters = false" class="btn btn-primary btn-sm flex-1 lg:hidden">{{ __('catalog.shop.apply') }} ({{ $total }})</button>
                </div>
            </div>
        </aside>

        {{-- النتائج --}}
        <section aria-live="polite" aria-busy="false" wire:loading.attr="aria-busy">
            <p class="mb-4 text-sm text-muted">{{ trans_choice('catalog.shop.results', $total, ['count' => $total]) }}</p>

            @if ($products->isEmpty())
                <div class="card flex flex-col items-center gap-4 px-6 py-16 text-center">
                    <x-brand.mark class="size-14 opacity-40" />
                    <p class="text-muted">{{ __('catalog.shop.empty') }}</p>
                    <button type="button" wire:click="clearFilters" class="btn btn-outline btn-sm">{{ __('catalog.shop.clear') }}</button>
                </div>
            @else
                <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 md:grid-cols-3" wire:loading.class="opacity-60">
                    @foreach ($products as $product)
                        <x-store.product-card :product="$product" :eager="$loop->index < 4" wire:key="shop-{{ $product->id }}" />
                    @endforeach
                </div>
                @if ($products->count() < $total)
                    <div class="mt-10 text-center">
                        <button type="button" wire:click="loadMore" class="btn btn-outline" wire:loading.attr="disabled">{{ __('catalog.shop.load_more') }} ({{ $total - $products->count() }})</button>
                    </div>
                @endif
            @endif
        </section>
    </div>
</div>
