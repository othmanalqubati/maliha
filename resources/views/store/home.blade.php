@php
    use App\Support\Locales;

    $hasShop = Route::has(Locales::routeName('shop'));
    $hasDesign = Route::has(Locales::routeName('design'));
    $designUrl = $hasDesign ? lroute('design') : lroute('contact');
    $whatsapp = whatsapp_link(setting('contact.whatsapp'), __('store.contact.whatsapp_greeting'));
@endphp
<x-layouts.store>
    {{-- الواجهة الرئيسية --}}
    <section class="relative overflow-hidden">
        <div class="container-page grid items-center gap-10 py-10 lg:grid-cols-2 lg:gap-16 lg:py-20">
            <div class="max-w-xl">
                <p class="eyebrow">{{ setting('general.store_name') }} · {{ setting('general.slogan') }}</p>
                <h1 class="mt-4 text-4xl leading-[1.35] font-bold text-brand-800 sm:text-5xl sm:leading-[1.3]">{{ setting('general.hero_title') }}</h1>
                <p class="mt-5 text-base leading-8 text-muted sm:text-lg">{{ setting('general.hero_subtitle') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ $hasShop ? lroute('shop') : lroute('contact') }}" class="btn btn-primary">
                        {{ __('store.home.shop_now') }}
                        <x-icon name="arrow-left" class="size-4 ltr:rotate-180" />
                    </a>
                    <a href="{{ $designUrl }}" class="btn btn-outline">
                        <x-icon name="palette" class="size-4" /> {{ __('store.home.design_cta') }}
                    </a>
                </div>
            </div>
            <div class="mx-auto w-full max-w-md lg:max-w-none">
                <x-brand.hero-art />
            </div>
        </div>
    </section>

    {{-- وعود الخدمة (وقائع تشغيلية يلتزم بها النظام — لا ادعاءات عن الخامات) --}}
    <section class="border-y border-sand-200 bg-white">
        <div class="container-page grid gap-8 py-10 sm:grid-cols-3">
            @foreach ([['clock', 'ready'], ['truck', 'delivery'], ['chat', 'contact']] as [$icon, $key])
                <div class="flex gap-4">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                        <x-icon :name="$icon" />
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-brand-800">{{ __("store.home.promise_{$key}_title") }}</h2>
                        <p class="mt-1 text-sm leading-7 text-muted">{{ __("store.home.promise_{$key}_body") }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- الأقسام --}}
    @if ($categories->isNotEmpty())
        <section class="container-page pt-16" aria-labelledby="cats-title">
            <h2 id="cats-title" class="text-2xl font-bold text-brand-800 sm:text-3xl">{{ __('catalog.home.categories') }}</h2>
            <div class="-mx-4 mt-6 flex snap-x gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0 lg:grid-cols-4">
                @foreach ($categories as $category)
                    @php $img = $category->products->first()?->coverImage; @endphp
                    <a href="{{ lroute('shop', ['category' => $category->slug]) }}" class="group w-40 shrink-0 snap-start sm:w-auto">
                        <div class="arch aspect-[4/5] bg-sand-200">
                            @if ($img)
                                <img src="{{ $img->url('medium') }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-[1.03]">
                            @endif
                        </div>
                        <p class="mt-3 text-center font-semibold text-brand-800">{{ $category->tr('name') }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- أحدث الموديلات --}}
    @if ($latest->isNotEmpty())
        <section class="container-page pt-16" aria-labelledby="latest-title">
            <div class="flex items-end justify-between gap-4">
                <h2 id="latest-title" class="text-2xl font-bold text-brand-800 sm:text-3xl">{{ __('catalog.home.latest') }}</h2>
                <a href="{{ lroute('shop') }}" class="btn btn-ghost btn-sm">{{ __('catalog.home.view_all') }}</a>
            </div>
            <div class="mt-6 grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 lg:grid-cols-4">
                @foreach ($latest as $product)
                    <x-store.product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- اخترنا لكِ --}}
    @if ($featured->isNotEmpty())
        <section class="container-page pt-16" aria-labelledby="featured-title">
            <h2 id="featured-title" class="text-2xl font-bold text-brand-800 sm:text-3xl">{{ __('catalog.home.featured') }}</h2>
            <div class="mt-6 grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 lg:grid-cols-4">
                @foreach ($featured as $product)
                    <x-store.product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- صمّمي شنطتك --}}
    <section class="container-page py-16 lg:py-24" aria-labelledby="design-title">
        <div class="grid items-center gap-10 overflow-hidden rounded-[2rem] bg-brand-800 p-6 text-white sm:p-10 lg:grid-cols-5 lg:p-14">
            <div class="lg:col-span-3">
                <p class="text-xs font-semibold text-brand-200">{{ __('store.home.design_eyebrow') }}</p>
                <h2 id="design-title" class="mt-3 text-2xl leading-[1.5] font-bold sm:text-3xl">{{ __('store.home.design_title') }}</h2>
                <p class="mt-4 max-w-xl leading-8 text-brand-100">{{ __('store.home.design_body') }}</p>
                <ol class="mt-6 grid gap-3 sm:grid-cols-3">
                    @foreach (__('store.home.design_steps') as $i => $step)
                        <li class="flex items-center gap-3 rounded-2xl bg-white/5 px-4 py-3 text-sm">
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-brand-800">{{ $i + 1 }}</span>
                            {{ $step }}
                        </li>
                    @endforeach
                </ol>
                <a href="{{ $designUrl }}" class="btn btn-light mt-8">{{ __('store.home.design_cta') }}</a>
            </div>
            <div class="lg:col-span-2">
                {{-- عينات الألوان — توضيحية --}}
                <div class="arch mx-auto aspect-[4/5] max-w-xs bg-brand-700 p-8">
                    <div class="grid h-full grid-cols-3 content-end gap-3">
                        @foreach (['#0E4A3A', '#FAF8F3', '#B89A6A', '#DCE7E1', '#1D2622', '#9B4D3E'] as $swatch)
                            <span class="aspect-square rounded-full ring-2 ring-white/30" style="background: {{ $swatch }}"></span>
                        @endforeach
                    </div>
                </div>
                <p class="mt-3 text-center text-xs text-brand-200">{{ __('store.home.preview_note') }}</p>
            </div>
        </div>
    </section>

    {{-- تعريف مختصر بالبراند --}}
    <section class="container-page pb-16" aria-labelledby="about-title">
        <div class="mx-auto max-w-3xl text-center">
            <x-brand.mark class="mx-auto size-12" />
            <p id="about-title" class="eyebrow mt-4">{{ __('store.home.brand_eyebrow') }}</p>
            <p class="mt-4 font-display text-xl leading-[1.9] text-brand-800 sm:text-2xl">{{ setting('general.short_about') }}</p>
            <a href="{{ lroute('about') }}" class="btn btn-ghost mt-6">{{ __('store.home.read_more') }}</a>
        </div>
    </section>

    {{-- التواصل --}}
    <section class="container-page" aria-labelledby="contact-title">
        <div class="card flex flex-col items-start justify-between gap-6 p-6 sm:flex-row sm:items-center sm:p-8">
            <div>
                <h2 id="contact-title" class="text-xl font-bold text-brand-800">{{ __('store.home.contact_title') }}</h2>
                <p class="mt-2 text-sm leading-7 text-muted">{{ __('store.home.contact_body') }}</p>
                @if (setting('contact.working_hours'))
                    <p class="mt-2 inline-flex items-center gap-2 text-xs text-muted"><x-icon name="clock" class="size-4" /> {{ setting('contact.working_hours') }}</p>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($whatsapp)
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-primary"><x-icon name="whatsapp" class="size-4" /> {{ __('store.contact.whatsapp_cta') }}</a>
                @endif
                <a href="{{ lroute('contact') }}" class="btn btn-outline">{{ __('store.nav.contact') }}</a>
            </div>
        </div>
    </section>
</x-layouts.store>
