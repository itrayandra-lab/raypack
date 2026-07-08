<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_mixing_tambahan_bahan_baku', function (Blueprint $table) {
            $table->foreignId('stock_id')->nullable()->after('mixing_id')->constrained('t_stock')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_mixing_tambahan_bahan_baku', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_id');
        });
    }
};
