<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_filling', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_item_id')->constrained('t_production_items');
            $table->enum('status', ['draft', 'proses', 'pending', 'check_qc', 'revisi', 'selesai'])->default('draft');
            $table->integer('step')->default(1);
            $table->decimal('berat_ruahan', 12, 3)->nullable();
            $table->integer('kemasan_masuk')->nullable();
            $table->string('uom')->default('gr');
            $table->integer('output_pcs')->nullable();
            $table->decimal('sisa_ruahan', 12, 3)->nullable();
            $table->integer('sisa_kemasan')->nullable();
            $table->decimal('losses', 12, 3)->nullable();
            $table->string('jenis_kemasan')->nullable();
            $table->text('operators_text')->nullable();
            $table->text('catatan')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_filling');
    }
};
