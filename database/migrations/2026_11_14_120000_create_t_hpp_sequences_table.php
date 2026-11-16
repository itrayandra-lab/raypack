<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penghitung nomor HPP per bulan (MMYY). Nomor yang sudah pernah dipakai tidak akan dipakai ulang,
        // meskipun data HPP-nya dihapus.
        Schema::create('t_hpp_sequences', function (Blueprint $table) {
            $table->string('period', 4)->primary();
            $table->unsignedInteger('last_no')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_hpp_sequences');
    }
};
