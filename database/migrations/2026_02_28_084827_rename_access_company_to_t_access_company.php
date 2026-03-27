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
        // Rename table from access_company to t_access_company if source exists and target does not
        if (Schema::hasTable('access_company') && !Schema::hasTable('t_access_company')) {
            Schema::rename('access_company', 't_access_company');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rollback: rename back to access_company
        Schema::rename('t_access_company', 'access_company');
    }
};
