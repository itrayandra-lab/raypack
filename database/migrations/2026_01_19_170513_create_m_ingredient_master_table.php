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
        Schema::create('m_ingredient_master', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('cas_number')->nullable();
            $table->string('usage_percentage')->nullable();
            $table->text('security_statement')->nullable();
            $table->string('cir_file_path')->nullable();
            $table->enum('dosage_form', ['2 Phase', 'Padat', 'Cair', 'Cairan Kental', 'Serbuk', 'Serbuk Compact', 'Krim', 'Lotion', 'Krim Foam', 'Krim Gel', 'Gel', 'Paste', 'Clay', 'Oil'])->nullable();
            $table->timestamps();
        });
        
        \DB::table('m_ingredient_function_map')->truncate();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_ingredient_master');
    }
};
