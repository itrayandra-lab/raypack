<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_delivery_note_item', function (Blueprint $table) {
            $table->unsignedBigInteger('uom_id')->nullable()->after('qty')->comment('Satuan qty (FK m_uom)');
            $table->foreign('uom_id')->references('id')->on('m_uom')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_delivery_note_item', function (Blueprint $table) {
            $table->dropForeign(['uom_id']);
            $table->dropColumn('uom_id');
        });
    }
};
