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
        Schema::table('t_stock_reserve', function (Blueprint $table) {
            $table->unsignedBigInteger('original_uom_id')->nullable()->after('qty_number')->comment('UOM sebelum konversi (kg, L, pcs)');
            $table->unsignedBigInteger('converted_uom_id')->nullable()->after('original_uom_id')->comment('UOM setelah konversi (gram, ml, pcs)');
            $table->decimal('original_qty', 15, 3)->nullable()->after('converted_uom_id')->comment('Jumlah sebelum konversi');
            $table->decimal('converted_qty', 15, 3)->nullable()->after('original_qty')->comment('Jumlah setelah konversi (sama dengan qty_number)');
            
            $table->index('original_uom_id');
            $table->index('converted_uom_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_stock_reserve', function (Blueprint $table) {
            $table->dropIndex(['original_uom_id']);
            $table->dropIndex(['converted_uom_id']);
            $table->dropColumn(['original_uom_id', 'converted_uom_id', 'original_qty', 'converted_qty']);
        });
    }
};
