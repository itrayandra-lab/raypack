<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('t_stability_detail_files')
            ->where(function ($query) {
                $query->whereNull('mime_type')
                    ->orWhere('mime_type', 'not like', 'image/%');
            })
            ->update(['print_visible' => false]);

        if (Schema::hasColumn('t_stability_detail_files', 'print_visible')) {
            Schema::table('t_stability_detail_files', function (Blueprint $table) {
                $table->boolean('print_visible')
                    ->default(false)
                    ->comment('Tampilkan lampiran pada hasil print')
                    ->change();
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
                $table->boolean('print_visible')
                    ->default(true)
                    ->comment('Tampilkan lampiran pada hasil print')
                    ->change();
            });
        }
    }
};
