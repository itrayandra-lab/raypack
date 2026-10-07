<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Tanda tangan & QR code surat jalan:
     * Admin (pembuat), Gudang (pengeluar barang), QC (validasi),
     * Driver (basah), Penerima (basah / QR via sharelink UUID tanpa login).
     */
    public function up(): void
    {
        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->string('uuid', 36)->nullable()->unique()->after('sj_no');
            $table->unsignedBigInteger('admin_signed_by')->nullable()->after('sender_id');
            $table->dateTime('admin_signed_at')->nullable()->after('admin_signed_by');
            $table->unsignedBigInteger('gudang_signed_by')->nullable()->after('admin_signed_at');
            $table->dateTime('gudang_signed_at')->nullable()->after('gudang_signed_by');
            $table->unsignedBigInteger('qc_signed_by')->nullable()->after('gudang_signed_at');
            $table->dateTime('qc_signed_at')->nullable()->after('qc_signed_by');
            $table->string('driver_name')->nullable()->after('qc_signed_at');
            $table->string('driver_signature', 500)->nullable()->after('driver_name');
            $table->dateTime('driver_signed_at')->nullable()->after('driver_signature');
            $table->string('receiver_signature', 500)->nullable()->after('receiver_name');
            $table->dateTime('receiver_signed_at')->nullable()->after('receiver_signature');
            $table->string('receiver_sign_method', 10)->nullable()->after('receiver_signed_at');
        });

        // Isi uuid untuk data lama yang belum punya
        foreach (DB::table('t_delivery_note')->whereNull('uuid')->select('id')->get() as $row) {
            DB::table('t_delivery_note')->where('id', $row->id)->update(['uuid' => (string) Str::uuid()]);
        }
    }

    public function down(): void
    {
        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->dropColumn([
                'uuid',
                'admin_signed_by', 'admin_signed_at',
                'gudang_signed_by', 'gudang_signed_at',
                'qc_signed_by', 'qc_signed_at',
                'driver_name', 'driver_signature', 'driver_signed_at',
                'receiver_signature', 'receiver_signed_at', 'receiver_sign_method',
            ]);
        });
    }
};
