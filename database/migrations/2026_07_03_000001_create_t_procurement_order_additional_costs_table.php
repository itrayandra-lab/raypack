<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('t_procurement_order_additional_costs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('procurement_order_id');
            $table->string('description', 255);
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamps();

            $table->foreign('procurement_order_id', 'fk_po_addcost_po_id')->references('id')->on('t_procurement_order')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_procurement_order_additional_costs');
    }
};
