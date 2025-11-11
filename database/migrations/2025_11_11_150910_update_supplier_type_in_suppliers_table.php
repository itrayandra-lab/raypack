<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->enum('supplier_type', ['raw_material', 'packaging', 'both'])
                  ->comment('Type of supplier: raw_material, packaging, or both')
                  ->change();
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->enum('supplier_type', ['raw_material', 'packaging'])
                  ->comment('Type of supplier: raw_material or packaging')
                  ->change();
        });
    }
};

