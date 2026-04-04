<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('t_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('sender_id');
            $table->text('body')->nullable();
            $table->enum('type', ['text', 'file', 'image', 'system'])->default('text');
            $table->unsignedBigInteger('reply_to_id')->nullable(); // FK ke t_messages
            $table->boolean('is_pinned')->default(false);
            $table->unsignedBigInteger('pinned_by')->nullable();
            $table->timestamp('pinned_at')->nullable();
            $table->string('color', 7)->nullable();       // highlight warna pesan
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('conversation_id')->references('id')->on('t_conversations')->onDelete('cascade');
            $table->foreign('sender_id')->references('id')->on('users');
            $table->foreign('reply_to_id')->references('id')->on('t_messages')->nullOnDelete();
            $table->foreign('pinned_by')->references('id')->on('users')->nullOnDelete();
            $table->index('conversation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_messages');
    }
};
