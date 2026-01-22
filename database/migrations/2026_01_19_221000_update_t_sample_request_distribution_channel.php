<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->string('distribution_channel')->change();
        });
    }

    public function down(): void
    {
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->enum('distribution_channel', ['BPOM', 'Klinik', 'Online', 'MLM'])->change();
        });
    }
};