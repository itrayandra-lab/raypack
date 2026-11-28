<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * t_quality_check_visco:
 * - mixing_qc_item_id -> quality_check_item_id, mixing_qc_id -> quality_check_id (induknya sudah t_quality_check*).
 * - rotor, revs, angle menjadi teks agar boleh berisi huruf/tanda (mis. "R3", "100 rpm", ">10%").
 */
return new class extends Migration
{
    private string $table = 't_quality_check_visco';

    private function foreignKeys(string $column): array
    {
        return collect(DB::select(
            'SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$this->table, $column]
        ))->pluck('name')->all();
    }

    private function dropForeignKeys(string $column): void
    {
        foreach ($this->foreignKeys($column) as $name) {
            DB::statement("ALTER TABLE {$this->table} DROP FOREIGN KEY `{$name}`");
        }
    }

    public function up(): void
    {
        if (! Schema::hasColumn($this->table, 'mixing_qc_item_id')) {
            return;
        }

        $this->dropForeignKeys('mixing_qc_item_id');
        $this->dropForeignKeys('mixing_qc_id');

        DB::statement("ALTER TABLE {$this->table} CHANGE mixing_qc_item_id quality_check_item_id BIGINT UNSIGNED NOT NULL");
        DB::statement("ALTER TABLE {$this->table} CHANGE mixing_qc_id quality_check_id BIGINT UNSIGNED NULL");

        DB::statement("ALTER TABLE {$this->table} ADD CONSTRAINT t_quality_check_visco_quality_check_item_id_foreign FOREIGN KEY (quality_check_item_id) REFERENCES t_quality_check_item (id) ON DELETE CASCADE");
        DB::statement("ALTER TABLE {$this->table} ADD CONSTRAINT t_quality_check_visco_quality_check_id_foreign FOREIGN KEY (quality_check_id) REFERENCES t_quality_check (id) ON DELETE SET NULL");

        foreach (['rotor', 'revs', 'angle'] as $col) {
            DB::statement("ALTER TABLE {$this->table} MODIFY {$col} VARCHAR(50) NULL");
            // Angka lama "4.00" -> "4", "0.30" -> "0.3"
            DB::statement("UPDATE {$this->table} SET {$col} = TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM {$col})) WHERE {$col} LIKE '%.%'");
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn($this->table, 'quality_check_item_id')) {
            return;
        }

        $this->dropForeignKeys('quality_check_item_id');
        $this->dropForeignKeys('quality_check_id');

        DB::statement("ALTER TABLE {$this->table} CHANGE quality_check_item_id mixing_qc_item_id BIGINT UNSIGNED NOT NULL");
        DB::statement("ALTER TABLE {$this->table} CHANGE quality_check_id mixing_qc_id BIGINT UNSIGNED NULL");

        DB::statement("ALTER TABLE {$this->table} ADD CONSTRAINT t_mixing_qc_visco_mixing_qc_item_id_foreign FOREIGN KEY (mixing_qc_item_id) REFERENCES t_quality_check_item (id) ON DELETE CASCADE");
        DB::statement("ALTER TABLE {$this->table} ADD CONSTRAINT t_mixing_qc_visco_mixing_qc_id_foreign FOREIGN KEY (mixing_qc_id) REFERENCES t_quality_check (id) ON DELETE SET NULL");
    }
};
