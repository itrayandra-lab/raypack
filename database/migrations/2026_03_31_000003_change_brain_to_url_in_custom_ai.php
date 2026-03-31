<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_ai', function (Blueprint $table) {
            $table->string('brain', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('custom_ai', function (Blueprint $table) {
            $table->longText('brain')->nullable()->change();
        });
    }
};
