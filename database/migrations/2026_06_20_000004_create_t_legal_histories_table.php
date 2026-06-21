<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_legal_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_item_id')->constrained('t_purchase_orders_items');
            $table->foreignId('product_id')->nullable()->constrained('m_products');
            $table->string('no_bpom')->nullable();
            $table->string('no_halal')->nullable();
            $table->string('no_kemenkes')->nullable();
            $table->string('status_notif')->nullable();
            $table->unsignedBigInteger('manufacture_id')->nullable();
            $table->string('manufacture_name')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamps();

            $table->foreign('manufacture_id')->references('id')->on('m_company');
            $table->foreign('changed_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_legal_histories');
    }
};
