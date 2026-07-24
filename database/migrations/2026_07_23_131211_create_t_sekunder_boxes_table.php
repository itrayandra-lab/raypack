<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_sekunder_boxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekunder_job_id')->constrained('t_sekunder')->cascadeOnDelete();
            $table->foreignId('production_item_id')->constrained('t_production_items')->cascadeOnDelete();
            $table->string('id_dus', 20)->unique();
            $table->string('no_batch', 100);
            $table->string('nama_produk', 255);
            $table->decimal('qty_dus', 15, 2)->default(0);
            $table->integer('no_dus')->default(0);
            $table->enum('status_qc', ['check_qc', 'qc_pass', 'qc_fail'])->default('check_qc');
            $table->enum('status_gudang', ['draft', 'dikirim'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_sekunder_boxes');
    }
};
