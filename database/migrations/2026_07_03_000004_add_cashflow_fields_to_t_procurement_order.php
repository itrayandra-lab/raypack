<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_procurement_order', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->after('delivery_notes');
            $table->foreignId('cashflow_division_id')->nullable()->constrained('m_division')->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('t_procurement_order', function (Blueprint $table) {
            $table->dropForeign(['cashflow_division_id']);
            $table->dropColumn(['payment_method', 'cashflow_division_id']);
        });
    }
};
