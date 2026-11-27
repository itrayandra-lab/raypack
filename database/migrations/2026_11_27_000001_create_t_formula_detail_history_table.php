<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_formula_detail_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('formula_id');
            // Sengaja tanpa FK: ID baris tetap tersimpan walau detail sudah dihapus.
            $table->unsignedBigInteger('formula_detail_id')->nullable();
            $table->unsignedBigInteger('ingredient_master_id')->nullable();
            $table->string('action');
            $table->string('field_changed')->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('operation_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('formula_id', 'fk_fdh_formula')->references('id')->on('t_formula')->onDelete('cascade');
            $table->foreign('ingredient_master_id', 'fk_fdh_ingredient')->references('id')->on('m_ingredient_master')->onDelete('set null');
            $table->foreign('created_by', 'fk_fdh_user')->references('id')->on('users')->onDelete('set null');

            $table->index('formula_id');
            $table->index('formula_detail_id');
            $table->index('ingredient_master_id');
            $table->index('action');
            $table->index('created_at');
            $table->index('operation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_formula_detail_history');
    }
};
