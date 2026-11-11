@props(['title' => null, 'description' => null, 'image' => null, 'canonical' => null])
@php
    use App\Models\Page;
    use App\Support\Locales;

    $locale = app()->getLocale();
    $storeName = setting('general.store_name');
    $pageTitle = $title ? $title.' — '.$storeName : $storeName.' — '.setting('general.slogan');
    $metaDescription = $description ?: setting('seo.meta_description');
    $ogImage = $image ?: asset('images/brand/og-default.png');

    // عناصر القائمة تظهر فقط عندما يكون مسارها مفعّلًا (تُضاف تلقائيًا مع كل مرحلة)
    $nav = collect([
        ['route' => 'home', 'label' => __('store.nav.home'), 'icon' => 'home'],
        ['route' => 'shop', 'label' => __('store.nav.shop'), 'icon' => 'grid'],
        ['route' => 'design', 'label' => __('store.nav.design'), 'icon' => 'palette'],
        ['route' => 'offers', 'label' => __('store.nav.offers'), 'icon' => 'sparkle'],
        ['route' => 'about', 'label' => __('store.nav.about'), 'icon' => 'bag'],
        ['route' => 'contact', 'label' => __('store.nav.contact'), 'icon' => 'chat'],
    ])->filter(fn ($i) => Route::has(Locales::routeName($i['route'])));

    $help = collect([
        ['route' => 'delivery', 'label' => __('store.nav.delivery')],
        ['route' => 'faq', 'label' => __('store.nav.faq')],
        ['route' => 'track', 'label' => __('store.nav.track')],
        ['route' => 'contact', 'label' => __('store.nav.contact')],
    ])->filter(fn ($i) => Route::has(Locales::routeName($i['route'])));

    $policies = Page::published()->where('type', 'policy')->orderBy('sort_order')->get(['id', 'slug', 'title']);

    $socials = collect(['instagram', 'facebook', 'tiktok', 'snapchat'])
        ->mapWithKeys(fn ($s) => [$s => setting('social.'.$s)])
        ->filter();

    $otherLocale = collect(Locales::codes())->first(fn ($c) => $c !== $locale);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ Locales::dir() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0E4A3A">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    @foreach (Locales::codes() as $code)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ switch_locale_url($code) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ switch_locale_url(Locales::default()) }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $storeName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:locale" content="{{ Locales::all()[$locale]['og'] }}">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" href="{{ asset('images/brand/mark.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{ $head ?? '' }}
</head>
<body class="flex min-h-dvh flex-col">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:start-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">{{ __('store.skip_to_content') }}</a>

<div x-data="{ menu: false }" @keydown.escape.window="menu = false">
    {{-- الشريط العلوي --}}
    <header class="sticky top-0 z-30 border-b border-sand-200/70 bg-ivory/90 backdrop-blur supports-[backdrop-filter]:bg-ivory/75">
        <div class="container-page flex h-16 items-center justify-between gap-4 lg:h-20">
            <button type="button" class="-ms-2 rounded-full p-2 text-brand-800 hover:bg-sand-200 lg:hidden" @click="menu = true" :aria-expanded="menu" aria-controls="mobile-menu" aria-label="{{ __('store.open_menu') }}">
                <x-icon name="menu" class="size-6" />
            </button>

            <a href="{{ lroute('home') }}" class="shrink-0" aria-label="{{ $storeName }}">
                <span class="lg:hidden"><x-brand.logo size="sm" /></span>
                <span class="hidden lg:block"><x-brand.logo /></span>
            </a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="{{ __('store.menu') }}">
                @foreach ($nav as $item)
                    @php $active = request()->routeIs(Locales::routeName($item['route'])); @endphp
                    <a href="{{ lroute($item['route']) }}"
                       @class(['rounded-full px-4 py-2 text-sm transition', 'bg-brand-50 font-semibold text-brand-800' => $active, 'text-ink/80 hover:text-brand-700' => ! $active])
                       @if ($active) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-0.5">
                <a href="{{ lroute('wishlist') }}" class="relative rounded-full p-2 text-brand-800 hover:bg-sand-200" aria-label="{{ __('store.nav.wishlist') }}">
                    <x-icon name="heart" class="size-6" />
                    <span x-data x-show="$store.wishlist.count > 0" x-cloak x-text="$store.wishlist.count"
                          class="absolute -top-0.5 -end-0.5 flex size-5 items-center justify-center rounded-full bg-brand-700 text-[10px] font-bold text-white"></span>
                </a>
                <a href="{{ switch_locale_url($otherLocale) }}" hreflang="{{ $otherLocale }}" lang="{{ $otherLocale }}"
                   class="hidden rounded-full px-3 py-2 text-sm font-medium text-brand-700 hover:bg-sand-200 sm:block"
                   aria-label="{{ __('store.language') }}: {{ Locales::all()[$otherLocale]['name'] }}">
                    {{ Locales::all()[$otherLocale]['short'] }}
                </a>
            </div>
        </div>
    </header>

    {{-- قائمة الجوال --}}
    <div x-show="menu" x-cloak class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" id="mobile-menu" aria-label="{{ __('store.menu') }}">
        <div class="absolute inset-0 bg-brand-900/40" x-transition.opacity @click="menu = false"></div>
        <div class="absolute inset-y-0 start-0 flex w-[85%] max-w-sm flex-col bg-ivory shadow-xl" x-trap.noscroll="menu"
             x-transition:enter="transition duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
            <div class="flex items-center justify-between border-b border-sand-200 px-5 py-4">
                <x-brand.logo size="sm" />
                <button type="button" class="rounded-full p-2 hover:bg-sand-200" @click="menu = false" aria-label="{{ __('store.close_menu') }}">
                    <x-icon name="close" />
                </button>
            </div>
            <nav class="flex-1 overflow-y-auto px-3 py-4">
                @foreach ($nav as $item)
                    <a href="{{ lroute($item['route']) }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-base hover:bg-sand-200">
                        <x-icon :name="$item['icon']" class="size-5 text-brand-600" /> {{ $item['label'] }}
                    </a>
                @endforeach
                <a href="{{ lroute('wishlist') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-base hover:bg-sand-200">
                    <x-icon name="heart" class="size-5 text-brand-600" /> {{ __('store.nav.wishlist') }}
                </a>
                @if ($help->isNotEmpty())
                    <div class="my-3 border-t border-sand-200"></div>
                    @foreach ($help as $item)
                        <a href="{{ lroute($item['route']) }}" class="block rounded-xl px-3 py-2.5 text-sm text-muted hover:bg-sand-200">{{ $item['label'] }}</a>
                    @endforeach
                @endif
            </nav>
            <div class="border-t border-sand-200 px-5 py-4">
                <a href="{{ switch_locale_url($otherLocale) }}" hreflang="{{ $otherLocale }}" lang="{{ $otherLocale }}" class="btn btn-outline btn-sm w-full">
                    {{ Locales::all()[$otherLocale]['name'] }}
                </a>
            </div>
        </div>
    </div>
</div>

<main id="main" class="flex-1">
    {{ $slot }}
</main>

{{-- التذييل --}}
<footer class="mt-20 bg-brand-800 text-brand-50">
    <div class="container-page grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-5">
        <div class="sm:col-span-2">
            <x-brand.logo tone="light" />
            <p class="mt-4 max-w-sm text-sm leading-7 text-brand-100">{{ setting('general.slogan') }} — {{ __('store.footer.tagline') }}</p>
            @if ($socials->isNotEmpty())
                <div class="mt-5 flex gap-2">
                    @foreach ($socials as $network => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="rounded-full border border-white/20 p-2.5 hover:bg-white/10" aria-label="{{ __('store.social.'.$network) }}">
                            <x-icon :name="$network" class="size-5" />
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <h2 class="text-sm font-bold text-white">{{ __('store.footer.shop') }}</h2>
            <ul class="mt-4 space-y-2.5 text-sm text-brand-100">
                @foreach ($nav->reject(fn ($i) => $i['route'] === 'home') as $item)
                    <li><a href="{{ lroute($item['route']) }}" class="hover:text-white">{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </div>

        <div>
            <h2 class="text-sm font-bold text-white">{{ __('store.footer.help') }}</h2>
            <ul class="mt-4 space-y-2.5 text-sm text-brand-100">
                @foreach ($help as $item)
                    <li><a href="{{ lroute($item['route']) }}" class="hover:text-white">{{ $item['label'] }}</a></li>
                @endforeach
                @foreach ($policies as $policy)
                    <li><a href="{{ lroute('pages.show', $policy) }}" class="hover:text-white">{{ $policy->tr('title') }}</a></li>
                @endforeach
            </ul>
        </div>

        <div>
            <h2 class="text-sm font-bold text-white">{{ __('store.footer.contact') }}</h2>
            <ul class="mt-4 space-y-2.5 text-sm text-brand-100">
                @if ($wa = whatsapp_link(setting('contact.whatsapp')))
                    <li><a href="{{ $wa }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 hover:text-white"><x-icon name="whatsapp" class="size-4" /> <span dir="ltr">{{ \App\Support\Phone::display(setting('contact.whatsapp')) }}</span></a></li>
                @endif
                @if (setting('contact.email'))
                    <li><a href="mailto:{{ setting('contact.email') }}" class="inline-flex items-center gap-2 hover:text-white"><x-icon name="mail" class="size-4" /> {{ setting('contact.email') }}</a></li>
                @endif
                @if (setting('contact.working_hours'))
                    <li class="flex items-start gap-2"><x-icon name="clock" class="mt-0.5 size-4 shrink-0" /> {{ setting('contact.working_hours') }}</li>
                @endif
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <p class="container-page py-5 text-xs text-brand-200">© {{ now()->year }} {{ $storeName }}. {{ __('store.footer.rights') }}</p>
    </div>
</footer>

{{-- السكربتات الخاصة بالصفحة ومخزن المفضلة تُسجَّل قبل تشغيل Alpine (المدمج مع Livewire) --}}
<script>
    document.addEventListener('alpine:init', () => {
        const KEY = 'maliha.wishlist';
        let initial = [];
        try {
            const parsed = JSON.parse(localStorage.getItem(KEY) || '[]');
            initial = Array.isArray(parsed) ? parsed.filter(Number.isInteger).slice(0, 100) : [];
        } catch (e) {}

        Alpine.store('wishlist', {
            ids: initial,
            has(id) { return this.ids.includes(id); },
            toggle(id) {
                this.ids = this.has(id) ? this.ids.filter((x) => x !== id) : [id, ...this.ids].slice(0, 100);
                try { localStorage.setItem(KEY, JSON.stringify(this.ids)); } catch (e) {}
                window.dispatchEvent(new CustomEvent('wishlist-changed', { detail: this.ids }));
            },
            get count() { return this.ids.length; },
        });
    });
</script>
{{ $scripts ?? '' }}
@livewireScripts
</body>
</html>
