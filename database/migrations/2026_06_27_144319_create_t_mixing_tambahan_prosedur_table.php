<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_mixing_tambahan_prosedur', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mixing_id')->constrained('t_mixing')->cascadeOnDelete();
            $table->foreignId('original_procedure_id')->nullable()->constrained('t_formula_procedure')->nullOnDelete();
            $table->string('type'); // tambah / perbaiki
            $table->integer('step_no');
            $table->text('description');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_mixing_tambahan_prosedur');
    }
};
