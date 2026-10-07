<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Tanda tangan surat jalan pindah ke tabel sendiri (seperti t_po_signoffs).
     * Kolom tanda tangan di t_delivery_note dihapus.
     */
    public function up(): void
    {
        Schema::create('t_delivery_note_signoffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_note_id')->constrained('t_delivery_note')->onDelete('cascade');
            $table->string('role', 20);
            $table->enum('sign_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('signed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->string('signed_name')->nullable()->comment('Nama penandatangan (snapshot / pihak eksternal)');
            $table->string('employee_no', 50)->nullable()->comment('No. karyawan (validasi QR gudang/QC)');
            $table->string('verification_code', 100)->nullable()->comment('Kode verifikasi / QR per peran');
            $table->datetime('signed_at')->nullable();
            $table->string('photo', 500)->nullable()->comment('Foto bukti (driver) / file tanda tangan basah (penerima)');
            $table->string('sign_method', 10)->nullable()->comment('Metode penerima: qr / wet');
            $table->text('note')->nullable();
            $table->smallInteger('order')->unsigned()->default(0);
            $table->timestamps();

            $table->unique(['delivery_note_id', 'role']);
            $table->index('role');
            $table->index('verification_code');
        });

        // Port data lama ke baris signoff (verification_code = uuid lama agar QR lama tetap jalan)
        $roles = [
            'pengirim' => ['uuid_col' => null, 'by' => 'admin_signed_by', 'at' => 'admin_signed_at', 'order' => 1],
            'gudang'   => ['uuid_col' => 'gudang_uuid', 'by' => 'gudang_signed_by', 'at' => 'gudang_signed_at', 'order' => 2],
            'qc'       => ['uuid_col' => 'qc_uuid', 'by' => 'qc_signed_by', 'at' => 'qc_signed_at', 'order' => 3],
            'driver'   => ['uuid_col' => 'driver_uuid', 'by' => null, 'at' => 'driver_signed_at', 'order' => 4],
            'penerima' => ['uuid_col' => 'uuid', 'by' => null, 'at' => 'receiver_signed_at', 'order' => 5],
        ];

        $now = now()->toDateTimeString();
        foreach (DB::table('t_delivery_note')->select('*')->cursor() as $d) {
            foreach ($roles as $role => $cfg) {
                $code = $cfg['uuid_col'] ? ($d->{$cfg['uuid_col']} ?? null) : null;
                if (!$code) {
                    $code = (string) Str::uuid();
                }
                $row = [
                    'delivery_note_id'  => $d->id,
                    'role'              => $role,
                    'sign_status'       => !empty($d->{$cfg['at']}) ? 'approved' : 'pending',
                    'verification_code' => $code,
                    'order'             => $cfg['order'],
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
                if ($role === 'pengirim') {
                    $row['signed_by'] = $d->admin_signed_by ?: ($d->sender_id ?: null);
                    $row['signed_at'] = $d->admin_signed_at;
                } elseif ($role === 'gudang') {
                    $row['signed_by'] = $d->gudang_signed_by;
                    $row['signed_name'] = $d->gudang_sign_name;
                    $row['employee_no'] = $d->gudang_employee_no;
                    $row['signed_at'] = $d->gudang_signed_at;
                } elseif ($role === 'qc') {
                    $row['signed_by'] = $d->qc_signed_by;
                    $row['signed_name'] = $d->qc_sign_name;
                    $row['employee_no'] = $d->qc_employee_no;
                    $row['signed_at'] = $d->qc_signed_at;
                } elseif ($role === 'driver') {
                    $row['signed_name'] = $d->driver_name;
                    $row['photo'] = $d->driver_photo;
                    $row['signed_at'] = $d->driver_signed_at;
                } else {
                    $row['signed_name'] = $d->receiver_name;
                    $row['photo'] = $d->receiver_signature;
                    $row['sign_method'] = $d->receiver_sign_method;
                    $row['signed_at'] = $d->receiver_signed_at;
                }
                DB::table('t_delivery_note_signoffs')->insert($row);
            }
        }

        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->dropColumn([
                'uuid',
                'admin_signed_by', 'admin_signed_at',
                'driver_uuid', 'driver_name', 'driver_photo', 'driver_signed_at',
                'gudang_uuid', 'gudang_signed_by', 'gudang_sign_name', 'gudang_employee_no', 'gudang_signed_at',
                'qc_uuid', 'qc_signed_by', 'qc_sign_name', 'qc_employee_no', 'qc_signed_at',
                'receiver_signature', 'receiver_signed_at', 'receiver_sign_method',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_delivery_note_signoffs');

        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->string('uuid', 36)->nullable()->unique();
            $table->unsignedBigInteger('admin_signed_by')->nullable();
            $table->dateTime('admin_signed_at')->nullable();
            $table->string('driver_uuid', 36)->nullable()->unique();
            $table->string('driver_name')->nullable();
            $table->string('driver_photo', 500)->nullable();
            $table->dateTime('driver_signed_at')->nullable();
            $table->string('gudang_uuid', 36)->nullable()->unique();
            $table->unsignedBigInteger('gudang_signed_by')->nullable();
            $table->string('gudang_sign_name')->nullable();
            $table->string('gudang_employee_no', 50)->nullable();
            $table->dateTime('gudang_signed_at')->nullable();
            $table->string('qc_uuid', 36)->nullable()->unique();
            $table->unsignedBigInteger('qc_signed_by')->nullable();
            $table->string('qc_sign_name')->nullable();
            $table->string('qc_employee_no', 50)->nullable();
            $table->dateTime('qc_signed_at')->nullable();
            $table->string('receiver_signature', 500)->nullable();
            $table->dateTime('receiver_signed_at')->nullable();
            $table->string('receiver_sign_method', 10)->nullable();
        });
    }
};
