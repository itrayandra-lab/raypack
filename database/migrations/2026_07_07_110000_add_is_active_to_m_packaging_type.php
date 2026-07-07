<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_packaging_type', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('type');
        });

        // Restore all soft-deleted records and set them as inactive
        DB::table('m_packaging_type')->whereNotNull('deleted_at')->update([
            'deleted_at' => null,
            'is_active' => false,
        ]);
    }

    public function down(): void
    {
        Schema::table('m_packaging_type', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
