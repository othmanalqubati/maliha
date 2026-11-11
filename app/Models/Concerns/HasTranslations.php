<?php

namespace App\Models\Concerns;

use App\Support\Locales;

/**
 * حقول مترجمة مخزنة كـ JSON: {"ar": "...", "en": "..."}.
 * في النموذج: protected array $translatable = ['name', ...];
 * القراءة بلغة الصفحة: $model->tr('name')  (تعود للعربية عند غياب الترجمة)
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        foreach ($this->translatable as $attribute) {
            $this->mergeCasts([$attribute => 'array']);
        }
    }

    public function tr(string $attribute, ?string $locale = null): string
    {
        return (string) (Locales::pick($this->getAttribute($attribute), $locale) ?? '');
    }

    /** يملأ حقلًا مترجمًا مع تنظيف القيم الفارغة. */
    public static function cleanTranslations(?array $value): array
    {
        $clean = [];
        foreach (Locales::codes() as $locale) {
            $clean[$locale] = trim((string) ($value[$locale] ?? ''));
        }

        return $clean;
    }
}
