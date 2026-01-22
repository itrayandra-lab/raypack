<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_employee', function (Blueprint $table) {
            $table->date('join_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('m_employee', function (Blueprint $table) {
            $table->date('join_date')->nullable(false)->change();
        });
    }
};