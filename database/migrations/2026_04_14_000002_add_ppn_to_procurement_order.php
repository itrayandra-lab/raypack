<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_procurement_order', function (Blueprint $table) {
            if (!Schema::hasColumn('t_procurement_order', 'is_ppn')) {
                $table->boolean('is_ppn')->default(false)->after('note');
            }
            if (!Schema::hasColumn('t_procurement_order', 'tax_rate')) {
                $table->decimal('tax_rate', 5, 2)->default(0)->after('is_ppn');
            }
            if (!Schema::hasColumn('t_procurement_order', 'tax_amount')) {
                $table->decimal('tax_amount', 15, 2)->default(0)->after('tax_rate');
            }
        });
    }

    public function down(): void
    {
        Schema::table('t_procurement_order', function (Blueprint $table) {
            $table->dropColumn(['is_ppn', 'tax_rate', 'tax_amount']);
        });
    }
};
