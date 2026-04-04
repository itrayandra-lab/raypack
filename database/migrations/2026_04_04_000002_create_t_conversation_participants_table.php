<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('t_conversation_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id');
            $table->enum('participant_type', ['user', 'division']); // polymorphic sederhana
            $table->unsignedBigInteger('participant_id');
            $table->enum('role', ['admin', 'member'])->default('member');
            $table->timestamp('last_read_at')->nullable();
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();

            $table->unique(['conversation_id', 'participant_type', 'participant_id'], 'conv_participant_unique');
            $table->foreign('conversation_id')->references('id')->on('t_conversations')->onDelete('cascade');
            $table->index(['participant_type', 'participant_id'], 'conv_participant_type_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_conversation_participants');
    }
};
