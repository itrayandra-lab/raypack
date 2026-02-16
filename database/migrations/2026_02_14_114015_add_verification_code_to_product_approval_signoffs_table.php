<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_product_approval_signoffs', function (Blueprint $table) {
            $table->dropColumn('signature_path');
            $table->string('verification_code', 100)->nullable()->after('signed_name')->comment('Kode verifikasi digital signature');
            $table->index('verification_code');
        });
    }

    public function down(): void
    {
        Schema::table('t_product_approval_signoffs', function (Blueprint $table) {
            $table->dropIndex(['verification_code']);
            $table->dropColumn('verification_code');
            $table->string('signature_path')->nullable()->after('signed_name');
        });
    }
};
