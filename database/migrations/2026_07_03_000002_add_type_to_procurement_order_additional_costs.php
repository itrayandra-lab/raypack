<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_procurement_order_additional_costs', function (Blueprint $table) {
            $table->enum('type', ['charge_ex', 'charge_in'])
                  ->default('charge_ex')
                  ->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('t_procurement_order_additional_costs', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
