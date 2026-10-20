<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('notifications', 'event_key')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->string('event_key')->nullable()->after('type')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('notifications', 'event_key')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropIndex(['event_key']);
                $table->dropColumn('event_key');
            });
        }
    }
};
