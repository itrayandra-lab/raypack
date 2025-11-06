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
        Schema::create('delivery_note_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_note_id');
            $table->unsignedBigInteger('formulations_id')->nullable();
            $table->string('netto')->nullable();
            $table->string('unit', 20)->nullable();
            $table->integer('quantity')->nullable();
            $table->text('description')->nullable();

            // --- feedback fields ---
            $table->enum('sample_status', ['reject', 'success', 'revision'])->nullable();
            $table->text('revision_note')->nullable();
            $table->string('rnd_checked')->nullable();
            $table->string('packaging_availability', 100)->nullable();
            $table->text('rnd_note')->nullable();

            $table->timestamps();

            $table->foreign('delivery_note_id')->references('id')->on('delivery_notes')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_note_details');
    }
};
