<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $base = [
        'packaging',
        'raw_material',
        'facility_readiness_checklist',
        'packaging_line_inspection',
        'batch_review_record',
        'batch_weighing_record',
        'ruahan_testing_record',
        'finished_good_testing_record',
        'raw_material_testing_record',
        'packaging_material_testing_record',
    ];

    private array $added = [
        'ruahan_specification',
        'finished_good_specification',
        'raw_material_specification',
        'packaging_material_specification',
    ];

    public function up(): void
    {
        Schema::table('kop_batch_records', function (Blueprint $table) {
            $table->enum('type', array_merge($this->base, $this->added))
                ->default('packaging')
                ->comment('Type of batch record')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('kop_batch_records', function (Blueprint $table) {
            $table->enum('type', $this->base)
                ->default('packaging')
                ->comment('Type of batch record')
                ->change();
        });
    }
};
