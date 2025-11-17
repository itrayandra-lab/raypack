<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raw_materials', function (Blueprint $table) {
            $table->foreignId('function_materials_id')->constrained('function_materials')->onUpdate('cascade')->onDelete('cascade');
            $table->string('cas_number')->nullable();
            $table->string('dosage_form')->nullable();
            $table->string('percentage_usage')->nullable(); 
        });
    }

    public function down(): void
    {
        Schema::table('raw_materials', function (Blueprint $table) {
            $table->dropForeign(['function_materials_id']);

            $table->dropColumn([
                'function_materials_id',
                'cas_number',
                'dosage_form',
                'percentage_usage',
            ]);
        });
    }
};