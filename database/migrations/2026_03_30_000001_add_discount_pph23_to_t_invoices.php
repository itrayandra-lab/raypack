<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            $table->decimal('discount_amount', 15, 2)->default(0)->after('dp_amount');
            $table->decimal('discount_percentage', 15, 2)->default(0)->after('discount_amount');
            $table->boolean('is_pph23')->default(0)->after('is_ppn');
            $table->decimal('pph23_rate', 15, 2)->default(0)->after('is_pph23');
            $table->decimal('pph23_amount', 15, 2)->default(0)->after('pph23_rate');
        });
    }

    public function down(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            $table->dropColumn(['discount_amount', 'discount_percentage', 'is_pph23', 'pph23_rate', 'pph23_amount']);
        });
    }
};
