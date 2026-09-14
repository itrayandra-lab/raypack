<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_employee', function (Blueprint $table) {
            $table->string('no_ktp')->nullable()->after('employee_id')->comment('NIK KTP');
            $table->string('npwp')->nullable()->after('no_ktp')->comment('Nomor NPWP');
            $table->string('bpjs_tk')->nullable()->after('npwp')->comment('Nomor BPJS Ketenagakerjaan');
            $table->string('bpjs_kes')->nullable()->after('bpjs_tk')->comment('Nomor BPJS Kesehatan');
            $table->string('gender', 1)->nullable()->after('name')->comment('Jenis Kelamin (L/P)');
            $table->string('religion')->nullable()->after('gender')->comment('Agama');
            $table->string('birth_place')->nullable()->after('religion')->comment('Tempat Lahir');
            $table->date('birth_date')->nullable()->after('birth_place')->comment('Tanggal Lahir');
            $table->text('address')->nullable()->after('birth_date')->comment('Alamat Lengkap');
            $table->string('education')->nullable()->after('status')->comment('Pendidikan Terakhir');
            $table->date('end_date')->nullable()->after('join_date')->comment('Tanggal Selesai Kontrak');
        });
    }

    public function down(): void
    {
        Schema::table('m_employee', function (Blueprint $table) {
            $table->dropColumn([
                'no_ktp',
                'npwp',
                'bpjs_tk',
                'bpjs_kes',
                'gender',
                'religion',
                'birth_place',
                'birth_date',
                'address',
                'education',
                'end_date'
            ]);
        });
    }
};