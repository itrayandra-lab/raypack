<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $types = [
        'packaging',
        'raw_material',
        'facility_readiness_checklist',
        'packaging_line_inspection',
        'batch_review_record',
        'batch_weighing_record',
        'ruahan_testing_record',
    ];

    public function up(): void
    {
        Schema::table('kop_batch_records', function (Blueprint $table) {
            $table->enum('type', $this->types)
                ->default('packaging')
                ->comment('Type of batch record')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('kop_batch_records', function (Blueprint $table) {
            $table->enum('type', array_slice($this->types, 0, -1))
                ->default('packaging')
                ->comment('Type of batch record')
                ->change();
        });
    }
};
