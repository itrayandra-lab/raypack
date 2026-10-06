<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable()->after('signed_at');
            $table->foreignId('final_invoice_id')->nullable()->after('closed_at')->constrained('t_invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            $table->dropForeign(['final_invoice_id']);
            $table->dropColumn(['closed_at', 'final_invoice_id']);
        });
    }
};
