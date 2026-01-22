<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_sample_acc_bpom_request', function (Blueprint $table) {
            // Remove old bpom_netto field after data migration
            $table->dropColumn('bpom_netto');
        });
    }

    public function down()
    {
        Schema::table('t_sample_acc_bpom_request', function (Blueprint $table) {
            // Add back old field if rollback needed
            $table->string('bpom_netto')->nullable()->after('bpom_product_name');
        });
    }
};