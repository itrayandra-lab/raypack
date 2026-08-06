<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah status_ketersediaan dari enum NOT NULL menjadi nullable varchar
        // dan selisih_kekurangan menjadi nullable
        DB::statement("ALTER TABLE t_ppic_packaging_check_detail
            MODIFY COLUMN status_ketersediaan VARCHAR(10) NULL DEFAULT NULL,
            MODIFY COLUMN selisih_kekurangan DECIMAL(15,3) NULL DEFAULT NULL
        ");
    }

    public function down(): void
    {
        // Kembalikan ke semula (isi dulu nilai null agar tidak error)
        DB::statement("UPDATE t_ppic_packaging_check_detail SET status_ketersediaan = 'KURANG' WHERE status_ketersediaan IS NULL");
        DB::statement("UPDATE t_ppic_packaging_check_detail SET selisih_kekurangan = 0 WHERE selisih_kekurangan IS NULL");

        DB::statement("ALTER TABLE t_ppic_packaging_check_detail
            MODIFY COLUMN status_ketersediaan ENUM('CUKUP','KURANG') NOT NULL,
            MODIFY COLUMN selisih_kekurangan DECIMAL(15,3) NOT NULL DEFAULT 0
        ");
    }
};
