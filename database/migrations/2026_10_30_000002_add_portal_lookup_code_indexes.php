<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Code columns used by the MCP product/brand prefix lookups.
     *
     * `m_products.sku_code` and `m_brand.brand_code` are nullable and not
     * unique, so they need a plain index for the `value%` branch of `q`.
     *
     * @var array<int, array{0: string, 1: array<int, string>}>
     */
    private array $indexes = [
        ['m_products', ['sku_code']],
        ['m_brand', ['brand_code']],
    ];

    public function up(): void
    {
        foreach ($this->pending() as [$table, $columns]) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                $blueprint->index($columns);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as [$table, $columns]) {
            if (Schema::hasTable($table) && Schema::hasIndex($table, $columns)) {
                Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                    $blueprint->dropIndex($columns);
                });
            }
        }
    }

    /**
     * @return array<int, array{0: string, 1: array<int, string>}>
     */
    private function pending(): array
    {
        return array_values(array_filter(
            $this->indexes,
            fn (array $index) => Schema::hasTable($index[0])
                && ! Schema::hasIndex($index[0], $index[1])
        ));
    }
};
