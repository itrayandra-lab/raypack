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
        Schema::table('m_ingredient_master', function (Blueprint $table) {
            // Change dosage_form from ENUM to VARCHAR
            $table->string('dosage_form', 255)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_ingredient_master', function (Blueprint $table) {
            // Revert back to ENUM
            $table->enum('dosage_form', [
                '2 Phase',
                'Padat',
                'Cair',
                'Cairan Kental',
                'Serbuk',
                'Serbuk Compact',
                'Krim',
                'Lotion',
                'Krim Foam',
                'Krim Gel',
                'Gel',
                'Paste',
                'Clay',
                'Oil'
            ])->nullable()->change();
        });
    }
};
