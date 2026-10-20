<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('t_hki', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('m_customer')->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained('m_brand')->cascadeOnDelete();
            $table->string('ktp_file');
            $table->string('email');
            $table->string('phone', 30);
            $table->text('mailing_address');
            $table->string('logo_file');
            $table->string('signature_file');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['customer_id', 'brand_id']);
        });

        Schema::create('t_hki_class', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hki_id')->constrained('t_hki')->cascadeOnDelete();
            $table->unsignedTinyInteger('class_number');
            $table->timestamps();

            $table->unique(['hki_id', 'class_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_hki_class');
        Schema::dropIfExists('t_hki');
    }
};
