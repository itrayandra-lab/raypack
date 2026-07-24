<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_sekunder_boxes', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->after('id');
        });

        DB::statement("ALTER TABLE t_sekunder_boxes MODIFY COLUMN status_gudang ENUM('draft', 'dikirim', 'diterima', 'dikeluarkan') DEFAULT 'draft' NOT NULL");

        $boxes = DB::table('t_sekunder_boxes')->whereNull('uuid')->get();
        foreach ($boxes as $box) {
            DB::table('t_sekunder_boxes')->where('id', $box->id)->update(['uuid' => (string) Str::uuid()]);
        }

        Schema::table('t_sekunder_boxes', function (Blueprint $table) {
            $table->uuid('uuid')->nullable(false)->change();
        });

        DB::statement("ALTER TABLE t_sekunder_boxes ADD UNIQUE INDEX t_sekunder_boxes_uuid_unique (uuid)");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE t_sekunder_boxes DROP INDEX t_sekunder_boxes_uuid_unique");

        DB::statement("UPDATE t_sekunder_boxes SET status_gudang = 'draft' WHERE status_gudang IN ('diterima', 'dikeluarkan')");
        DB::statement("ALTER TABLE t_sekunder_boxes MODIFY COLUMN status_gudang ENUM('draft', 'dikirim') DEFAULT 'draft' NOT NULL");

        Schema::table('t_sekunder_boxes', function (Blueprint $table) {
            $table->dropColumn('uuid');
        });
    }
};