<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_resource_machine', function (Blueprint $table) {
            $table->id();
            $table->string('machine_name');
            $table->string('code_mc')->unique();
            $table->enum('process_type', ['Mixing', 'Filling', 'Packaging', 'Heating', 'Cooling', 'Homogenizing']);
            $table->decimal('max_cap_kg', 10, 2);
            $table->enum('status', ['Active', 'Maintenance', 'Inactive'])->default('Active');
            $table->text('description')->nullable();
            $table->date('last_maintenance')->nullable();
            $table->date('next_maintenance')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_resource_machine');
    }
};