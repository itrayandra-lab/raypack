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
        Schema::table('t_purchase_orders', function (Blueprint $table) {
            $table->boolean('is_import')->default(0)->after('note')->comment('1 = data from Excel import');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_purchase_orders', function (Blueprint $table) {
            $table->dropColumn('is_import');
        });
    }
};
