<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration 
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop the old foreign key if it exists
        // We do this outside the Blueprint closure to handle it safely
        try {
            Schema::table('t_formula', function (Blueprint $table) {
                $table->dropForeign('t_formula_sales_id_foreign');
            });
        }
        catch (\Exception $e) {
        // Foreign key might already be dropped or named differently
        }

        // Clear invalid sales_id data that referenced m_employee
        DB::table('t_formula')->update(['sales_id' => null]);

        Schema::table('t_formula', function (Blueprint $table) {
            // Re-add foreign key referencing m_company
            $table->foreign('sales_id')->references('id')->on('m_company')->onDelete('set null');

            // Make operator_id nullable
            $table->unsignedBigInteger('operator_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->dropForeign(['sales_id']);
            $table->foreign('sales_id')->references('id')->on('m_employee')->onDelete('set null');
            $table->unsignedBigInteger('operator_id')->change();
        });
    }
};
