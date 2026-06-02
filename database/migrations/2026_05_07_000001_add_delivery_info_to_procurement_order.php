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
        Schema::table('t_procurement_order', function (Blueprint $table) {
            // Info pengiriman/penerimaan
            $table->date('received_date')->nullable()->after('status');
            $table->string('delivery_note', 100)->nullable()->after('received_date');
            $table->string('sender_name')->nullable()->after('delivery_note');
            $table->string('delivery_attachment')->nullable()->after('sender_name');
            $table->text('delivery_notes')->nullable()->after('delivery_attachment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_procurement_order', function (Blueprint $table) {
            $table->dropColumn([
                'received_date',
                'delivery_note',
                'sender_name',
                'delivery_attachment',
                'delivery_notes'
            ]);
        });
    }
};
