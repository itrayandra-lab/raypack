<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_product_approval_signoffs', function (Blueprint $table) {
            // Only drop if column exists
            if (Schema::hasColumn('t_product_approval_signoffs', 'signature_path')) {
                $table->dropColumn('signature_path');
            }
            
            // Add verification_code if not exists
            if (!Schema::hasColumn('t_product_approval_signoffs', 'verification_code')) {
                $table->string('verification_code', 100)->nullable()->after('signed_name')->comment('Kode verifikasi digital signature');
                $table->index('verification_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('t_product_approval_signoffs', function (Blueprint $table) {
            if (Schema::hasColumn('t_product_approval_signoffs', 'verification_code')) {
                $table->dropIndex(['verification_code']);
                $table->dropColumn('verification_code');
            }
            
            if (!Schema::hasColumn('t_product_approval_signoffs', 'signature_path')) {
                $table->string('signature_path')->nullable()->after('signed_name');
            }
        });
    }
};
