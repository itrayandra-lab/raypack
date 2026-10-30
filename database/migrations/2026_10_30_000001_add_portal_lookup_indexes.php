<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Columns used by the MCP product/CRM prefix and exact lookups.
     *
     * Only the columns searched with `value%` (never `%value%`) need an index.
     * `code_cat` and `code_cust` already have unique indexes.
     *
     * @var array<int, array{0: string, 1: array<int, string>}>
     */
    private array $indexes = [
        ['m_products', ['name']],
        ['m_product_category', ['category_name']],
        ['m_customer', ['nama_customer']],
        ['m_customer_contact', ['pic_name']],
        ['m_brand', ['brand_name']],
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
