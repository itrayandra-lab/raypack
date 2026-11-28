<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('t_stock_qc_photo')) {
            return;
        }

        Schema::create('t_stock_qc_photo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_id')->index();
            $table->string('file_path');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('stock_id')->references('id')->on('t_stock')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_stock_qc_photo');
    }
};
