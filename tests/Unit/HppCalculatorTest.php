<?php

namespace Tests\Unit;

use App\Services\HppCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class HppCalculatorTest extends TestCase
{
    public function test_material_total_multiplies_entered_percentage_by_price_per_gram(): void
    {
        $result = HppCalculator::calculate([
            ['percentage' => 5, 'price_per_kg' => 10000],
        ], false, 0, 'x 1');

        $this->assertEqualsWithDelta(10, 10000 / 1000, 0.0001);
        $this->assertEqualsWithDelta(50, $result['total_materials_cost'], 0.0001);
    }

    public function test_it_calculates_material_cost_vat_and_percentage_factor(): void
    {
        $result = HppCalculator::calculate([
            ['percentage' => 25, 'price_per_kg' => 40000],
            ['percentage' => 75, 'price_per_kg' => 80000],
        ], true, 11, '110%');

        $this->assertEqualsWithDelta(7000, $result['total_materials_cost'], 0.0001);
        $this->assertEqualsWithDelta(770, $result['total_vat_amount'], 0.0001);
        $this->assertEqualsWithDelta(777, $result['addition_amount'], 0.0001);
        $this->assertEqualsWithDelta(8547, $result['final_price_per_gram'], 0.0001);
    }

    public function test_numeric_and_percentage_inputs_apply_the_same_multiplier(): void
    {
        $items = [['percentage' => 100, 'price_per_kg' => 50000]];
        $numeric = HppCalculator::calculate($items, true, 11, '2');
        $percentage = HppCalculator::calculate($items, true, 11, '200%');

        $this->assertEqualsWithDelta(5000, $numeric['total_materials_cost'], 0.0001);
        $this->assertEqualsWithDelta(550, $numeric['total_vat_amount'], 0.0001);
        $this->assertEqualsWithDelta(5550, $numeric['addition_amount'], 0.0001);
        $this->assertEqualsWithDelta(11100, $numeric['final_price_per_gram'], 0.0001);
        $this->assertSame($numeric, $percentage);
    }

    public function test_it_supports_a_factor_of_one(): void
    {
        $result = HppCalculator::calculate([
            ['percentage' => 100, 'price_per_kg' => 100000],
        ], false, 0, '100%');

        $this->assertEqualsWithDelta(10000, $result['total_materials_cost'], 0.0001);
        $this->assertEqualsWithDelta(0, $result['addition_amount'], 0.0001);
        $this->assertEqualsWithDelta(10000, $result['final_price_per_gram'], 0.0001);
    }

    public function test_it_rounds_fractional_price_per_gram_up_to_the_next_integer(): void
    {
        $result = HppCalculator::calculate([
            ['percentage' => 100, 'price_per_kg' => 12010],
        ], false, 0, 'x 1');

        $this->assertEqualsWithDelta(1300, $result['total_materials_cost'], 0.0001);
        $this->assertEqualsWithDelta(1300, $result['final_price_per_gram'], 0.0001);
    }

    public function test_it_rounds_each_material_total_up_to_the_next_integer(): void
    {
        $result = HppCalculator::calculate([
            ['percentage' => 0.1, 'price_per_kg' => 10000],
            ['percentage' => 0.1, 'price_per_kg' => 10000],
        ], false, 0, 'x 1');

        $this->assertEqualsWithDelta(2, $result['total_materials_cost'], 0.0001);
        $this->assertEqualsWithDelta(2, $result['final_price_per_gram'], 0.0001);
    }

    public function test_it_rounds_total_vat_up_to_the_next_integer(): void
    {
        $result = HppCalculator::calculate([
            ['percentage' => 11, 'price_per_kg' => 1000],
        ], true, 11, 'x 1');

        $this->assertEqualsWithDelta(11, $result['total_materials_cost'], 0.0001);
        $this->assertEqualsWithDelta(2, $result['total_vat_amount'], 0.0001);
        $this->assertEqualsWithDelta(13, $result['final_price_per_gram'], 0.0001);
    }

    public function test_it_rounds_addition_amount_up_to_the_next_integer(): void
    {
        $result = HppCalculator::calculate([
            ['percentage' => 11, 'price_per_kg' => 1000],
        ], false, 0, '110%');

        $this->assertEqualsWithDelta(11, $result['total_materials_cost'], 0.0001);
        $this->assertEqualsWithDelta(2, $result['addition_amount'], 0.0001);
        $this->assertEqualsWithDelta(13, $result['final_price_per_gram'], 0.0001);
    }

    public function test_it_rejects_invalid_addition_formats(): void
    {
        $this->expectException(InvalidArgumentException::class);
        HppCalculator::parseAddition('+5000');
    }
}
