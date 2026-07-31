<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_production_items', function (Blueprint $table) {
            $table->dateTime('penimbangan_started_at')->nullable()->after('penimbangan_status');
            $table->dateTime('penimbangan_completed_at')->nullable()->after('penimbangan_started_at');
            $table->integer('penimbangan_durasi_menit')->nullable()->after('penimbangan_completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('t_production_items', function (Blueprint $table) {
            $table->dropColumn(['penimbangan_started_at', 'penimbangan_completed_at', 'penimbangan_durasi_menit']);
        });
    }
};
