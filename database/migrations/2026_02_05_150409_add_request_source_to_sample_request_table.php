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
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->enum('request_source', ['marketing', 'rnd'])->nullable()->after('status')->comment('Source of the request: marketing or rnd');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->dropColumn('request_source');
        });
    }
};
