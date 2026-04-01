<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_access_ai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custom_ai_id')->constrained('custom_ai')->onDelete('cascade');
            $table->unsignedBigInteger('role_id');
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['custom_ai_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_access_ai');
    }
};
