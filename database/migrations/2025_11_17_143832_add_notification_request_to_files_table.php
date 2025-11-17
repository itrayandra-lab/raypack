<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('files', function (Blueprint $table) {
            if (Schema::hasColumn('files', 'raw_material_detail_id')) {
                $table->dropForeign(['raw_material_detail_id']);
            }
            
            $table->foreignId('raw_material_detail_id')->nullable()->change();
            $table->foreign('raw_material_detail_id')->references('id')->on('raw_material_details')->onUpdate('cascade')->onDelete('cascade');
            $table->foreignId('product_notification_request_id')
                  ->nullable()
                  ->after('raw_material_detail_id')
                  ->constrained('product_notification_requests')
                  ->onUpdate('cascade')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('files', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_notification_request_id');

            if (Schema::hasColumn('files', 'raw_material_detail_id')) {
                $table->dropForeign(['raw_material_detail_id']);
            }
            
            $table->foreignId('raw_material_detail_id')->nullable(false)->change();

            $table->foreign('raw_material_detail_id')->references('id')->on('raw_material_details')->onUpdate('cascade')->onDelete('cascade');
        });
    }
};