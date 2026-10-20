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
        if (! Schema::hasColumn('t_stability_headers', 'is_import')) {
            Schema::table('t_stability_headers', function (Blueprint $table) {
                $table->boolean('is_import')->default(false)->after('data_no')->comment('1 = data from Excel import');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('t_stability_headers', 'is_import')) {
            Schema::table('t_stability_headers', function (Blueprint $table) {
                $table->dropColumn('is_import');
            });
        }
    }
};
