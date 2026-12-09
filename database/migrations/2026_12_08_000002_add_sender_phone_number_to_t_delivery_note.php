<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('t_delivery_note', 'sender_phone_number')) {
            Schema::table('t_delivery_note', function (Blueprint $table) {
                $table->string('sender_phone_number', 30)->nullable()->after('phone_number')
                    ->comment('No telp pengirim');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('t_delivery_note', 'sender_phone_number')) {
            Schema::table('t_delivery_note', function (Blueprint $table) {
                $table->dropColumn('sender_phone_number');
            });
        }
    }
};
