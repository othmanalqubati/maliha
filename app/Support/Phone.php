<?php

namespace App\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * التعامل مع أرقام الهواتف المحلية والدولية.
 *
 * - الرقم المحلي اليمني يُقبل بأشكاله الشائعة: 77xxxxxxx أو 077xxxxxxx أو 00967… أو +967…
 * - الأرقام الدولية تُقبل إذا بدأت بـ + أو 00 وكانت صالحة لبلدها.
 * - يُحفظ الرقم دائمًا بصيغة E.164 الموحدة (+9677…) للبحث ومنع التكرار.
 */
class Phone
{
    public const DEFAULT_REGION = 'YE';

    public static function normalize(?string $input, string $region = self::DEFAULT_REGION): ?string
    {
        if ($input === null) {
            return null;
        }

        $input = self::toLatinDigits(trim($input));
        $input = preg_replace('/[^\d+]/', '', $input) ?? '';

        if ($input === '') {
            return null;
        }

        if (str_starts_with($input, '00')) {
            $input = '+'.substr($input, 2);
        }

        $util = PhoneNumberUtil::getInstance();

        try {
            $number = $util->parse($input, $region);
        } catch (NumberParseException) {
            return null;
        }

        if (! $util->isValidNumber($number)) {
            return null;
        }

        return $util->format($number, PhoneNumberFormat::E164);
    }

    public static function isValid(?string $input): bool
    {
        return self::normalize($input) !== null;
    }

    /** عرض الرقم بصيغة مقروءة. */
    public static function display(?string $e164): string
    {
        if (! $e164) {
            return '';
        }

        $util = PhoneNumberUtil::getInstance();

        try {
            $number = $util->parse($e164, self::DEFAULT_REGION);

            return $util->format($number, PhoneNumberFormat::INTERNATIONAL);
        } catch (NumberParseException) {
            return $e164;
        }
    }

    public static function digitsForWhatsapp(?string $input): ?string
    {
        $normalized = self::normalize($input);

        return $normalized ? ltrim($normalized, '+') : null;
    }

    /** آخر أربعة أرقام — تُستخدم في التحقق من تتبع الطلب. */
    public static function lastFour(?string $input): ?string
    {
        $normalized = self::normalize($input);

        return $normalized ? substr($normalized, -4) : null;
    }

    public static function toLatinDigits(string $value): string
    {
        return strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }
}
