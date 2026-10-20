<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_event_targets', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('notification_event_id');
            $table->foreign('notification_event_id')->references('id')->on('notification_events')->cascadeOnDelete();

            $table->unsignedBigInteger('division_id');
            $table->foreign('division_id')->references('id')->on('m_division')->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['notification_event_id', 'division_id'], 'notif_event_target_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_event_targets');
    }
};
