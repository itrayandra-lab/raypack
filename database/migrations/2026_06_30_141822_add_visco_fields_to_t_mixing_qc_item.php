<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_mixing_qc_item', function (Blueprint $table) {
            $table->decimal('rotor', 10, 2)->nullable()->after('status');
            $table->decimal('revs', 10, 2)->nullable()->after('rotor');
            $table->decimal('angle', 10, 2)->nullable()->after('revs');
            $table->decimal('visko_1', 15, 2)->nullable()->after('angle');
            $table->decimal('visko_2', 15, 2)->nullable()->after('visko_1');
            $table->decimal('visko_3', 15, 2)->nullable()->after('visko_2');
            $table->decimal('visko_avg', 15, 2)->nullable()->after('visko_3');
        });
    }

    public function down(): void
    {
        Schema::table('t_mixing_qc_item', function (Blueprint $table) {
            $table->dropColumn(['rotor', 'revs', 'angle', 'visko_1', 'visko_2', 'visko_3', 'visko_avg']);
        });
    }
};
