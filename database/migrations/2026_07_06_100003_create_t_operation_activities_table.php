<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_operation_activities', function (Blueprint $table) {
            $table->id();
            $table->string('context_type');
            $table->unsignedBigInteger('context_id');
            $table->string('activity');
            $table->string('status')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();

            $table->index(['context_type', 'context_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_operation_activities');
    }
};
