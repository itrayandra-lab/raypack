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
        if (Schema::hasColumn('t_stability_headers', 'packaging_note')) {
            Schema::table('t_stability_headers', function (Blueprint $table) {
                $table->renameColumn('packaging_note', 'rnd_note');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('t_stability_headers', 'rnd_note')) {
            Schema::table('t_stability_headers', function (Blueprint $table) {
                $table->renameColumn('rnd_note', 'packaging_note');
            });
        }
    }
};
