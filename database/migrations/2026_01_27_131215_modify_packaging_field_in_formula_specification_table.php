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
        Schema::table('t_formula_specification', function (Blueprint $table) {
            // Drop the existing packaging column
            $table->dropColumn('packaging');
            
            // Add new packaging_type_id foreign key
            $table->foreignId('packaging_type_id')->nullable()->constrained('m_packaging_type')->onDelete('set null')->after('odor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_formula_specification', function (Blueprint $table) {
            // Drop the foreign key and column
            $table->dropForeign(['packaging_type_id']);
            $table->dropColumn('packaging_type_id');
            
            // Add back the original packaging column
            $table->string('packaging')->nullable()->comment('Kemasan')->after('odor');
        });
    }
};