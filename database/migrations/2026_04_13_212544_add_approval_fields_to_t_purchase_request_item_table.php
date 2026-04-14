<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_purchase_request_item', function (Blueprint $table) {
            $table->enum('item_status', ['Pending', 'Approved', 'Partial', 'Rejected', 'Hold'])
                  ->default('Pending')->after('item_model');
            $table->decimal('qty_approved', 15, 4)->nullable()->after('quantity');
            $table->text('approval_note')->nullable()->after('qty_approved');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete()->after('approval_note');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('t_purchase_request_item', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['item_status', 'qty_approved', 'approval_note', 'approved_by', 'approved_at']);
        });
    }
};
