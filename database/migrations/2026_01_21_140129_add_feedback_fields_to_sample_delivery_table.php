<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_sample_delivery', function (Blueprint $table) {
            $table->text('feedback_notes')->nullable()->after('status_delivery');
            $table->timestamp('feedback_date')->nullable()->after('feedback_notes');
            $table->unsignedBigInteger('feedback_by')->nullable()->after('feedback_date');
            
            $table->foreign('feedback_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('t_sample_delivery', function (Blueprint $table) {
            $table->dropForeign(['feedback_by']);
            $table->dropColumn(['feedback_notes', 'feedback_date', 'feedback_by']);
        });
    }
};