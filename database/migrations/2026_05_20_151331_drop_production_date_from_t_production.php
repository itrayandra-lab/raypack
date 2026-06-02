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
        Schema::table('t_production', function (Blueprint $table) {
            $table->dropColumn('production_date');
        });
    }

    public function down(): void
    {
        Schema::table('t_production', function (Blueprint $table) {
            $table->date('production_date')->nullable();
        });
    }
};
