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
        Schema::table('m_company', function (Blueprint $table) {
            $table->string('letterhead_portrait_header', 255)->nullable()->after('logo_path')->comment('Letterhead portrait header image path');
            $table->string('letterhead_portrait_footer', 255)->nullable()->after('letterhead_portrait_header')->comment('Letterhead portrait footer image path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_company', function (Blueprint $table) {
            $table->dropColumn(['letterhead_portrait_header', 'letterhead_portrait_footer']);
        });
    }
};