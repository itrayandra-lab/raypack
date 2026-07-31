<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::rename('t_filling_kemasan', 't_filling_packaging');

        Schema::table('t_filling_packaging', function (Blueprint $table) {
            $table->integer('sisa_qty')->nullable()->after('qty');
            $table->integer('reject_qty')->nullable()->after('sisa_qty');
            $table->text('keterangan')->nullable()->after('reject_qty');
        });
    }

    public function down()
    {
        Schema::table('t_filling_packaging', function (Blueprint $table) {
            $table->dropColumn(['sisa_qty', 'reject_qty', 'keterangan']);
        });

        Schema::rename('t_filling_packaging', 't_filling_kemasan');
    }
};
