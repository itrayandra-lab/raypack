<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Mapping status lama ke status baru
        $statusMapping = [
            'draft' => 'draft',
            'in_progress' => 'checking', 
            'completed' => 'release',
            'approved' => 'release',
            'rejected' => 'draft' // rejected dikembalikan ke draft untuk diperbaiki
        ];

        // Update data yang ada sesuai mapping
        foreach ($statusMapping as $oldStatus => $newStatus) {
            DB::table('t_formula')
                ->where('status', $oldStatus)
                ->update(['status' => $newStatus]);
        }

        // Ubah enum field status
        Schema::table('t_formula', function (Blueprint $table) {
            $table->enum('status', ['draft', 'checking', 'release', 'update'])->default('draft')->change();
        });
    }

    public function down()
    {
        // Mapping status baru ke status lama untuk rollback
        $statusMapping = [
            'draft' => 'draft',
            'checking' => 'in_progress',
            'release' => 'completed', 
            'update' => 'in_progress'
        ];

        // Update data sesuai mapping rollback
        foreach ($statusMapping as $newStatus => $oldStatus) {
            DB::table('t_formula')
                ->where('status', $newStatus)
                ->update(['status' => $oldStatus]);
        }

        // Kembalikan enum field status ke yang lama
        Schema::table('t_formula', function (Blueprint $table) {
            $table->enum('status', ['draft', 'in_progress', 'completed', 'approved', 'rejected'])->default('draft')->change();
        });
    }
};