<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('t_message_tags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('message_id');
            $table->unsignedBigInteger('tagged_user_id');
            $table->timestamps();

            $table->unique(['message_id', 'tagged_user_id']);
            $table->foreign('message_id')->references('id')->on('t_messages')->onDelete('cascade');
            $table->foreign('tagged_user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_message_tags');
    }
};
