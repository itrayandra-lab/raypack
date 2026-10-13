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
        Schema::create('t_stability_detail_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stability_header_id')->constrained('t_stability_headers')->cascadeOnDelete();
            $table->foreignId('stability_detail_id')->constrained('t_stability_details')->cascadeOnDelete();
            $table->string('share_token', 64)->nullable()->unique()->comment('Token share link, hanya di baris penampung');
            $table->string('file_path')->nullable()->comment('Null = baris penampung token share link');
            $table->string('file_name')->nullable()->comment('Nama file asli');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable()->comment('Ukuran file (bytes)');
            $table->json('meta')->nullable();
            $table->unsignedSmallInteger('order')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('uploaded_name')->nullable()->comment('Nama pengunggah eksternal (via link)');
            $table->string('uploaded_ip', 45)->nullable();
            $table->timestamps();

            $table->index(['stability_detail_id', 'order']);
            $table->index('stability_header_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_stability_detail_files');
    }
};
