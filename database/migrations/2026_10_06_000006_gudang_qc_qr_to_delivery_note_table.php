<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * QR masing-masing untuk Gudang & QC (seperti driver/penerima).
     * Validasi nama + no karyawan (m_employee); snapshot disimpan
     * untuk audit. QR tidak berubah setelah ditandatangani.
     */
    public function up(): void
    {
        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->string('gudang_uuid', 36)->nullable()->unique()->after('driver_uuid');
            $table->string('qc_uuid', 36)->nullable()->unique()->after('gudang_uuid');
            $table->string('gudang_sign_name')->nullable()->after('gudang_signed_by');
            $table->string('gudang_employee_no', 50)->nullable()->after('gudang_sign_name');
            $table->string('qc_sign_name')->nullable()->after('qc_signed_by');
            $table->string('qc_employee_no', 50)->nullable()->after('qc_sign_name');
        });

        foreach (DB::table('t_delivery_note')->select('id')->get() as $row) {
            DB::table('t_delivery_note')->where('id', $row->id)->update([
                'gudang_uuid' => (string) Str::uuid(),
                'qc_uuid'     => (string) Str::uuid(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->dropColumn([
                'gudang_uuid', 'qc_uuid',
                'gudang_sign_name', 'gudang_employee_no',
                'qc_sign_name', 'qc_employee_no',
            ]);
        });
    }
};
