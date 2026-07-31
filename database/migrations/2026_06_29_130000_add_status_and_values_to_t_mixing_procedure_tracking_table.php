<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_mixing_procedure_tracking', function (Blueprint $table) {
            $table->string('procedure_status', 20)->default('pending')->after('procedure_id');
            $table->decimal('temp', 12, 3)->nullable()->after('procedure_status');
            $table->decimal('waktu', 12, 3)->nullable()->after('temp');
            $table->decimal('speed', 12, 3)->nullable()->after('waktu');
        });

        DB::table('t_mixing_procedure_tracking')
            ->where('is_done', true)
            ->update(['procedure_status' => 'done']);
    }

    public function down(): void
    {
        Schema::table('t_mixing_procedure_tracking', function (Blueprint $table) {
            $table->dropColumn(['procedure_status', 'temp', 'waktu', 'speed']);
        });
    }
};
