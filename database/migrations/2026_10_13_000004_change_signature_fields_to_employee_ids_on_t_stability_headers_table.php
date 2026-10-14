<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $columns = ['prepared_by', 'reviewed_by', 'acknowledged_by'];

        // Map existing free-text names to employee IDs (best effort).
        foreach ($columns as $column) {
            DB::statement(
                "UPDATE t_stability_headers h
                 JOIN m_employee e ON e.name = h.{$column}
                 SET h.{$column} = e.id
                 WHERE h.{$column} IS NOT NULL"
            );

            DB::statement(
                "UPDATE t_stability_headers
                 SET {$column} = NULL
                 WHERE {$column} IS NOT NULL AND {$column} NOT REGEXP '^[0-9]+$'"
            );
        }

        Schema::table('t_stability_headers', function (Blueprint $table) {
            $table->unsignedBigInteger('prepared_by')->nullable()->change();
            $table->unsignedBigInteger('reviewed_by')->nullable()->change();
            $table->unsignedBigInteger('acknowledged_by')->nullable()->change();
        });

        Schema::table('t_stability_headers', function (Blueprint $table) {
            $table->foreign('prepared_by')->references('id')->on('m_employee')->onDelete('set null');
            $table->foreign('reviewed_by')->references('id')->on('m_employee')->onDelete('set null');
            $table->foreign('acknowledged_by')->references('id')->on('m_employee')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_stability_headers', function (Blueprint $table) {
            $table->dropForeign(['prepared_by']);
            $table->dropForeign(['reviewed_by']);
            $table->dropForeign(['acknowledged_by']);
        });

        Schema::table('t_stability_headers', function (Blueprint $table) {
            $table->string('prepared_by')->nullable()->change();
            $table->string('reviewed_by')->nullable()->change();
            $table->string('acknowledged_by')->nullable()->change();
        });
    }
};
