<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `t_stability_details` MODIFY `remarks_status` TEXT NULL COMMENT 'Remarks status / kesimpulan'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `t_stability_details` MODIFY `remarks_status` VARCHAR(255) NULL COMMENT 'Remarks status'");
    }
};
