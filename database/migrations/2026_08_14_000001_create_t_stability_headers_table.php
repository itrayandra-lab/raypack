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
        Schema::create('t_stability_headers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formula_id')->constrained('t_formula')->onDelete('cascade');
            $table->foreignId('request_id')->nullable()->constrained('t_sample_request')->onDelete('set null');
            $table->string('data_no')->nullable();
            $table->date('dev_date')->nullable();
            $table->enum('day', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])->nullable();
            $table->enum('overall_status', ['Stabil', 'Stabil dg Catatan', 'Tidak Stabil', 'Proses', 'Masih Doc Aja', 'Tidak Lanjut']);
            $table->text('final_conclusion')->nullable();
            $table->text('packaging_note')->nullable();
            $table->date('completion_date')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_stability_headers');
    }
};
