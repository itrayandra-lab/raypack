<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_packaging_type', function (Blueprint $table) {
            $table->unsignedBigInteger('material_id')->nullable()->after('package_name');
            $table->foreign('material_id')->references('id')->on('m_material')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('m_packaging_type', function (Blueprint $table) {
            $table->dropForeign(['material_id']);
            $table->dropColumn('material_id');
        });
    }
};