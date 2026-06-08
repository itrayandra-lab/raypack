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
        Schema::create('t_formula_verification_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_order_item_id');
            $table->unsignedBigInteger('old_formula_id')->nullable();
            $table->unsignedBigInteger('new_formula_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('old_product_formulation_id')->nullable();
            $table->unsignedBigInteger('new_product_formulation_id')->nullable();
            $table->string('action'); // attach, change, remove
            $table->string('status_verif')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('changed_by');
            $table->timestamps();

            $table->foreign('purchase_order_item_id', 'fvl_po_item_fk')
                  ->references('id')->on('t_purchase_orders_items')->onDelete('cascade');
            $table->foreign('old_formula_id', 'fvl_old_formula_fk')
                  ->references('id')->on('t_formula')->onDelete('set null');
            $table->foreign('new_formula_id', 'fvl_new_formula_fk')
                  ->references('id')->on('t_formula')->onDelete('set null');
            $table->foreign('product_id', 'fvl_product_fk')
                  ->references('id')->on('m_products')->onDelete('set null');
            $table->foreign('changed_by', 'fvl_changed_by_fk')
                  ->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_formula_verification_log');
    }
};
