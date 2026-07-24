<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kop_batch_records', function (Blueprint $table) {
            $table->enum('type', ['packaging', 'raw_material'])
                ->default('packaging')
                ->comment('Type of batch record: packaging or raw_material')
                ->after('number');
        });
    }

    public function down(): void
    {
        Schema::table('kop_batch_records', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
