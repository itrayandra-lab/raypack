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
        Schema::create('t_ingredient_halal_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_technical_id')->constrained('m_ingredients_technical')->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('action')->default('updated');
            $table->string('halal_status')->nullable();
            $table->string('halal_certification_body', 255)->nullable();
            $table->string('halal_certificate_number', 255)->nullable();
            $table->string('halal_certificate_file_path', 500)->nullable();
            $table->date('halal_certificate_start_date')->nullable();
            $table->date('halal_certificate_expired_date')->nullable();
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamps();

            $table->foreign('changed_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['ingredient_technical_id', 'version'], 't_ngh_ingredient_version_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_ingredient_halal_histories');
    }
};