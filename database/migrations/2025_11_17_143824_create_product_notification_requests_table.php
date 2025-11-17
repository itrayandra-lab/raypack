<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_notification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_sample_id')->nullable()->constrained('request_samples')->onUpdate('cascade')->onDelete('cascade');
            $table->foreignId('formulation_id')->constrained('formulations')->onUpdate('cascade')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onUpdate('cascade')->onDelete('cascade');
            $table->text('notes')->nullable();
            $table->string('status', 50)->default('draft');
            $table->timestamps();
            $table->unique(['formulation_id'], 'pnr_formulation_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_notification_requests');
    }
};