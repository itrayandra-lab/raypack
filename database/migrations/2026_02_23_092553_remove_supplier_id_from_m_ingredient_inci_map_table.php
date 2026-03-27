<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if supplier_id still exists before trying to drop it
        if (Schema::hasColumn('m_ingredient_inci_map', 'supplier_id')) {
            Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
                // Drop the foreign key first
                $table->dropForeign(['supplier_id']);
                $table->dropColumn('supplier_id');
            });
        }

        // Check if new index already exists before adding
        if (!Schema::hasIndex('m_ingredient_inci_map', 'ingredient_inci_unique')) {
            Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
                $table->unique(['ingredient_master_id', 'inci_name'], 'ingredient_inci_unique');
            });
        }
        
        // Remove old index if it still exists
        if (Schema::hasIndex('m_ingredient_inci_map', 'ingredient_supplier_inci_unique')) {
            Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
                $table->dropUnique('ingredient_supplier_inci_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
            $table->dropUnique('ingredient_inci_unique');
        });
        
        Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
            $table->foreignId('supplier_id')->after('ingredient_master_id')->constrained('m_supplier')->onDelete('cascade');
        });
        
        Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
            $table->unique(['ingredient_master_id', 'supplier_id', 'inci_name'], 'ingredient_supplier_inci_unique');
        });
    }
};
