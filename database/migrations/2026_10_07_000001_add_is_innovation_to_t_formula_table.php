<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->boolean('is_innovation')->default(false)->after('unit');
        });
    }

    public function down(): void
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->dropColumn('is_innovation');
        });
    }
};
