<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_sample_request', function (Blueprint $table) {
            $table->id();
            $table->string('no_request')->unique();
            $table->foreignId('customer_id')->constrained('m_customer')->onDelete('cascade');
            $table->foreignId('brand_id')->constrained('m_brand')->onDelete('cascade');
            $table->string('product_name');
            $table->enum('type_request', ['New Product', 'Reformulation', 'Shade Extension']);
            $table->text('product_purpose');
            $table->foreignId('category_id')->constrained('m_product_category')->onDelete('cascade');
            $table->text('benchmark')->nullable();
            $table->decimal('target_price', 15, 2)->nullable();
            $table->enum('distribution_channel', ['BPOM', 'Klinik', 'Online', 'MLM']);
            $table->date('launching_schedule')->nullable();
            $table->string('skin_type')->nullable();
            $table->string('product_application')->nullable();
            $table->text('claim')->nullable();
            $table->text('how_to_use')->nullable();
            $table->string('netto')->nullable();
            $table->foreignId('primary_pkg_id')->nullable()->constrained('m_packaging_type')->onDelete('set null');
            $table->foreignId('secondary_pkg_id')->nullable()->constrained('m_packaging_type')->onDelete('set null');
            $table->text('note_marketing')->nullable();
            $table->text('note_rnd')->nullable();
            $table->enum('status', ['new', 'release', 'reject', 'pending', 'cancel'])->default('new');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            
            $table->index(['no_request', 'status']);
            $table->index(['customer_id', 'brand_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_sample_request');
    }
};