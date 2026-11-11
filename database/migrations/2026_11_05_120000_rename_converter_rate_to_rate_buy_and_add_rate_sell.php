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
        Schema::table('m_converters', function (Blueprint $table) {
            $table->renameColumn('rate', 'rate_buy');
        });

        Schema::table('m_converters', function (Blueprint $table) {
            $table->decimal('rate_sell', 15, 6)->nullable()->after('rate_buy');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_converters', function (Blueprint $table) {
            $table->dropColumn('rate_sell');
        });

        Schema::table('m_converters', function (Blueprint $table) {
            $table->renameColumn('rate_buy', 'rate');
        });
    }
};
