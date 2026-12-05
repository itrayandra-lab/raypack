<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_guidance', function (Blueprint $table) {
            $table->string('file_path')->nullable()->after('token');
            $table->string('file_type')->nullable()->after('file_path');
            $table->unsignedBigInteger('file_size')->nullable()->after('file_type');
        });
    }

    public function down(): void
    {
        Schema::table('t_guidance', function (Blueprint $table) {
            $table->dropColumn(['file_path', 'file_type', 'file_size']);
        });
    }
};
