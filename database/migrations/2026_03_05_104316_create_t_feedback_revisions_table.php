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
        Schema::create('t_feedback_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feedback_item_id')->constrained('t_sample_delivery_item')->onDelete('cascade')->comment('FK to t_sample_delivery_item yang mendapat feedback revisi');
            $table->foreignId('original_formula_id')->constrained('t_formula')->comment('Formula yang mendapat feedback revisi');
            $table->foreignId('revision_formula_id')->constrained('t_formula')->onDelete('cascade')->comment('Formula revisi yang dibuat untuk menangani feedback');
            $table->foreignId('created_by')->nullable()->constrained('users')->comment('User yang membuat trial revisi');
            $table->timestamps();
            
            // Index untuk performa query
            $table->index('feedback_item_id');
            $table->index('original_formula_id');
            $table->index('revision_formula_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_feedback_revisions');
    }
};
