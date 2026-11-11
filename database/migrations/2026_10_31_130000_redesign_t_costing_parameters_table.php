<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $legacy = DB::table('t_costing_parameters')->orderBy('id')->first();
        $vatPercentage = (float) ($legacy->vat_percentage ?? 11);
        $priceDivisor = (float) ($legacy->price_divisor ?? 1000);
        $defaultAddition = $legacy->default_addition_input ?? 'x 1';
        $now = now();

        Schema::table('t_costing_parameters', function (Blueprint $table) {
            if (! Schema::hasColumn('t_costing_parameters', 'code')) {
                $table->string('code', 40)->nullable()->unique();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'name')) {
                $table->string('name', 100)->nullable();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'parameter_type')) {
                $table->string('parameter_type', 30)->nullable()->index();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'application_stage')) {
                $table->string('application_stage', 30)->nullable();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'calculation_type')) {
                $table->string('calculation_type', 30)->nullable();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'value')) {
                $table->decimal('value', 18, 4)->nullable();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'value_text')) {
                $table->string('value_text', 100)->nullable();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'currency_code')) {
                $table->string('currency_code', 10)->nullable();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'target_currency_code')) {
                $table->string('target_currency_code', 10)->nullable();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'calculation_basis')) {
                $table->string('calculation_basis', 30)->nullable();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'basis_quantity')) {
                $table->decimal('basis_quantity', 18, 4)->nullable();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'effective_from')) {
                $table->date('effective_from')->nullable();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'effective_to')) {
                $table->date('effective_to')->nullable();
            }
            if (! Schema::hasColumn('t_costing_parameters', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });

        $firstId = $legacy?->id;
        if ($firstId) {
            DB::table('t_costing_parameters')->where('id', $firstId)->update([
                'code' => 'VAT_HPP',
                'name' => 'PPN HPP',
                'parameter_type' => 'tax',
                'application_stage' => 'hpp',
                'calculation_type' => 'percentage',
                'value' => $vatPercentage,
                'is_active' => true,
                'updated_at' => $now,
            ]);

            DB::table('t_costing_parameters')->where('id', '!=', $firstId)->delete();
        } else {
            DB::table('t_costing_parameters')->insert([
                'code' => 'VAT_HPP',
                'name' => 'PPN HPP',
                'parameter_type' => 'tax',
                'application_stage' => 'hpp',
                'calculation_type' => 'percentage',
                'value' => $vatPercentage,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('t_costing_parameters')->updateOrInsert(
            ['code' => 'VAT_QUOTATION'],
            [
                'name' => 'PPN Penawaran',
                'parameter_type' => 'tax',
                'application_stage' => 'quotation',
                'calculation_type' => 'percentage',
                'value' => $vatPercentage,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        DB::table('t_costing_parameters')->updateOrInsert(
            ['code' => 'PRICE_DIVISOR'],
            [
                'name' => 'Pembagi Harga Satuan',
                'parameter_type' => 'general',
                'application_stage' => 'hpp',
                'calculation_type' => 'divisor',
                'value' => $priceDivisor,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        DB::table('t_costing_parameters')->updateOrInsert(
            ['code' => 'DEFAULT_ADDITION'],
            [
                'name' => 'Pertambahan Default HPP',
                'parameter_type' => 'general',
                'application_stage' => 'hpp',
                'calculation_type' => 'expression',
                'value_text' => $defaultAddition,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        Schema::table('t_costing_parameters', function (Blueprint $table) {
            $table->dropColumn(['vat_percentage', 'price_divisor', 'default_addition_input']);
        });
    }

    public function down(): void
    {
        Schema::table('t_costing_parameters', function (Blueprint $table) {
            $table->decimal('vat_percentage', 5, 2)->default(11.00);
            $table->decimal('price_divisor', 12, 4)->default(1000.0000);
            $table->string('default_addition_input', 50)->default('x 1');
        });

        $hppParameters = DB::table('t_costing_parameters')
            ->where('code', 'VAT_HPP')
            ->orWhere('code', 'PRICE_DIVISOR')
            ->orWhere('code', 'DEFAULT_ADDITION')
            ->get()
            ->keyBy('code');

        DB::table('t_costing_parameters')->where('code', 'VAT_HPP')->update([
            'vat_percentage' => $hppParameters->get('VAT_HPP')->value ?? 11,
            'price_divisor' => $hppParameters->get('PRICE_DIVISOR')->value ?? 1000,
            'default_addition_input' => $hppParameters->get('DEFAULT_ADDITION')->value_text ?? 'x 1',
        ]);

        DB::table('t_costing_parameters')->where('code', '!=', 'VAT_HPP')->delete();

        Schema::table('t_costing_parameters', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropIndex(['parameter_type']);
            $table->dropColumn([
                'code',
                'name',
                'parameter_type',
                'application_stage',
                'calculation_type',
                'value',
                'value_text',
                'currency_code',
                'target_currency_code',
                'calculation_basis',
                'basis_quantity',
                'effective_from',
                'effective_to',
                'is_active',
            ]);
        });
    }
};
