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
        Schema::table('m_products', function (Blueprint $table) {
            $table->foreignId('formulation_id')->nullable()->change();
            $table->string('status')->change();
            $table->string('pendaftar_bpom')->nullable()->after('description');
            $table->string('no_bpom')->nullable()->after('pendaftar_bpom');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_products', function (Blueprint $table) {
            $table->foreignId('formulation_id')->nullable(false)->change();
            $table->enum('status', ['active', 'inactive', 'discontinued', 'menunggu'])->change();
            $table->dropColumn(['pendaftar_bpom', 'no_bpom']);
        });
    }
};
