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
        Schema::table('m_packaging_type', function (Blueprint $table) {
            // Drop old capacity columns
            $table->dropColumn(['capacity', 'capacity_value']);
            
            // Add new netto column
            $table->decimal('netto', 10, 2)->nullable()->after('supplier_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_packaging_type', function (Blueprint $table) {
            // Drop netto column
            $table->dropColumn('netto');
            
            // Restore old capacity columns
            $table->string('capacity')->nullable();
            $table->decimal('capacity_value', 10, 2)->nullable();
        });
    }
};
