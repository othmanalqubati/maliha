<?php

namespace App\Support;

/**
 * توحيد النص العربي للبحث: حذف التشكيل والتطويل، وتوحيد الهمزات والتاء المربوطة والألف المقصورة.
 * يُطبَّق على النص المخزن وعلى عبارة البحث معًا ليتطابقا.
 */
class ArabicText
{
    public static function normalize(?string $text): string
    {
        $text = mb_strtolower(trim((string) $text));
        $text = Phone::toLatinDigits($text);

        // التشكيل والتطويل
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text) ?? '';

        $text = strtr($text, [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
            'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي',
        ]);

        return preg_replace('/\s+/u', ' ', $text) ?? '';
    }
}
