<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_penimbangan_item', function (Blueprint $table) {
            $table->dropColumn('qty_required');
        });
    }

    public function down(): void
    {
        Schema::table('t_penimbangan_item', function (Blueprint $table) {
            $table->decimal('qty_required', 15, 3)->nullable()->after('batch_no');
        });
    }
};
