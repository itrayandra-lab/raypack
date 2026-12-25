<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 150);
            $t->enum('origin_type', ['LOKAL', 'IMPORT']);
            $t->enum('currency', ['IDR', 'USD', 'RMB'])->default('IDR');
            $t->decimal('exchange_rate', 15, 4)->default(1);
            $t->string('country', 100)->nullable();
            $t->text('address')->nullable();
            $t->string('pic_name', 100)->nullable();
            $t->string('phone', 30)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
