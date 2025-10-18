<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('type')->nullable();
            $table->string('file_path');
            $table->foreignId('raw_material_detail_id')->constrained('raw_material_details')->onUpdate('cascade')->onDelete('cascade');
            $table->timestamps();

            // Additional indexes
            $table->index('name', 'files_name_index');
            $table->index('type', 'files_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};