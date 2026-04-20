<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_procurement_order', function (Blueprint $table) {
            // discount_amount sudah ada, tambah mode & persen
            $table->string('discount_mode', 10)->default('nominal')->after('discount_amount'); // nominal | percentage
            $table->decimal('discount_percentage', 5, 2)->default(0)->after('discount_mode');
        });
    }

    public function down(): void
    {
        Schema::table('t_procurement_order', function (Blueprint $table) {
            $table->dropColumn(['discount_mode', 'discount_percentage']);
        });
    }
};
