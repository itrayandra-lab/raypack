<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('t_conversations', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['direct', 'group', 'broadcast', 'contextual'])->default('direct');
            $table->string('name')->nullable();           // nama group/broadcast
            $table->string('color', 7)->nullable();       // hex color e.g. #3498db
            $table->boolean('is_pinned')->default(false);
            $table->unsignedBigInteger('pinned_by')->nullable();
            $table->timestamp('pinned_at')->nullable();
            // Contextual — terikat ke model tertentu
            $table->string('context_type')->nullable();   // e.g. App\Models\SampleRequest
            $table->unsignedBigInteger('context_id')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['context_type', 'context_id']);
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('pinned_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_conversations');
    }
};
