<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Formulasi CRP dibuat tanpa No Request (sample request), jadi kolom ini harus boleh kosong.
        DB::statement('ALTER TABLE t_formula MODIFY sample_request_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        // Gagal jika sudah ada formulasi CRP tanpa No Request; isi dulu sebelum rollback.
        DB::statement('ALTER TABLE t_formula MODIFY sample_request_id BIGINT UNSIGNED NOT NULL');
    }
};
