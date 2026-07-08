<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_mixing_qc_record', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mixing_id')->constrained('t_mixing')->cascadeOnDelete();
            $table->integer('qc_round');
            $table->string('qc_no');
            $table->string('batch_no');
            $table->string('product_name')->nullable();
            $table->decimal('quantity_sample', 15, 3)->nullable();
            $table->string('uom')->nullable();
            $table->string('kondisi')->nullable();
            $table->string('aging')->nullable();
            $table->string('treatment')->nullable();
            $table->text('note')->nullable();
            $table->text('catatan')->nullable();
            $table->string('status');
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('t_mixing_qc_item_record', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mixing_qc_record_id')->constrained('t_mixing_qc_record')->cascadeOnDelete();
            $table->string('point_pengecekan');
            $table->string('standar')->nullable();
            $table->string('hasil')->nullable();
            $table->enum('status', ['sesuai', 'tidak_sesuai'])->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_mixing_qc_item_record');
        Schema::dropIfExists('t_mixing_qc_record');
    }
};
