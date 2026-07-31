<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_mixing_tambahan_prosedur', function (Blueprint $table) {
            $table->decimal('temp', 12, 3)->nullable()->after('description');
            $table->decimal('waktu', 12, 3)->nullable()->after('temp');
            $table->decimal('speed', 12, 3)->nullable()->after('waktu');
        });
    }

    public function down(): void
    {
        Schema::table('t_mixing_tambahan_prosedur', function (Blueprint $table) {
            $table->dropColumn(['temp', 'waktu', 'speed']);
        });
    }
};
