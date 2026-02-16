<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_product_approval', function (Blueprint $table) {
            $table->id();
            $table->string('approval_no')->unique();
            $table->date('approval_date')->nullable();
            $table->unsignedBigInteger('formula_id')->unique();
            $table->unsignedBigInteger('manufacture_id')->nullable();
            $table->text('application')->nullable();
            $table->text('other_notes')->nullable();
            $table->enum('status', ['draft', 'waiting_signoff', 'approved', 'rejected', 'cancelled'])->default('draft');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('formula_id')->references('id')->on('t_formula')->cascadeOnDelete();
            $table->foreign('manufacture_id')->references('id')->on('m_company')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();

            $table->index(['approval_no', 'status']);
            $table->index(['formula_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_product_approval');
    }
};
