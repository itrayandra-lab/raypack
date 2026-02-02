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
        Schema::create('m_attribute', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('m_attribute_group')->onDelete('restrict');
            $table->string('code')->unique(); // Uppercase enforced by app
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('data_type', ['boolean', 'text', 'number', 'option']);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_attribute');
    }
};
