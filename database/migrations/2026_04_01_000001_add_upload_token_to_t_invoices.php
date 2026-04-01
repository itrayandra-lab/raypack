<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            $table->string('upload_token', 64)->nullable()->unique()->after('unpaid_balance');
        });
    }

    public function down(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            $table->dropColumn('upload_token');
        });
    }
};
