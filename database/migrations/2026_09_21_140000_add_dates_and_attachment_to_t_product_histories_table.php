<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_product_histories', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('notes');
            $table->date('end_date')->nullable()->after('start_date');
            $table->json('attachments')->nullable()->after('end_date');
        });
    }

    public function down(): void
    {
        Schema::table('t_product_histories', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date', 'attachments']);
        });
    }
};