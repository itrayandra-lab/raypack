<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_product_histories', function (Blueprint $table) {
            $table->unsignedBigInteger('formulation_id')->nullable()->after('product_id');
            $table->foreign('formulation_id')->references('id')->on('t_formula')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('t_product_histories', function (Blueprint $table) {
            $table->dropForeign(['formulation_id']);
            $table->dropColumn('formulation_id');
        });
    }
};
