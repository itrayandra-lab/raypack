<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('sku', 50)->unique();
            $t->string('name', 200);
            $t->text('specification')->nullable();
            $t->enum('origin_type', ['LOKAL', 'IMPORT']);
            $t->string('unit', 20)->default('pcs');
            $t->unsignedInteger('moq')->default(1);
            $t->decimal('last_hpp', 15, 2)->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
