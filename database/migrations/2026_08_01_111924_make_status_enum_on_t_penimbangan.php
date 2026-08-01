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
        Schema::table('t_penimbangan', function (Blueprint $table) {
            $table->enum('status', ['draft', 'diproses', 'pending', 'menunggu_qc', 'revisi', 'karantina', 'release', 'reject'])
                ->default('draft')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_penimbangan', function (Blueprint $table) {
            $table->string('status', 255)->default('draft')->change();
        });
    }
};
