@php
    use App\Support\CatalogPresenter;

    $variantsData = CatalogPresenter::variantsPayload($product);
    // الاختيار الافتراضي (أول متغير قابل للشراء) يُعرض من الخادم أيضًا لمحركات البحث وعند تعطل السكربتات
    $default = collect($variantsData)->first(fn ($v) => in_array($v['availability'], ['ready', 'made_to_order'], true)) ?? ($variantsData[0] ?? null);
    $imagesData = CatalogPresenter::imagesPayload($product);
    $groups = CatalogPresenter::optionGroups($product);
    $groupLabels = ['color' => __('catalog.product.color'), 'size' => __('catalog.product.size'), 'material' => __('catalog.product.material')];
    $whatsapp = setting('contact.whatsapp');
    $cover = $product->images->first();
    $metaTitle = $product->tr('meta_title') ?: $product->tr('name');
    $metaDescription = $product->tr('meta_description') ?: ($product->tr('short_description') ?: str($product->tr('description'))->limit(160)->value());
@endphp
<x-layouts.store :title="$metaTitle" :description="$metaDescription" :image="$cover?->url('large')">
    <x-slot:head>
        <meta property="og:type" content="product">
        @unless ($isPreview)
            <script type="application/ld+json">{!! json_encode(CatalogPresenter::jsonLd($product), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
        @else
            <meta name="robots" content="noindex">
        @endunless
    </x-slot:head>

    @if ($isPreview)
        <div class="bg-champagne px-4 py-2 text-center text-sm text-white">معاينة لفريق العمل — هذا المنتج غير ظاهر للعملاء ({{ $product->status->label() }}).</div>
    @endif

    <div class="container-page py-6 lg:py-10"
         x-data="productPage(@js($variantsData), @js($imagesData), @js(array_keys($groups)), @js([
            'whatsapp' => \App\Support\Phone::digitsForWhatsapp($whatsapp),
            'message' => __('catalog.product.whatsapp_message'),
            'product' => $product->tr('name'),
            'url' => url()->current(),
            'unavailable' => __('catalog.product.choose_combination'),
            'names' => collect($groups)->map(fn ($items) => collect($items)->pluck('name', 'id'))->all(),
         ]))">

        <nav class="mb-5 text-xs text-muted" aria-label="breadcrumb">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><a href="{{ lroute('home') }}" class="hover:text-brand-700">{{ __('store.nav.home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ lroute('shop') }}" class="hover:text-brand-700">{{ __('store.nav.shop') }}</a></li>
                @if ($product->category)
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ lroute('shop', ['category' => $product->category->slug]) }}" class="hover:text-brand-700">{{ $product->category->tr('name') }}</a></li>
                @endif
            </ol>
        </nav>

        <div class="grid gap-8 lg:grid-cols-2 lg:gap-14">
            {{-- معرض الصور --}}
            <section aria-label="{{ __('catalog.product.image_n', ['n' => '']) }}" class="lg:sticky lg:top-24 lg:self-start">
                <div class="arch relative aspect-[4/5] bg-sand-200">
                    <template x-if="current">
                        <button type="button" class="block size-full cursor-zoom-in" @click="openZoom()" aria-label="{{ __('catalog.product.zoom') }}">
                            <img :src="current.medium" :srcset="current.srcset || null" sizes="(min-width: 1024px) 50vw, 100vw"
                                 :alt="current.alt" class="size-full object-cover" fetchpriority="high">
                        </button>
                    </template>
                    @if ($cover)
                        <noscript><img src="{{ $cover->url('medium') }}" alt="{{ $cover->altText($product) }}" class="size-full object-cover"></noscript>
                    @else
                        <div class="flex size-full items-center justify-center"><x-brand.mark class="size-24 opacity-30" /></div>
                    @endif
                    <div class="absolute end-3 top-6"><x-store.wishlist-button :product-id="$product->id" class="bg-white/90 shadow-sm" size="size-6" /></div>
                </div>

                <div class="mt-3 flex gap-2 overflow-x-auto pb-1" x-show="gallery.length > 1" role="list">
                    <template x-for="(img, i) in gallery" :key="img.id">
                        <button type="button" role="listitem" @click="index = i"
                                class="size-16 shrink-0 overflow-hidden rounded-xl border-2 transition sm:size-20"
                                :class="i === index ? 'border-brand-700' : 'border-transparent opacity-80 hover:opacity-100'"
                                :aria-label="@js(__('catalog.product.image_n', ['n' => ''])) + (i + 1)" :aria-current="i === index">
                            <img :src="img.thumb" alt="" class="size-full object-cover" loading="lazy">
                        </button>
                    </template>
                </div>
            </section>

            {{-- التفاصيل والاختيار --}}
            <section>
                @if ($product->productModel)
                    <p class="eyebrow">{{ $product->productModel->tr('name') }}</p>
                @endif
                <h1 class="mt-2 text-2xl leading-[1.5] font-bold text-brand-800 sm:text-3xl">{{ $product->tr('name') }}</h1>
                @if ($product->tr('short_description'))
                    <p class="mt-2 leading-7 text-muted">{{ $product->tr('short_description') }}</p>
                @endif

                <p class="mt-5 text-2xl font-bold text-brand-700 tabular" aria-live="polite">
                    <span x-text="selected ? selected.priceText : @js(money($product->min_price))">{{ $default['priceText'] ?? money($product->min_price) }}</span>
                </p>
                <p class="mt-1 text-xs text-muted">{{ __('catalog.product.price_note') }}</p>

                {{-- الخيارات --}}
                <div class="mt-6 space-y-5">
                    @foreach ($groups as $key => $items)
                        <fieldset>
                            <legend class="mb-2 text-sm font-semibold">
                                {{ $groupLabels[$key] }}:
                                <span class="font-normal text-muted" x-text="labelFor('{{ $key }}')"></span>
                            </legend>
                            <div class="flex flex-wrap gap-2.5">
                                @foreach ($items as $item)
                                    @if ($key === 'color')
                                        <label class="relative cursor-pointer" title="{{ $item['name'] }}">
                                            <input type="radio" name="opt-{{ $key }}" value="{{ $item['id'] }}" x-model.number="choice.{{ $key }}" class="peer sr-only">
                                            <span class="sr-only">{{ $item['name'] }}</span>
                                            <span class="block size-10 rounded-full ring-offset-2 ring-offset-ivory peer-checked:ring-2 peer-checked:ring-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400 {{ $item['light'] ? 'border border-sand-300' : '' }}"
                                                  style="background: {{ $item['hex'] }}" :class="!isPossible('{{ $key }}', {{ $item['id'] }}) && 'opacity-30'"></span>
                                        </label>
                                    @else
                                        <label class="cursor-pointer">
                                            <input type="radio" name="opt-{{ $key }}" value="{{ $item['id'] }}" x-model.number="choice.{{ $key }}" class="peer sr-only">
                                            <span class="block rounded-full border border-sand-300 px-4 py-2 text-sm transition peer-checked:border-brand-700 peer-checked:bg-brand-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400"
                                                  :class="!isPossible('{{ $key }}', {{ $item['id'] }}) && 'line-through opacity-40'">{{ $item['name'] }}</span>
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>

                {{-- التوفر ومدة التجهيز للاختيار الفعلي --}}
                <div class="mt-6 rounded-2xl border border-sand-200 bg-white p-4" aria-live="polite">
                    <div x-show="selected" class="space-y-1.5 text-sm">
                        <p class="flex items-center gap-2 font-semibold {{ ['ready' => 'text-brand-700', 'made_to_order' => 'text-champagne'][$default['availability'] ?? ''] ?? 'text-red-700' }}"
                           :class="selected && { 'text-brand-700': selected.availability === 'ready', 'text-champagne': selected.availability === 'made_to_order', 'text-red-700': ['out_of_stock','unavailable'].includes(selected.availability) }">
                            <span class="size-2 rounded-full bg-current"></span>
                            <span x-text="selected?.availabilityText">{{ $default['availabilityText'] ?? '' }}</span>
                            <span x-show="selected?.lowText" x-text="selected?.lowText" class="badge bg-red-50 font-normal text-red-800" @unless ($default['lowText'] ?? null) style="display: none" @endunless>{{ $default['lowText'] ?? '' }}</span>
                        </p>
                        <p x-show="selected?.prepText" x-text="selected?.prepText" class="text-ink/80">{{ $default['prepText'] ?? '' }}</p>
                        <p class="text-xs text-muted">{{ __('catalog.prep.separate_note') }}</p>
                    </div>
                    <p x-show="!selected" x-cloak class="text-sm text-muted">{{ __('catalog.product.choose_combination') }}</p>
                </div>

                {{-- الكمية --}}
                <div class="mt-5 flex flex-wrap items-center gap-3" x-show="selected && selected.maxQty > 0">
                    <span class="text-sm font-semibold" id="qty-label">{{ __('catalog.product.quantity') }}</span>
                    <div class="flex items-center rounded-full border border-sand-300 bg-white" role="group" aria-labelledby="qty-label">
                        <button type="button" class="px-4 py-2 text-lg disabled:opacity-30" @click="qty = Math.max(1, qty - 1)" :disabled="qty <= 1" aria-label="{{ __('catalog.product.decrease') }}">−</button>
                        <span class="w-8 text-center tabular" x-text="qty" aria-live="polite"></span>
                        <button type="button" class="px-4 py-2 text-lg disabled:opacity-30" @click="qty = Math.min(selected.maxQty, qty + 1)" :disabled="qty >= selected.maxQty" aria-label="{{ __('catalog.product.increase') }}">+</button>
                    </div>
                </div>

                {{-- الشراء: زر السلة يُفعَّل مع وحدة الطلبات — حتى ذلك الحين الاستفسار عبر واتساب --}}
                <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                    <a :href="whatsappUrl()" x-show="config.whatsapp" target="_blank" rel="noopener" class="btn btn-primary flex-1">
                        <x-icon name="whatsapp" class="size-5" /> {{ __('catalog.product.whatsapp_inquiry') }}
                    </a>
                </div>
                <p class="mt-3 text-xs text-muted" x-show="selected">{{ __('catalog.product.sku') }}: <span dir="ltr" class="font-mono" x-text="selected?.sku"></span></p>

                {{-- التفاصيل --}}
                <div class="mt-8 divide-y divide-sand-200 border-y border-sand-200">
                    @foreach (['description' => __('catalog.product.description'), 'dimensions' => __('catalog.product.dimensions'), 'care' => __('catalog.product.care')] as $field => $label)
                        @if ($product->tr($field))
                            <details class="group py-4" @if ($loop->first) open @endif>
                                <summary class="flex cursor-pointer list-none items-center justify-between font-semibold text-brand-800">
                                    {{ $label }}
                                    <span class="text-xl transition group-open:rotate-45" aria-hidden="true">+</span>
                                </summary>
                                <div class="mt-3 space-y-3 text-sm leading-7 text-ink/85">
                                    @foreach (preg_split("/\n\s*\n/", $product->tr($field)) as $paragraph)
                                        <p>{!! nl2br(e(trim($paragraph))) !!}</p>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    @endforeach
                </div>
            </section>
        </div>

        {{-- التكبير --}}
        <div x-show="zoom" x-cloak class="fixed inset-0 z-50 flex flex-col bg-brand-900/95" role="dialog" aria-modal="true" aria-label="{{ __('catalog.product.zoom') }}"
             x-trap.noscroll="zoom" @keydown.escape.window="zoom = false" @keydown.arrow-left.window="zoom && step(document.dir === 'rtl' ? 1 : -1)" @keydown.arrow-right.window="zoom && step(document.dir === 'rtl' ? -1 : 1)">
            <div class="flex items-center justify-between p-3 text-white">
                <span class="text-sm tabular" x-text="(index + 1) + ' / ' + gallery.length"></span>
                <button type="button" @click="zoom = false" class="rounded-full p-2 hover:bg-white/10" aria-label="{{ __('catalog.product.close') }}"><x-icon name="close" class="size-6" /></button>
            </div>
            <div class="relative flex-1 overflow-auto" style="touch-action: pinch-zoom;">
                <template x-if="current">
                    <img :src="current.large" :alt="current.alt" @click="zoomed = !zoomed"
                         class="mx-auto h-full max-w-full object-contain transition-transform duration-300"
                         :class="zoomed ? 'scale-[2] cursor-zoom-out' : 'cursor-zoom-in'" :style="zoomed && `transform-origin: ${origin}`"
                         @mousemove="origin = `${($event.offsetX / $event.target.width) * 100}% ${($event.offsetY / $event.target.height) * 100}%`">
                </template>
                <button type="button" x-show="gallery.length > 1" @click="step(-1)" class="absolute start-2 top-1/2 -translate-y-1/2 rounded-full bg-white/10 p-3 text-white hover:bg-white/20" aria-label="{{ __('catalog.product.prev_image') }}">
                    <x-icon name="arrow-left" class="size-5 rotate-180 rtl:rotate-0" />
                </button>
                <button type="button" x-show="gallery.length > 1" @click="step(1)" class="absolute end-2 top-1/2 -translate-y-1/2 rounded-full bg-white/10 p-3 text-white hover:bg-white/20" aria-label="{{ __('catalog.product.next_image') }}">
                    <x-icon name="arrow-left" class="size-5 rtl:rotate-180 ltr:rotate-0" />
                </button>
            </div>
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-20" aria-labelledby="related-title">
                <h2 id="related-title" class="mb-6 text-2xl font-bold text-brand-800">{{ __('catalog.product.related') }}</h2>
                <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <x-store.product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <x-slot:scripts>
        <script>
            function productPage(variants, images, groups, config) {
                return {
                    variants, images, groups, config,
                    choice: {},
                    qty: 1,
                    index: 0,
                    zoom: false,
                    zoomed: false,
                    origin: '50% 50%',
                    init() {
                        // اختيار أول متغير قابل للشراء افتراضيًا
                        const first = this.variants.find(v => ['ready', 'made_to_order'].includes(v.availability)) || this.variants[0];
                        if (first) this.groups.forEach(g => this.choice[g] = first[g]);
                        this.$watch('choice.color', () => { this.index = 0; });
                        this.$watch('selected', (v) => { if (v) this.qty = Math.min(this.qty, Math.max(1, v.maxQty)); });
                    },
                    get selected() {
                        return this.variants.find(v => this.groups.every(g => v[g] === (this.choice[g] ?? null))) || null;
                    },
                    get gallery() {
                        const color = this.choice.color;
                        const forColor = this.images.filter(i => i.color === color);
                        const general = this.images.filter(i => i.color === null);
                        const list = color ? [...forColor, ...general] : this.images;
                        return list.length ? list : this.images;
                    },
                    get current() {
                        return this.gallery[this.index] || this.gallery[0] || null;
                    },
                    // الخيار ممكن إذا وُجد متغير قابل للشراء يحمله ويتوافق مع باقي الاختيارات الحالية
                    isPossible(group, id) {
                        return this.variants.some(v => v[group] === id
                            && ['ready', 'made_to_order'].includes(v.availability)
                            && this.groups.every(g => g === group || this.choice[g] == null || v[g] === this.choice[g]));
                    },
                    labelFor(group) {
                        return this.config.names[group]?.[this.choice[group]] ?? '';
                    },
                    step(d) {
                        const n = this.gallery.length;
                        this.index = (this.index + d + n) % n;
                        this.zoomed = false;
                    },
                    openZoom() {
                        this.zoom = true;
                        this.zoomed = false;
                    },
                    whatsappUrl() {
                        const v = this.selected;
                        const text = this.config.message
                            .replace(':product', this.config.product)
                            .replace(':options', v ? v.options : '')
                            .replace(':sku', v ? v.sku : '—')
                            .replace(':url', this.config.url);
                        return `https://wa.me/${this.config.whatsapp}?text=${encodeURIComponent(text)}`;
                    },
                };
            }
        </script>
    </x-slot:scripts>
</x-layouts.store>
