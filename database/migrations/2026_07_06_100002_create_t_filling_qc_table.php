<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_filling_qc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filling_id')->constrained('t_filling')->cascadeOnDelete();
            $table->enum('status', ['draft', 'sesuai', 'tidak_sesuai'])->default('draft');
            $table->text('catatan')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users');
            $table->dateTime('checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_filling_qc');
    }
};
