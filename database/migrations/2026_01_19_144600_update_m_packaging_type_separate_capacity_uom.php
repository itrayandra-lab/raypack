<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_packaging_type', function (Blueprint $table) {
            $table->decimal('capacity_value', 10, 2)->nullable()->after('material_id');
            $table->unsignedBigInteger('uom_id')->nullable()->after('capacity_value');
            $table->foreign('uom_id')->references('id')->on('m_uom')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('m_packaging_type', function (Blueprint $table) {
            $table->dropForeign(['uom_id']);
            $table->dropColumn(['capacity_value', 'uom_id']);
        });
    }
};