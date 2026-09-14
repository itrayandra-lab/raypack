<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_guidance', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('product_id')->constrained('m_customer')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_guidance', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });
    }
};