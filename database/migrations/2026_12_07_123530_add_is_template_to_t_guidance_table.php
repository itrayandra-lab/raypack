<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('t_guidance', 'is_template')) {
            return;
        }

        Schema::table('t_guidance', function (Blueprint $table) {
            $table->boolean('is_template')->default(false)->after('token');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('t_guidance', 'is_template')) {
            return;
        }

        Schema::table('t_guidance', function (Blueprint $table) {
            $table->dropColumn('is_template');
        });
    }
};
