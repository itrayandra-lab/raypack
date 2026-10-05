<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add to t_purchase_orders_items
        if (!Schema::hasColumn('t_purchase_orders_items', 'notification_applicant_company')) {
            Schema::table('t_purchase_orders_items', function (Blueprint $table) {
                $table->string('notification_applicant_company', 255)->nullable()->after('manufacture_id');
            });
        }

        // Add to t_legal_histories
        if (!Schema::hasColumn('t_legal_histories', 'notification_applicant_company')) {
            Schema::table('t_legal_histories', function (Blueprint $table) {
                $table->string('notification_applicant_company', 255)->nullable()->after('manufacture_name');
            });
        }

        // Add to m_products
        if (!Schema::hasColumn('m_products', 'notification_applicant_company')) {
            Schema::table('m_products', function (Blueprint $table) {
                $table->string('notification_applicant_company', 255)->nullable()->after('pendaftar_bpom');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('t_purchase_orders_items', 'notification_applicant_company')) {
            Schema::table('t_purchase_orders_items', function (Blueprint $table) {
                $table->dropColumn('notification_applicant_company');
            });
        }

        if (Schema::hasColumn('t_legal_histories', 'notification_applicant_company')) {
            Schema::table('t_legal_histories', function (Blueprint $table) {
                $table->dropColumn('notification_applicant_company');
            });
        }

        if (Schema::hasColumn('m_products', 'notification_applicant_company')) {
            Schema::table('m_products', function (Blueprint $table) {
                $table->dropColumn('notification_applicant_company');
            });
        }
    }
};
