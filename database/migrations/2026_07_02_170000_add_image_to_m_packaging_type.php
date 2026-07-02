<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_packaging_type', function (Blueprint $table) {
            $table->string('image')->nullable()->after('item');
        });
    }

    public function down(): void
    {
        Schema::table('m_packaging_type', function (Blueprint $table) {
            $table->dropColumn('image');
        });
    }
};
