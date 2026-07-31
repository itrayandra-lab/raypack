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
        Schema::table('t_mixing', function (Blueprint $table) {
            $table->tinyInteger('step')->default(1)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('t_mixing', function (Blueprint $table) {
            $table->dropColumn('step');
        });
    }
};
