<?php

namespace Tests\Unit;

use App\Support\CustomerCodeRules;
use PHPUnit\Framework\TestCase;

class CustomerCodeRulesTest extends TestCase
{
    public function test_company_prefix_uses_initials_of_first_three_words(): void
    {
        $this->assertSame('LCA', CustomerCodeRules::candidates('PT Lunaray Cahya Abadi')[0]);
        $this->assertSame('ABC', CustomerCodeRules::candidates('PT Antargata Bawika Cahya')[0]);
    }

    public function test_company_prefix_with_fewer_than_three_words_skips_initials(): void
    {
        $candidates = CustomerCodeRules::candidates('CV Maju');

        $this->assertSame('MAJ', $candidates[0]);
    }

    public function test_honorific_is_removed_only_at_the_start(): void
    {
        $this->assertSame('SIT', CustomerCodeRules::candidates('IBU Siti Aminah')[0]);
        $this->assertSame('SIT', CustomerCodeRules::candidates('Siti IBU')[0]);
        $this->assertSame('BUD', CustomerCodeRules::candidates('Budi Santoso')[0]);
    }

    public function test_digits_are_kept_as_characters(): void
    {
        $this->assertSame('2BG', CustomerCodeRules::candidates('2b Glam')[0]);
    }

    public function test_short_name_falls_back_to_x_padding(): void
    {
        $this->assertSame(['ABX'], CustomerCodeRules::candidates('PT Ab'));
    }

    public function test_name_without_letters_or_digits_returns_no_candidates(): void
    {
        $this->assertSame([], CustomerCodeRules::candidates('  & - . '));
        $this->assertSame([], CustomerCodeRules::candidates('DR'));
    }
}
