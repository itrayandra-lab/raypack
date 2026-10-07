<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_address', function (Blueprint $table) {
            $table->string('receiver_name')->nullable()->after('phone_number')->comment('Nama penerima / contact person untuk alamat ini');
        });
    }

    public function down(): void
    {
        Schema::table('m_address', function (Blueprint $table) {
            $table->dropColumn('receiver_name');
        });
    }
};
