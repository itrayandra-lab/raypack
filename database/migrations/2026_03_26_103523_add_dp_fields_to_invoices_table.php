<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('t_invoices', 'dp_percentage')) {
                $table->decimal('dp_percentage', 5, 2)->nullable();
            }
            if (!Schema::hasColumn('t_invoices', 'dp_amount')) {
                $table->decimal('dp_amount', 15, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('t_invoices', 'dp_percentage')) {
                $table->dropColumn('dp_percentage');
            }
            if (Schema::hasColumn('t_invoices', 'dp_amount')) {
                $table->dropColumn('dp_amount');
            }
        });
    }
};
