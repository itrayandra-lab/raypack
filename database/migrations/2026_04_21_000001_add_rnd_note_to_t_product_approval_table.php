<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_product_approval', function (Blueprint $table) {
            $table->text('rnd_note')->nullable()->after('other_notes');
        });
    }

    public function down(): void
    {
        Schema::table('t_product_approval', function (Blueprint $table) {
            $table->dropColumn('rnd_note');
        });
    }
};
