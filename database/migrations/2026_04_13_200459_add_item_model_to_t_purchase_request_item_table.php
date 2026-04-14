<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_purchase_request_item', function (Blueprint $table) {
            $table->string('item_model', 100)->nullable()->after('item_type');
        });
    }

    public function down(): void
    {
        Schema::table('t_purchase_request_item', function (Blueprint $table) {
            $table->dropColumn('item_model');
        });
    }
};
