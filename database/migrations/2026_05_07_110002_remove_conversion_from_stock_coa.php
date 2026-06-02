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
        Schema::table('t_stock_coa', function (Blueprint $table) {
            // Hapus kolom conversion tracking dari COA (salah tempat)
            $table->dropIndex(['original_uom_id']);
            $table->dropIndex(['converted_uom_id']);
            $table->dropColumn(['original_uom_id', 'converted_uom_id', 'original_qty', 'converted_qty']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_stock_coa', function (Blueprint $table) {
            // Restore jika rollback
            $table->unsignedBigInteger('original_uom_id')->nullable()->after('stock_id');
            $table->unsignedBigInteger('converted_uom_id')->nullable()->after('original_uom_id');
            $table->decimal('original_qty', 15, 3)->nullable()->after('converted_uom_id');
            $table->decimal('converted_qty', 15, 3)->nullable()->after('original_qty');
            $table->index('original_uom_id');
            $table->index('converted_uom_id');
        });
    }
};
