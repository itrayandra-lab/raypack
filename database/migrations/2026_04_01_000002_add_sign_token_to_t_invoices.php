<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            $table->string('sign_token', 64)->nullable()->unique()->after('upload_token');
            $table->string('signed_by')->nullable()->after('sign_token');
            $table->timestamp('signed_at')->nullable()->after('signed_by');
        });
    }

    public function down(): void
    {
        Schema::table('t_invoices', function (Blueprint $table) {
            $table->dropColumn(['sign_token', 'signed_by', 'signed_at']);
        });
    }
};
