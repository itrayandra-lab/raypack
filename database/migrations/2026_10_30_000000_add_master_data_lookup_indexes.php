<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Name columns used by the MCP master data prefix/exact lookups.
     *
     * Code columns already have unique indexes, so only the name columns that
     * are searched with `value%` (never `%value%`) need an index.
     *
     * @var array<string, array<int, string>>
     */
    private array $indexes = [
        'm_company' => ['nama'],
        'm_division' => ['division_name'],
        'm_employee' => ['name'],
        'users' => ['name'],
        'm_supplier' => ['supplier_name'],
        'm_ingredient_master' => ['name'],
        'm_ingredient_function' => ['function_name'],
        'm_ingredients_technical' => ['ingredient_name'],
        'm_ingredient_inci_map' => ['inci_name'],
    ];

    public function up(): void
    {
        foreach ($this->pending() as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                $blueprint->index($columns);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->pending() as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                $blueprint->dropIndex($columns);
            });
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function pending(): array
    {
        return array_filter(
            $this->indexes,
            fn (array $columns, string $table) => Schema::hasTable($table)
                && ! Schema::hasIndex($table, $columns),
            ARRAY_FILTER_USE_BOTH
        );
    }
};
