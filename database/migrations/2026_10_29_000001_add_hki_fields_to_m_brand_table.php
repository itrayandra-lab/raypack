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
        Schema::table('m_brand', function (Blueprint $table) {
            $table->string('hki_attachment')->nullable()->after('haki_number')
                ->comment('Lampiran dokumen HKI');
            $table->date('hki_start_date')->nullable()->after('hki_attachment')
                ->comment('Tanggal mulai HKI');
            $table->date('hki_expired_date')->nullable()->after('hki_start_date')
                ->comment('Tanggal berakhir HKI');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_brand', function (Blueprint $table) {
            $table->dropColumn([
                'hki_attachment',
                'hki_start_date',
                'hki_expired_date',
            ]);
        });
    }
};
