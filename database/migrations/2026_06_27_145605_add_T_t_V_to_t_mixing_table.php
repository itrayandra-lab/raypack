<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_mixing', function (Blueprint $table) {
            $table->decimal('temp', 10, 2)->nullable()->after('operator_id');
            $table->decimal('waktu', 10, 2)->nullable()->after('temp');
            $table->decimal('speed', 10, 2)->nullable()->after('waktu');
        });
    }

    public function down(): void
    {
        Schema::table('t_mixing', function (Blueprint $table) {
            $table->dropColumn(['temp', 'waktu', 'speed']);
        });
    }
};
