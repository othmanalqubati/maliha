<?php

use App\Settings\Settings;
use App\Support\Locales;
use App\Support\Phone;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

if (! function_exists('setting')) {
    function setting(string $key, mixed $fallback = null): mixed
    {
        return app(Settings::class)->get($key, $fallback);
    }
}

if (! function_exists('store_timezone')) {
    function store_timezone(): string
    {
        return (string) setting('store.timezone', config('maliha.timezone'));
    }
}

if (! function_exists('store_now')) {
    /** الوقت الحالي بتوقيت المتجر (القيم تُحفظ في قاعدة البيانات بتوقيت UTC). */
    function store_now(): Carbon
    {
        return Carbon::now(store_timezone());
    }
}

if (! function_exists('local_datetime')) {
    function local_datetime(?CarbonInterface $date, string $format = 'Y/m/d h:i a'): string
    {
        if (! $date) {
            return '—';
        }

        return $date->copy()->setTimezone(store_timezone())->locale(app()->getLocale())->translatedFormat($format);
    }
}

if (! function_exists('local_date')) {
    function local_date(?CarbonInterface $date, string $format = 'l j F Y'): string
    {
        return local_datetime($date, $format);
    }
}

if (! function_exists('money')) {
    /** تنسيق مبلغ بعملة المتجر. لا تُستخدم للحساب — الحساب يتم في خدمات التسعير فقط. */
    function money(int|float|string|null $amount, ?string $symbol = null): string
    {
        $amount = (float) ($amount ?? 0);
        $decimals = fmod($amount, 1.0) == 0.0 ? 0 : 2;

        return number_format($amount, $decimals, '.', ',').' '.($symbol ?? setting('store.currency_symbol'));
    }
}

if (! function_exists('whatsapp_link')) {
    /** رابط فتح محادثة واتساب برسالة جاهزة (إرسال يدوي — لا يعني أن الرسالة أُرسلت). */
    function whatsapp_link(?string $phone, string $message = ''): ?string
    {
        $digits = Phone::digitsForWhatsapp($phone);

        if (! $digits) {
            return null;
        }

        return 'https://wa.me/'.$digits.($message !== '' ? '?text='.rawurlencode($message) : '');
    }
}

if (! function_exists('lroute')) {
    /** رابط مسار المتجر بلغة الصفحة الحالية (أو لغة محددة). */
    function lroute(string $name, mixed $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        return route(Locales::routeName($name, $locale), $parameters, $absolute);
    }
}

if (! function_exists('switch_locale_url')) {
    /** رابط الصفحة الحالية نفسها بلغة أخرى (لمبدّل اللغة ووسوم hreflang). */
    function switch_locale_url(string $locale): string
    {
        $route = request()->route();
        $base = Locales::baseRouteName($route?->getName());

        if (! $base || ! Route::has(Locales::routeName($base, $locale))) {
            return lroute('home', [], $locale);
        }

        $url = route(Locales::routeName($base, $locale), $route->parameters());
        $query = request()->getQueryString();

        return $query ? $url.'?'.$query : $url;
    }
}

if (! function_exists('trans_field')) {
    /** يختار نص اللغة الحالية من حقل مترجم (مصفوفة أو JSON). */
    function trans_field(mixed $value, ?string $locale = null): mixed
    {
        return Locales::pick($value, $locale);
    }
}
