<?php

namespace App\Support;

/**
 * لغات المتجر. العربية هي الافتراضية (بدون بادئة في الرابط)، والإنجليزية تحت /en.
 * لإضافة لغة: أضفها في config/maliha.php → locales، وأضف ملفات lang/{locale}.
 */
class Locales
{
    public static function all(): array
    {
        return config('maliha.locales');
    }

    public static function codes(): array
    {
        return array_keys(self::all());
    }

    public static function default(): string
    {
        return config('maliha.default_locale', 'ar');
    }

    public static function isSupported(?string $locale): bool
    {
        return $locale !== null && array_key_exists($locale, self::all());
    }

    public static function dir(?string $locale = null): string
    {
        return self::all()[$locale ?? app()->getLocale()]['dir'] ?? 'rtl';
    }

    public static function isRtl(?string $locale = null): bool
    {
        return self::dir($locale) === 'rtl';
    }

    /** يختار نص اللغة من قيمة مترجمة، مع الرجوع للغة الافتراضية. */
    public static function pick(mixed $value, ?string $locale = null): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $locale ??= app()->getLocale();

        $text = $value[$locale] ?? null;

        if ($text === null || $text === '') {
            $text = $value[self::default()] ?? (array_values($value)[0] ?? null);
        }

        return $text;
    }

    /** بادئة الرابط للغة: '' للافتراضية و'en' للإنجليزية. */
    public static function prefix(string $locale): string
    {
        return $locale === self::default() ? '' : $locale;
    }

    /** اسم المسار المحلي: home → en.home */
    public static function routeName(string $name, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === self::default() ? $name : $locale.'.'.$name;
    }

    /** اسم المسار الأساسي بدون بادئة اللغة. */
    public static function baseRouteName(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        foreach (self::codes() as $code) {
            if ($code !== self::default() && str_starts_with($name, $code.'.')) {
                return substr($name, strlen($code) + 1);
            }
        }

        return $name;
    }
}
