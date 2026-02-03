<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->string('trial_no')->change();
            $table->string('sequence_no')->change();
        });
    }

    public function down(): void
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->integer('trial_no')->change();
            $table->integer('sequence_no')->change();
        });
    }
};