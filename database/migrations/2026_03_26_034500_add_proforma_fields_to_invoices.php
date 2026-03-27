<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('t_invoices', 'due_date')) {
                $table->date('due_date')->nullable()->after('dp_amount');
            }
            if (!Schema::hasColumn('t_invoices', 'notes')) {
                $table->text('notes')->nullable()->after('due_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            $table->dropColumn(['due_date', 'notes']);
        });
    }
};
