<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_mixes', function (Blueprint $table) {
            $table->id();

            // bahan induk
            $table->foreignId('parent_material_id')
                ->constrained('raw_materials')
                ->onDelete('cascade');

            // bahan penyusun
            $table->foreignId('child_material_id')
                ->constrained('raw_materials')
                ->onDelete('cascade');

            $table->float('percentage');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_mixes');
    }
};
