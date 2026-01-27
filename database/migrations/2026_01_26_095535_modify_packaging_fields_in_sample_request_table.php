<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->dropForeign(['primary_pkg_id']);
            $table->dropForeign(['secondary_pkg_id']);
            
            $table->dropColumn(['primary_pkg_id', 'secondary_pkg_id']);
            
            $table->text('primary_pkg_id')->nullable()->after('active_ingredients');
            $table->text('secondary_pkg_id')->nullable()->after('primary_pkg_id');
        });
    }

    public function down()
    {
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->dropColumn(['primary_pkg_id', 'secondary_pkg_id']);
            
            $table->foreignId('primary_pkg_id')->nullable()->constrained('m_packaging_type')->onDelete('set null')->after('active_ingredients');
            $table->foreignId('secondary_pkg_id')->nullable()->constrained('m_packaging_type')->onDelete('set null')->after('primary_pkg_id');
        });
    }
};