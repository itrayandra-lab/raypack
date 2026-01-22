<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_formula', function (Blueprint $table) {
            $table->id();
            $table->string('formula_no')->unique();
            $table->integer('trial_no')->default(1);
            $table->integer('sequence_no');
            $table->date('trial_date');
            $table->unsignedBigInteger('sample_request_id');
            $table->unsignedBigInteger('customer_id');
            $table->string('product_name');
            $table->unsignedBigInteger('sales_id')->nullable();
            $table->unsignedBigInteger('formulator_id');
            $table->unsignedBigInteger('operator_id');
            $table->decimal('netto', 10, 3);
            $table->string('unit', 10);
            $table->decimal('total_percentage', 6, 3)->default(0);
            $table->enum('status', ['draft', 'in_progress', 'completed', 'approved', 'rejected'])->default('draft');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('sample_request_id')->references('id')->on('t_sample_request')->onDelete('cascade');
            $table->foreign('customer_id')->references('id')->on('m_customer')->onDelete('cascade');
            $table->foreign('sales_id')->references('id')->on('m_employee')->onDelete('set null');
            $table->foreign('formulator_id')->references('id')->on('m_employee')->onDelete('cascade');
            $table->foreign('operator_id')->references('id')->on('m_employee')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['sample_request_id', 'trial_no']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_formula');
    }
};