<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Default company: PT LUNARAY CAHYA ABADI (m_company.id = 3).
     */
    public function up(): void
    {
        Schema::table('t_stock', function (Blueprint $table) {
            // NOT NULL + default 3 => data lama otomatis terisi company 3.
            $table->unsignedBigInteger('company_id')
                ->default(3)
                ->after('id');

            $table->foreign('company_id')
                ->references('id')
                ->on('m_company')
                ->restrictOnDelete();

            $table->index('company_id', 't_stock_company_id_index');

            // Batch number boleh sama antar company.
            $table->dropUnique('t_stock_batch_number_unique');
            $table->unique(
                ['company_id', 'batch_number', 'deleted_at'],
                't_stock_batch_number_company_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('t_stock', function (Blueprint $table) {
            $table->dropUnique('t_stock_batch_number_company_unique');
            $table->unique(['batch_number', 'deleted_at'], 't_stock_batch_number_unique');
            $table->dropIndex('t_stock_company_id_index');
            $table->dropForeign(['company_id']);
            $table->dropColumn('company_id');
        });
    }
};
