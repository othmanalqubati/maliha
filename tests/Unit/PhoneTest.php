<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    public static function validNumbers(): array
    {
        return [
            'local mobile' => ['771234567', '+967771234567'],
            'local with zero' => ['0771234567', '+967771234567'],
            'spaces and dashes' => ['77 123-4567', '+967771234567'],
            'international plus' => ['+967 73 123 4567', '+967731234567'],
            'international 00' => ['00967711234567', '+967711234567'],
            'arabic digits' => ['٧٧١٢٣٤٥٦٧', '+967771234567'],
            'saudi number' => ['+966501234567', '+966501234567'],
        ];
    }

    #[DataProvider('validNumbers')]
    public function test_normalizes_valid_numbers(string $input, string $expected): void
    {
        $this->assertSame($expected, Phone::normalize($input));
    }

    public static function invalidNumbers(): array
    {
        return [['123'], ['abc'], [''], ['+9671'], ['0000000000000000']];
    }

    #[DataProvider('invalidNumbers')]
    public function test_rejects_invalid_numbers(string $input): void
    {
        $this->assertNull(Phone::normalize($input));
    }

    public function test_whatsapp_digits_and_last_four(): void
    {
        $this->assertSame('967771234567', Phone::digitsForWhatsapp('0771234567'));
        $this->assertSame('4567', Phone::lastFour('771234567'));
    }
}
