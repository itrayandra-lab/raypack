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
        if (Schema::hasColumn('t_stability_detail_files', 'stability_detail_id')) {
            Schema::table('t_stability_detail_files', function (Blueprint $table) {
                $table->dropForeign(['stability_detail_id']);
                $table->dropIndex(['stability_detail_id', 'order']);
                $table->dropColumn('stability_detail_id');
            });
        }

        $hasDate = Schema::hasColumn('t_stability_detail_files', 'actual_date');
        $hasType = Schema::hasColumn('t_stability_detail_files', 'point_type');
        $hasWeeks = Schema::hasColumn('t_stability_detail_files', 'point_type_weeks');
        $hasWeek = Schema::hasColumn('t_stability_detail_files', 'week');

        if (! $hasDate || ! $hasType || ! $hasWeeks || ! $hasWeek) {
            Schema::table('t_stability_detail_files', function (Blueprint $table) use ($hasDate, $hasType, $hasWeeks, $hasWeek) {
                if (! $hasDate) {
                    $table->date('actual_date')->nullable()->after('stability_header_id');
                }
                if (! $hasType) {
                    $table->string('point_type')->nullable()->comment('Point type label, e.g. 1 week / 3 months');
                }
                if (! $hasWeeks) {
                    $table->integer('point_type_weeks')->nullable()->comment('Week value for calculation');
                }
                if (! $hasWeek) {
                    $table->integer('week')->nullable()->comment('Computed week number');
                }
            });
        }

        if (! Schema::hasIndex('t_stability_detail_files', ['stability_header_id', 'point_type_weeks'])) {
            Schema::table('t_stability_detail_files', function (Blueprint $table) {
                $table->index(['stability_header_id', 'point_type_weeks'], 't_stability_detail_files_header_point_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('t_stability_detail_files', ['stability_header_id', 'point_type_weeks'])) {
            Schema::table('t_stability_detail_files', function (Blueprint $table) {
                $table->dropIndex('t_stability_detail_files_header_point_idx');
            });
        }

        $drops = [];
        foreach (['actual_date', 'point_type', 'point_type_weeks', 'week'] as $column) {
            if (Schema::hasColumn('t_stability_detail_files', $column)) {
                $drops[] = $column;
            }
        }

        if ($drops !== []) {
            Schema::table('t_stability_detail_files', function (Blueprint $table) use ($drops) {
                $table->dropColumn($drops);
            });
        }

        if (! Schema::hasColumn('t_stability_detail_files', 'stability_detail_id')) {
            Schema::table('t_stability_detail_files', function (Blueprint $table) {
                $table->foreignId('stability_detail_id')->after('stability_header_id')->constrained('t_stability_details')->cascadeOnDelete();
                $table->index(['stability_detail_id', 'order']);
            });
        }
    }
};
