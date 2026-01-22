<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_formula_procedure', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formula_id')->constrained('t_formula')->onDelete('cascade');
            $table->integer('step_no');
            $table->text('description');
            $table->timestamp('logged_at');
            $table->timestamps();
            
            $table->index(['formula_id', 'step_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_formula_procedure');
    }
};