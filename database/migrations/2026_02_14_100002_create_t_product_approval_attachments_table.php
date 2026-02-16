<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_product_approval_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_approval_id');
            $table->enum('type', ['product_bulk', 'primary_packaging', 'secondary_packaging', 'mockup', 'other']);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('file_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->json('meta')->nullable();
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();

            $table->foreign('product_approval_id')->references('id')->on('t_product_approval')->cascadeOnDelete();

            $table->index(['product_approval_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_product_approval_attachments');
    }
};
