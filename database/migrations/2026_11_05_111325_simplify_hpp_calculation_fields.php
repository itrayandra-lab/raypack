<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('t_hpp_calculations')
            ->select('id', 'total_materials_cost', 'total_vat_amount', 'final_price_per_gram')
            ->orderBy('id')
            ->chunk(100, function ($calculations) {
                foreach ($calculations as $calculation) {
                    $baseAmount = (float) $calculation->total_materials_cost
                        + (float) $calculation->total_vat_amount;
                    $factor = $baseAmount > 0
                        ? (float) $calculation->final_price_per_gram / $baseAmount
                        : 1;
                    $factorInput = rtrim(rtrim(number_format($factor, 12, '.', ''), '0'), '.');

                    DB::table('t_hpp_calculations')
                        ->where('id', $calculation->id)
                        ->update(['addition_input' => $factorInput !== '' ? $factorInput : '1']);
                }
            });

        DB::table('t_costing_parameters')
            ->where('code', 'PRICE_DIVISOR')
            ->delete();
        DB::table('t_costing_parameters')
            ->where('code', 'DEFAULT_ADDITION')
            ->update(['value_text' => '1']);

        Schema::table('t_hpp_calculations', function (Blueprint $table) {
            $table->dropColumn(['price_divisor', 'addition_type', 'addition_value']);
        });
    }

    public function down(): void
    {
        Schema::table('t_hpp_calculations', function (Blueprint $table) {
            $table->decimal('price_divisor', 12, 4)->default(1000.0000);
            $table->enum('addition_type', ['multiply', 'plus', 'percentage'])->default('multiply');
            $table->decimal('addition_value', 12, 4)->default(1);
        });

        DB::table('t_hpp_calculations')
            ->select('id', 'addition_input')
            ->orderBy('id')
            ->chunk(100, function ($calculations) {
                foreach ($calculations as $calculation) {
                    $input = trim((string) $calculation->addition_input);
                    $isPercentage = str_ends_with($input, '%');
                    $value = (float) str_replace(',', '.', rtrim($input, '%'));
                    $factor = $isPercentage ? $value / 100 : $value;
                    DB::table('t_hpp_calculations')
                        ->where('id', $calculation->id)
                        ->update([
                            'addition_type' => 'multiply',
                            'addition_value' => $factor,
                            'addition_input' => 'x '.$factor,
                        ]);
                }
            });

        DB::table('t_costing_parameters')->updateOrInsert(
            ['code' => 'PRICE_DIVISOR'],
            [
                'name' => 'Pembagi Harga Satuan',
                'parameter_type' => 'general',
                'application_stage' => 'hpp',
                'calculation_type' => 'divisor',
                'value' => 1000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        DB::table('t_costing_parameters')
            ->where('code', 'DEFAULT_ADDITION')
            ->update(['value_text' => 'x 1']);
    }
};
