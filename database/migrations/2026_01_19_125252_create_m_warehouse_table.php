<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_warehouse', function (Blueprint $table) {
            $table->id();
            $table->string('wh_name');
            $table->string('code_wh')->unique();
            $table->enum('type', ['Raw Material', 'Finished Goods', 'Packaging', 'Work In Process']);
            $table->string('location');
            $table->text('description')->nullable();
            $table->enum('status', ['Active', 'Inactive'])->default('Active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_warehouse');
    }
};