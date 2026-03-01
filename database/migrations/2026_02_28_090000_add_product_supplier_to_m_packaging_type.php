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
        Schema::table('m_packaging_type', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->after('material_id');
            
            $table->unsignedBigInteger('supplier_id')->nullable()->after('product_id');
            
            $table->index('product_id');
            $table->index('supplier_id');
            
            $table->foreign('product_id')
                  ->references('id')
                  ->on('m_products')
                  ->onDelete('set null');
                  
            $table->foreign('supplier_id')
                  ->references('id')
                  ->on('m_supplier')
                  ->onDelete('set null');
        });
        DB::statement("ALTER TABLE m_packaging_type MODIFY COLUMN type ENUM('Primary', 'Secondary', 'Tertiary', 'Packaging Features') NOT NULL DEFAULT 'Primary'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_packaging_type', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropForeign(['supplier_id']);
            
            $table->dropIndex(['product_id']);
            $table->dropIndex(['supplier_id']);
            
            $table->dropColumn(['product_id', 'supplier_id']);
        });
        
        // Revert enum type back to original
        DB::statement("ALTER TABLE m_packaging_type MODIFY COLUMN type ENUM('Primary', 'Secondary', 'Packaging Features') NOT NULL DEFAULT 'Primary'");
    }
};
