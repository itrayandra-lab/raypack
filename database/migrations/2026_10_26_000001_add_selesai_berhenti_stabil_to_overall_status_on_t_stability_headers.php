<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `t_stability_headers` MODIFY COLUMN `overall_status` ENUM('Stabil','Stabil dg Catatan','Tidak Stabil','Proses','Masih Doc Aja','Tidak Lanjut','Selesai/Berhenti Dengan Stabil') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("UPDATE `t_stability_headers` SET `overall_status` = 'Stabil' WHERE `overall_status` = 'Selesai/Berhenti Dengan Stabil'");
        DB::statement("ALTER TABLE `t_stability_headers` MODIFY COLUMN `overall_status` ENUM('Stabil','Stabil dg Catatan','Tidak Stabil','Proses','Masih Doc Aja','Tidak Lanjut') NOT NULL");
    }
};
