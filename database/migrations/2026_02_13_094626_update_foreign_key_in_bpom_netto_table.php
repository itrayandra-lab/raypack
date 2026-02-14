<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_sample_acc_bpom_request_netto', function (Blueprint $table) {
            $table->dropForeign(['bpom_request_id']);
            
            $table->foreign('bpom_request_id')
                  ->references('id')
                  ->on('t_bpom')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('t_sample_acc_bpom_request_netto', function (Blueprint $table) {
            $table->dropForeign(['bpom_request_id']);
            
            $table->foreign('bpom_request_id')
                  ->references('id')
                  ->on('t_sample_acc_bpom_request')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
        });
    }
};
