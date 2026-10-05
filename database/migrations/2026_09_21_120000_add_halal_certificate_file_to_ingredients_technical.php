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
        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->string('halal_certificate_file_path', 500)->nullable()->after('halal_certificate_number')->comment('File sertifikat halal');
            $table->date('halal_certificate_start_date')->nullable()->after('halal_certificate_file_path')->comment('Tanggal terbit sertifikat halal');
            $table->date('halal_certificate_expired_date')->nullable()->after('halal_certificate_start_date')->comment('Tanggal kedaluwarsa sertifikat halal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->dropColumn(['halal_certificate_file_path', 'halal_certificate_start_date', 'halal_certificate_expired_date']);
        });
    }
};