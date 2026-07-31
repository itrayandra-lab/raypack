<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_mixing_qc_visco', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mixing_qc_item_id')->constrained('t_mixing_qc_item')->cascadeOnDelete();
            $table->decimal('rotor', 10, 2)->nullable();
            $table->decimal('revs', 10, 2)->nullable();
            $table->decimal('angle', 10, 2)->nullable();
            $table->decimal('visko', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_mixing_qc_visco');
    }
};
