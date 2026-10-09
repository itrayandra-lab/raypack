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
            $table->string('email_delivery_note', 255)->nullable()->after('email')->comment('Email khusus untuk delivery note');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_company', function (Blueprint $table) {
            $table->dropColumn('email_delivery_note');
        });
    }
};
