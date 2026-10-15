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
        if (! Schema::hasColumn('t_stability_detail_files', 'print_visible')) {
            Schema::table('t_stability_detail_files', function (Blueprint $table) {
                $table->boolean('print_visible')->default(true)->after('uploaded_ip')->comment('Tampilkan lampiran pada hasil print');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('t_stability_detail_files', 'print_visible')) {
            Schema::table('t_stability_detail_files', function (Blueprint $table) {
                $table->dropColumn('print_visible');
            });
        }
    }
};
