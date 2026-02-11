<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('t_sample_delivery_item', function (Blueprint $table) {
            $table->enum('status_item', ['pending', 'received', 'revision', 'cancelled'])->default('pending')->after('remark_item');
            $table->text('feedback_notes')->nullable()->after('status_item');
            $table->timestamp('feedback_date')->nullable()->after('feedback_notes');
            $table->unsignedBigInteger('feedback_by')->nullable()->after('feedback_date');
            $table->foreign('feedback_by')->references('id')->on('users')->onDelete('set null');
            $table->boolean('is_approved')->default(false)->after('feedback_by');
        });

        Schema::table('t_sample_delivery', function (Blueprint $table) {
            $table->dropForeign(['feedback_by']);
            $table->dropColumn(['feedback_notes', 'feedback_date', 'feedback_by', 'is_approved']);
        });
    }

    public function down(): void
    {
        Schema::table('t_sample_delivery', function (Blueprint $table) {
            $table->text('feedback_notes')->nullable();
            $table->timestamp('feedback_date')->nullable();
            $table->unsignedBigInteger('feedback_by')->nullable();
            $table->foreign('feedback_by')->references('id')->on('users')->onDelete('set null');
            $table->boolean('is_approved')->default(false);
        });

        Schema::table('t_sample_delivery_item', function (Blueprint $table) {
            $table->dropForeign(['feedback_by']);
            $table->dropColumn(['status_item', 'feedback_notes', 'feedback_date', 'feedback_by', 'is_approved']);
        });
    }
};
