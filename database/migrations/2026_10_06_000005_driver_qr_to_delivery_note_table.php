<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Driver tanda tangan via QR seperti penerima (nama + foto opsional,
     * QR tidak berubah): pakai driver_uuid sendiri + driver_photo.
     * Kolom driver_signature (basah internal) tidak dipakai lagi.
     */
    public function up(): void
    {
        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->string('driver_uuid', 36)->nullable()->unique()->after('uuid');
            $table->string('driver_photo', 500)->nullable()->after('driver_name');
            $table->dropColumn('driver_signature');
        });

        foreach (DB::table('t_delivery_note')->whereNull('driver_uuid')->select('id')->get() as $row) {
            DB::table('t_delivery_note')->where('id', $row->id)->update(['driver_uuid' => (string) Str::uuid()]);
        }
    }

    public function down(): void
    {
        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->dropColumn(['driver_uuid', 'driver_photo']);
            $table->string('driver_signature', 500)->nullable()->after('driver_name');
        });
    }
};
