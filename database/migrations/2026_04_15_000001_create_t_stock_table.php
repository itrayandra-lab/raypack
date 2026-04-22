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
        Schema::create('t_stock', function (Blueprint $table) {
            $table->id();
            $table->string('batch_number', 50)->unique()->notNull();
            $table->string('item_type', 50)->nullable();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->enum('warehouses_category', [
                'Gudang Bahan Baku',
                'Gudang Bahan Pengemas',
                'Gudang Produk Jadi',
            ])->nullable();
            $table->string('item_category', 100)->nullable();
            $table->unsignedBigInteger('uom_id')->nullable();
            $table->date('date_in')->nullable();
            $table->date('expiry_date')->nullable();
            $table->decimal('qty_total', 15, 3)->default(0);
            $table->decimal('qty_available', 15, 3)->default(0);
            $table->decimal('qty_reserved', 15, 3)->default(0);
            $table->enum('status_qc', ['Check QC', 'Release', 'Tolak', 'Karantina'])->default('Check QC');
            $table->unsignedBigInteger('coa_id')->nullable();
            $table->string('po_reference', 100)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('last_updated')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('batch_number');
            $table->index('status_qc');
            $table->index('warehouses_category');
            $table->index('expiry_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_stock');
    }
};
