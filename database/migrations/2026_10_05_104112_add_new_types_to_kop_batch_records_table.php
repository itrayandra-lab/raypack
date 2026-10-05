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
        Schema::table('kop_batch_records', function (Blueprint $table) {
            $table->enum('type', [
                'packaging',
                'raw_material',
                'facility_readiness_checklist',
                'packaging_line_inspection',
                'batch_review_record',
                'batch_weighing_record',
            ])
                ->default('packaging')
                ->comment('Type of batch record')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kop_batch_records', function (Blueprint $table) {
            $table->enum('type', ['packaging', 'raw_material'])
                ->default('packaging')
                ->comment('Type of batch record: packaging or raw_material')
                ->change();
        });
    }
};
