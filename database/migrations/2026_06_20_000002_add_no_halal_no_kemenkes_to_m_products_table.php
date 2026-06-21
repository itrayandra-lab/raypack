<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_products', function (Blueprint $table) {
            $table->string('no_halal')->nullable()->after('no_bpom');
            $table->string('no_kemenkes')->nullable()->after('no_halal');
        });
    }

    public function down(): void
    {
        Schema::table('m_products', function (Blueprint $table) {
            $table->dropColumn(['no_halal', 'no_kemenkes']);
        });
    }
};
