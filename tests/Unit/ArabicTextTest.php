<?php

namespace Tests\Unit;

use App\Support\ArabicText;
use PHPUnit\Framework\TestCase;

class ArabicTextTest extends TestCase
{
    public function test_normalizes_hamza_taa_marbuta_alef_maqsura_and_diacritics(): void
    {
        $this->assertSame('شنطه اسود', ArabicText::normalize('شَنْطَة أسود'));
        $this->assertSame('مستشفي', ArabicText::normalize('مستشفى'));
        $this->assertSame('ابراهيم', ArabicText::normalize('إبراهيم'));
        $this->assertSame('tote 12', ArabicText::normalize('  Tote   ١٢ '));
    }
}
