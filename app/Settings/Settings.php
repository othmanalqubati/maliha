<?php

namespace App\Settings;

use App\Models\Setting;
use App\Support\Locales;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * الوصول إلى إعدادات المتجر مع تخزين مؤقت.
 * القيمة = ما حفظته الإدارة، وإلا القيمة الافتراضية من SettingsRegistry.
 * الإعدادات المترجمة تُرجع نص اللغة الحالية، وتعود للعربية إن لم تتوفر الترجمة.
 */
class Settings
{
    private const CACHE_KEY = 'maliha.settings';

    private ?array $overrides = null;

    public function get(string $key, mixed $fallback = null, ?string $locale = null): mixed
    {
        $value = $this->raw($key, $fallback);

        if (SettingsRegistry::isTranslatable($key)) {
            return Locales::pick($value, $locale);
        }

        return $value;
    }

    /** القيمة كما هي (للإعدادات المترجمة: مصفوفة بكل اللغات). */
    public function raw(string $key, mixed $fallback = null): mixed
    {
        $overrides = $this->overrides();

        if (array_key_exists($key, $overrides)) {
            return $overrides[$key];
        }

        $definition = SettingsRegistry::get($key);

        return $definition ? $definition['default'] : $fallback;
    }

    /** هل القيمة ما زالت افتراضية مؤقتة تحتاج مراجعة قبل الإطلاق؟ */
    public function isSample(string $key): bool
    {
        $definition = SettingsRegistry::get($key);

        return ($definition['sample'] ?? false) && ! array_key_exists($key, $this->overrides());
    }

    /** @return array<string, array> الإعدادات التي ما زالت بقيم افتراضية مؤقتة */
    public function pendingReview(): array
    {
        return array_filter(
            SettingsRegistry::definitions(),
            fn ($d, $key) => $this->isSample($key),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /** @param array<string, mixed> $values */
    public function setMany(array $values): void
    {
        foreach (array_keys($values) as $key) {
            if (! SettingsRegistry::has($key)) {
                throw new InvalidArgumentException("Unknown setting [{$key}]");
            }
        }

        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->overrides = null;
    }

    private function overrides(): array
    {
        if ($this->overrides !== null) {
            return $this->overrides;
        }

        try {
            return $this->overrides = Cache::rememberForever(self::CACHE_KEY, function () {
                return Setting::query()->pluck('value', 'key')->all();
            });
        } catch (\Throwable $e) {
            // قبل تشغيل الترحيلات (أول تثبيت) نعمل بالقيم الافتراضية فقط
            if (! Schema::hasTable('settings')) {
                return $this->overrides = [];
            }

            throw $e;
        }
    }
}
