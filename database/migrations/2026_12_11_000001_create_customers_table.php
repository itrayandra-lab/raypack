<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 150);
            $t->text('address')->nullable();
            $t->string('pic_name', 100)->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('npwp', 30)->nullable();
            $t->unsignedInteger('top_days')->default(0);
            $t->boolean('is_pkp')->default(false);
            $t->timestamps();
        });

        Schema::create('customer_addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('label', 50)->nullable();
            $t->text('address');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');
        Schema::dropIfExists('customers');
    }
};
