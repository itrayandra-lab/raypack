<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_ppic_material_check_detail_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('check_detail_id')->nullable();
            $table->unsignedBigInteger('check_id');
            $table->unsignedBigInteger('ingredient_master_id')->nullable();
            $table->string('action');
            $table->string('field_changed')->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('check_detail_id', 'fk_mcdh_detail')->references('id')->on('t_ppic_material_check_detail')->onDelete('set null');
            $table->foreign('check_id', 'fk_mcdh_check')->references('id')->on('t_ppic_material_check')->onDelete('cascade');
            $table->foreign('ingredient_master_id', 'fk_mcdh_im')->references('id')->on('m_ingredient_master')->onDelete('set null');
            $table->foreign('created_by', 'fk_mcdh_user')->references('id')->on('users')->onDelete('set null');

            $table->index('check_id');
            $table->index('check_detail_id');
            $table->index('action');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_ppic_material_check_detail_history');
    }
};
