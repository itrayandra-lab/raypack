<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_hpp_calculations', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('quotation_no')
                ->constrained('m_customer')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_hpp_calculations', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');
        });
    }
};
