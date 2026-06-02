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
        Schema::create('m_packaging_master', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique()->comment('Nama master packaging (Botol, Tube, Pot, dll)');
            $table->timestamps();
        });

        // Seed data awal dari packaging type yang sudah ada
        DB::statement("
            INSERT INTO m_packaging_master (name, created_at, updated_at)
            SELECT DISTINCT package_name, NOW(), NOW()
            FROM m_packaging_type
            WHERE package_name IS NOT NULL AND package_name != ''
            ON DUPLICATE KEY UPDATE name = name
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_packaging_master');
    }
};
