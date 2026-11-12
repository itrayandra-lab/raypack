<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_supplier', function (Blueprint $table) {
            $table->foreignId('company_id')
                ->nullable()
                ->after('supplier_name')
                ->constrained('m_company')
                ->nullOnDelete();
        });

        // Hubungkan supplier ke company yang namanya sama (prefix + nama supplier = nama company).
        DB::statement("
            UPDATE m_supplier s
            JOIN m_company c
              ON UPPER(TRIM(CONCAT_WS(' ', NULLIF(s.prefix, ''), s.supplier_name))) = UPPER(TRIM(c.nama))
            SET s.company_id = c.id
        ");
    }

    public function down(): void
    {
        Schema::table('m_supplier', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn('company_id');
        });
    }
};
