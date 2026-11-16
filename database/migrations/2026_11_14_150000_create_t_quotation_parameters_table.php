<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_quotation_parameters', function (Blueprint $table) {
            $table->unsignedBigInteger('quotation_id');
            $table->unsignedBigInteger('costing_parameter_id');
            $table->primary(['quotation_id', 'costing_parameter_id']);
            $table->foreign('quotation_id')->references('id')->on('t_quotations')->cascadeOnDelete();
            $table->foreign('costing_parameter_id')->references('id')->on('t_costing_parameters')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_quotation_parameters');
    }
};
