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
        Schema::table('t_stability_headers', function (Blueprint $table) {
            $table->string('prepared_by')->nullable()->after('rnd_note');
            $table->string('prepared_by_title')->nullable()->default('Analis RnD Stabilitas')->after('prepared_by');
            $table->string('reviewed_by')->nullable()->after('prepared_by_title');
            $table->string('reviewed_by_title')->nullable()->default('Head RnD')->after('reviewed_by');
            $table->string('acknowledged_by')->nullable()->after('reviewed_by_title');
            $table->string('acknowledged_by_title')->nullable()->default('Penanggung Jawab Teknis')->after('acknowledged_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_stability_headers', function (Blueprint $table) {
            $table->dropColumn([
                'prepared_by',
                'prepared_by_title',
                'reviewed_by',
                'reviewed_by_title',
                'acknowledged_by',
                'acknowledged_by_title',
            ]);
        });
    }
};
