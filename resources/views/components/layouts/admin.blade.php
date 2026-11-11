<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — ' : '' }}لوحة تحكم {{ setting('general.store_name') }}</title>
    <link rel="icon" href="{{ asset('images/brand/mark.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-sand-100">
@php
    use App\Authorization\Permissions as P;

    $nav = [
        ['label' => 'الرئيسية', 'route' => 'admin.dashboard', 'icon' => 'home', 'can' => P::DASHBOARD_VIEW],
        ['section' => 'الكتالوج'],
        ['label' => 'المنتجات', 'route' => 'admin.products.index', 'icon' => 'bag', 'can' => P::PRODUCTS_VIEW, 'active' => 'admin.products'],
        ['label' => 'المخزون', 'route' => 'admin.inventory.index', 'icon' => 'grid', 'can' => P::PRODUCTS_VIEW],
        ['label' => 'الأقسام والألوان والمقاسات', 'route' => 'admin.catalog.lookups', 'params' => ['categories'], 'icon' => 'palette', 'can' => P::PRODUCTS_MANAGE, 'active' => 'admin.catalog'],
        ['section' => 'المحتوى'],
        ['label' => 'الصفحات والسياسات', 'route' => 'admin.pages.index', 'icon' => 'mail', 'can' => P::CONTENT_MANAGE],
        ['label' => 'الأسئلة الشائعة', 'route' => 'admin.faqs.index', 'icon' => 'chat', 'can' => P::CONTENT_MANAGE],
        ['section' => 'الإدارة'],
        ['label' => 'المستخدمون والأدوار', 'route' => 'admin.users.index', 'icon' => 'users', 'can' => P::USERS_MANAGE],
        ['label' => 'الإعدادات', 'route' => 'admin.settings', 'icon' => 'settings', 'can' => P::SETTINGS_MANAGE, 'active' => 'admin.settings'],
        ['label' => 'سجل العمليات', 'route' => 'admin.activity', 'icon' => 'activity', 'can' => P::ACTIVITY_VIEW],
    ];
@endphp

<div x-data="{ open: false }" class="min-h-dvh lg:flex">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:right-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">انتقل إلى المحتوى</a>

    {{-- الشريط الجانبي --}}
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-brand-900/40 lg:hidden" @click="open = false"></div>
    <aside
        class="fixed inset-y-0 right-0 z-40 flex w-72 translate-x-full flex-col bg-brand-800 text-brand-50 transition-transform lg:static lg:translate-x-0"
        :class="open && '!translate-x-0'"
        aria-label="قائمة لوحة التحكم">
        <div class="flex items-center justify-between px-5 py-5">
            <a href="{{ route('admin.dashboard') }}" wire:navigate><x-brand.logo tone="light" size="sm" /></a>
            <button type="button" class="rounded-lg p-1.5 hover:bg-brand-700 lg:hidden" @click="open = false" aria-label="إغلاق القائمة">
                <x-icon name="close" />
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-6">
            @php
                $visible = collect($nav)->filter(fn ($i) => isset($i['section']) || auth()->user()->can($i['can']))->values();
                $nav = $visible->filter(fn ($i, $k) => ! isset($i['section']) || (isset($visible[$k + 1]) && ! isset($visible[$k + 1]['section'])))->all();
            @endphp
            @foreach ($nav as $item)
                @if (isset($item['section']))
                    <p class="px-3 pt-5 pb-1 text-xs font-medium text-brand-200/80">{{ $item['section'] }}</p>
                @elseif (auth()->user()->can($item['can']))
                    @php $active = request()->routeIs(($item['active'] ?? $item['route']).'*'); @endphp
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}" wire:navigate
                       @class([
                           'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition',
                           'bg-white/10 font-semibold text-white' => $active,
                           'text-brand-100 hover:bg-white/5 hover:text-white' => ! $active,
                       ])
                       @if ($active) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                        {{ $item['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-white/10 px-5 py-4 text-sm">
            <p class="font-medium text-white">{{ auth()->user()->name }}</p>
            <p class="text-xs text-brand-200">{{ auth()->user()->roles->map(fn ($r) => \App\Authorization\Role::labelFor($r->name))->join('، ') }}</p>
            <div class="mt-3 flex items-center gap-2">
                <a href="{{ route('home') }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs text-brand-100 hover:bg-white/5">
                    <x-icon name="external" class="size-4" /> المتجر
                </a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs text-brand-100 hover:bg-white/5">
                        <x-icon name="logout" class="size-4" /> خروج
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- المحتوى --}}
    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-sand-200 bg-white/90 px-4 py-3 backdrop-blur lg:hidden">
            <button type="button" class="rounded-lg p-2 hover:bg-sand-100" @click="open = true" aria-label="فتح القائمة">
                <x-icon name="menu" />
            </button>
            <x-brand.logo size="sm" />
        </header>

        <main id="main" class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-8">
            @if (session('status'))
                <div class="mb-5 flex items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800" role="status">
                    <x-icon name="check" class="size-5" /> {{ session('status') }}
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>
@livewireScripts
</body>
</html>
