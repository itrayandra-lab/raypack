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
        Schema::create('m_employee_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('m_employee')->cascadeOnDelete();
            $table->string('item_name');
            $table->string('category', 100)->comment('Laptop, PC, Monitor, ... atau kategori lainnya');
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->text('specifications')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('condition', 30)->default('Baik');
            $table->string('photo')->nullable();
            $table->date('received_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_employee_inventories');
    }
};
