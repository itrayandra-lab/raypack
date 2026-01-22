<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_formula_detail', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('formula_id');
            $table->string('phase', 10);
            $table->unsignedBigInteger('ingredient_master_id');
            $table->unsignedBigInteger('ingredient_inci_map_id')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('function_id')->nullable();
            $table->decimal('percentage', 8, 3);
            $table->decimal('quantity_weighted', 10, 3);
            $table->text('note_change')->nullable();
            $table->timestamp('logged_at');
            $table->timestamps();

            $table->foreign('formula_id')->references('id')->on('t_formula')->onDelete('cascade');
            $table->foreign('ingredient_master_id')->references('id')->on('m_ingredient_master')->onDelete('cascade');
            $table->foreign('ingredient_inci_map_id')->references('id')->on('m_ingredient_inci_map')->onDelete('set null');
            $table->foreign('supplier_id')->references('id')->on('m_supplier')->onDelete('set null');
            $table->foreign('function_id')->references('id')->on('m_ingredient_function')->onDelete('set null');

            $table->index(['formula_id', 'phase']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_formula_detail');
    }
};