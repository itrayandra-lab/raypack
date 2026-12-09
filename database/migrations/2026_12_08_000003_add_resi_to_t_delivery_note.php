<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_delivery_note', function (Blueprint $table) {
            if (!Schema::hasColumn('t_delivery_note', 'resi_no')) {
                $table->string('resi_no', 100)->nullable()->comment('No resi pengiriman');
            }
            if (!Schema::hasColumn('t_delivery_note', 'resi_file')) {
                $table->string('resi_file', 255)->nullable()->comment('Path file resi pengiriman');
            }
        });
    }

    public function down(): void
    {
        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->dropColumn(['resi_no', 'resi_file']);
        });
    }
};
