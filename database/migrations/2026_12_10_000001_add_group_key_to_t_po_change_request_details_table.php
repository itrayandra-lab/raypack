<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('t_po_change_request_details', 'group_key')) {
            Schema::table('t_po_change_request_details', function (Blueprint $table) {
                $table->string('group_key', 100)->nullable()->after('item_id')
                    ->comment('Pengelompokan item baru (new_*) untuk scope=item baru');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('t_po_change_request_details', 'group_key')) {
            Schema::table('t_po_change_request_details', function (Blueprint $table) {
                $table->dropColumn('group_key');
            });
        }
    }
};
