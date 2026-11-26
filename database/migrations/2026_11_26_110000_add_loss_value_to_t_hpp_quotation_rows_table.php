<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_hpp_quotation_rows', function (Blueprint $table) {
            // Nilai loss: pembagi netto pada Jumlah Netto = HPP per gram x (netto / loss_value).
            $table->decimal('loss_value', 10, 4)->default(0.9)->after('netto_ml');
        });
    }

    public function down(): void
    {
        Schema::table('t_hpp_quotation_rows', function (Blueprint $table) {
            $table->dropColumn('loss_value');
        });
    }
};
