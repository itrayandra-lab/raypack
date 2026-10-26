<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE t_sekunder_boxes
            RENAME COLUMN sekunder_job_id TO secondary_job_id,
            RENAME COLUMN id_dus TO box_code,
            RENAME COLUMN no_batch TO batch_number,
            RENAME COLUMN nama_produk TO product_name,
            RENAME COLUMN qty_dus TO total_units,
            RENAME COLUMN qty_keluar TO outgoing_quantity,
            RENAME COLUMN no_dus TO box_number,
            RENAME COLUMN keterangan TO remarks,
            RENAME COLUMN status_qc TO qc_status,
            RENAME COLUMN status_gudang TO warehouse_status");

        DB::statement("ALTER TABLE t_sekunder_boxes
            RENAME INDEX t_sekunder_boxes_id_dus_unique TO t_sekunder_boxes_box_code_unique");

        DB::statement("ALTER TABLE t_sekunder_boxes
            ADD COLUMN packaging_type ENUM('direct', 'inner_box') NOT NULL DEFAULT 'direct' AFTER total_units,
            ADD COLUMN units_per_inner_box INT UNSIGNED NULL AFTER packaging_type,
            ADD COLUMN inner_box_quantity INT UNSIGNED NULL AFTER units_per_inner_box");

        // Data lama dianggap direct secara teknis; bukan klaim faktual komposisi lama.
        DB::table('t_sekunder_boxes')->update([
            'packaging_type' => 'direct',
            'units_per_inner_box' => null,
            'inner_box_quantity' => null,
        ]);
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE t_sekunder_boxes
            DROP COLUMN inner_box_quantity,
            DROP COLUMN units_per_inner_box,
            DROP COLUMN packaging_type");

        DB::statement("ALTER TABLE t_sekunder_boxes
            RENAME INDEX t_sekunder_boxes_box_code_unique TO t_sekunder_boxes_id_dus_unique");

        DB::statement("ALTER TABLE t_sekunder_boxes
            RENAME COLUMN secondary_job_id TO sekunder_job_id,
            RENAME COLUMN box_code TO id_dus,
            RENAME COLUMN batch_number TO no_batch,
            RENAME COLUMN product_name TO nama_produk,
            RENAME COLUMN total_units TO qty_dus,
            RENAME COLUMN outgoing_quantity TO qty_keluar,
            RENAME COLUMN box_number TO no_dus,
            RENAME COLUMN remarks TO keterangan,
            RENAME COLUMN qc_status TO status_qc,
            RENAME COLUMN warehouse_status TO status_gudang");
    }
};
