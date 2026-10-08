<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->boolean('is_innovation')->default(false)->after('request_source');
        });
    }

    public function down(): void
    {
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->dropColumn('is_innovation');
        });
    }
};
