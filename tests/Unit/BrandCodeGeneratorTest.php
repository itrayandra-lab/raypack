<?php

namespace Tests\Unit;

use App\Support\BrandCodeGenerator;
use PHPUnit\Framework\TestCase;

class BrandCodeGeneratorTest extends TestCase
{
    public function test_glowskin_candidates_follow_priority_order(): void
    {
        $candidates = BrandCodeGenerator::candidates('GLOWSKIN');

        $this->assertSame(['GLO', 'GLW', 'GLS', 'GLK', 'GLN'], array_slice($candidates, 0, 5));
    }

    public function test_multi_word_name_uses_initials_as_second_candidate(): void
    {
        $candidates = BrandCodeGenerator::candidates('GLOW COSMETIK');

        $this->assertSame('GLO', $candidates[0]);
        $this->assertSame('GCL', $candidates[1]);
    }

    public function test_digits_and_symbols_are_separators_or_kept_as_described(): void
    {
        $this->assertSame('RID', BrandCodeGenerator::candidates('RIDHA 1')[0]);
        $this->assertSame('2BG', BrandCodeGenerator::candidates('2B GLAM')[0]);
        $this->assertSame('ARR', BrandCodeGenerator::candidates('ARRAS & CO')[0]);
    }

    public function test_very_short_name_falls_back_to_x_padding(): void
    {
        $this->assertSame(['ABX'], BrandCodeGenerator::candidates('AB'));
    }

    public function test_invalid_name_returns_no_candidates(): void
    {
        $this->assertSame([], BrandCodeGenerator::candidates('  --  && '));
    }

    public function test_every_candidate_is_three_characters_and_unique(): void
    {
        $candidates = BrandCodeGenerator::candidates('PT ARUNIKA SKINCARE INDONESIA');

        $this->assertNotEmpty($candidates);
        $this->assertSame($candidates, array_values(array_unique($candidates)));
        foreach ($candidates as $code) {
            $this->assertSame(3, strlen($code));
        }
    }
}
