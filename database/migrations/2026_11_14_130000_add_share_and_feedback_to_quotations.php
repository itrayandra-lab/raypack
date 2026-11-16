<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_quotations', function (Blueprint $table) {
            $table->uuid('share_token')->nullable()->unique()->after('status');
        });

        Schema::table('t_quotation_items', function (Blueprint $table) {
            $table->enum('status', ['draft', 'disetujui', 'revisi'])->default('draft')->after('sort_order');
            $table->string('feedback_name', 100)->nullable()->after('status');
            $table->text('feedback_note')->nullable()->after('feedback_name');
            $table->timestamp('feedback_at')->nullable()->after('feedback_note');
        });
    }

    public function down(): void
    {
        Schema::table('t_quotation_items', function (Blueprint $table) {
            $table->dropColumn(['status', 'feedback_name', 'feedback_note', 'feedback_at']);
        });
        Schema::table('t_quotations', function (Blueprint $table) {
            $table->dropUnique(['share_token']);
            $table->dropColumn('share_token');
        });
    }
};
