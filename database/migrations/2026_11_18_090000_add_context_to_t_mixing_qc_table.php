<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_mixing_qc', function (Blueprint $table) {
            // NULL = QC mixing / ruahan (data lama). 'Stock' = pemeriksaan bahan baku/kemasan, context_id = t_stock.id
            $table->string('context_type', 50)->nullable()->after('mixing_id');
            $table->unsignedBigInteger('context_id')->nullable()->after('context_type');
            $table->index(['context_type', 'context_id']);
        });
    }

    public function down(): void
    {
        Schema::table('t_mixing_qc', function (Blueprint $table) {
            $table->dropIndex(['context_type', 'context_id']);
            $table->dropColumn(['context_type', 'context_id']);
        });
    }
};
