<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_purchase_request', function (Blueprint $table) {
            $table->string('stage', 50)->default('warehouse')->after('note');
        });

        Schema::table('t_purchase_request_item', function (Blueprint $table) {
            $table->enum('warehouse_status', ['Pending', 'Available', 'Unavailable'])->default('Pending')->after('item_status');
            $table->text('warehouse_note')->nullable()->after('warehouse_status');
            $table->unsignedBigInteger('warehouse_checked_by')->nullable()->after('warehouse_note');
            $table->timestamp('warehouse_checked_at')->nullable()->after('warehouse_checked_by');

            $table->foreign('warehouse_checked_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('t_purchase_request_item', function (Blueprint $table) {
            $table->dropForeign(['warehouse_checked_by']);
            $table->dropColumn(['warehouse_status', 'warehouse_note', 'warehouse_checked_by', 'warehouse_checked_at']);
        });

        Schema::table('t_purchase_request', function (Blueprint $table) {
            $table->dropColumn('stage');
        });
    }
};
