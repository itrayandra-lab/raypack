<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_product_histories', function (Blueprint $table) {
            $table->string('type')->nullable()->after('product_id')->comment('bpom|halal|kemenkes');
        });
    }

    public function down(): void
    {
        Schema::table('t_product_histories', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};