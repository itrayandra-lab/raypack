<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_guidance', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50);
            $table->date('effective_date')->nullable();
            $table->foreignId('brand_id')->constrained('m_brand');
            $table->foreignId('product_id')->constrained('m_products');
            $table->json('primary_packaging')->nullable();
            $table->json('secondary_packaging')->nullable();
            $table->json('marking_design')->nullable();
            $table->json('additional_notes')->nullable();
            $table->json('signatures')->nullable();
            $table->enum('status', ['draft', 'published', 'completed'])->default('draft');
            $table->string('token', 64)->unique()->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_guidance');
    }
};
