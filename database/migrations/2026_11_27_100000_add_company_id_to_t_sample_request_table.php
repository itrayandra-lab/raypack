<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('t_sample_request', 'company_id')) {
            return;
        }

        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->after('no_request');
            $table->index('company_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('t_sample_request', 'company_id')) {
            return;
        }

        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropColumn('company_id');
        });
    }
};
