<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_legal_histories', function (Blueprint $table) {
            $table->date('bpom_start_date')->nullable()->after('notification_applicant_company');
            $table->date('bpom_end_date')->nullable()->after('bpom_start_date');
            $table->string('bpom_attachment')->nullable()->after('bpom_end_date');

            $table->date('halal_start_date')->nullable()->after('bpom_attachment');
            $table->date('halal_end_date')->nullable()->after('halal_start_date');
            $table->string('halal_attachment')->nullable()->after('halal_end_date');

            $table->date('kemenkes_start_date')->nullable()->after('halal_attachment');
            $table->date('kemenkes_end_date')->nullable()->after('kemenkes_start_date');
            $table->string('kemenkes_attachment')->nullable()->after('kemenkes_end_date');
        });
    }

    public function down(): void
    {
        Schema::table('t_legal_histories', function (Blueprint $table) {
            $table->dropColumn([
                'bpom_start_date', 'bpom_end_date', 'bpom_attachment',
                'halal_start_date', 'halal_end_date', 'halal_attachment',
                'kemenkes_start_date', 'kemenkes_end_date', 'kemenkes_attachment',
            ]);
        });
    }
};