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
        // 1. Drop existing request table to recreate cleanly
        Schema::dropIfExists('t_purchase_order_requests');

        // 2. Recreate t_purchase_order_requests
        Schema::create('t_purchase_order_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_order_id');

            // Attributes from m_attribute
            $table->unsignedBigInteger('request_type')->comment('Attribute ID (TYP_REQUEST)');
            $table->unsignedBigInteger('request_status')->comment('Attribute ID (STS_REQUEST)');

            $table->text('reason')->nullable();

            $table->unsignedBigInteger('requested_by');

            // Approvers
            $table->unsignedBigInteger('reviewed_by')->nullable()->comment('General reviewer or Finance');
            $table->timestamp('reviewed_at')->nullable();

            // Optional specific approvers if needed later, but sticking to user request core first
            // "approved_by_finance", "approved_by_ppic", "approved_by_regis" as requested
            $table->unsignedBigInteger('approved_by_finance')->nullable();
            $table->timestamp('approved_at_finance')->nullable();

            $table->unsignedBigInteger('approved_by_ppic')->nullable();
            $table->timestamp('approved_at_ppic')->nullable();

            $table->unsignedBigInteger('approved_by_regis')->nullable();
            $table->timestamp('approved_at_regis')->nullable();

            $table->timestamps();

            // FKs
            $table->foreign('purchase_order_id')->references('id')->on('t_purchase_orders')->onDelete('cascade');
            $table->foreign('requested_by')->references('id')->on('users');
            $table->foreign('reviewed_by')->references('id')->on('users');
            $table->foreign('approved_by_finance')->references('id')->on('users');
            $table->foreign('approved_by_ppic')->references('id')->on('users');
            $table->foreign('approved_by_regis')->references('id')->on('users');
        });

        // 3. Modify t_purchase_orders
        Schema::table('t_purchase_orders', function (Blueprint $table) {
            // Rename status to status_order_id if possible, or drop and add
            // Since renaming might vary by DB driver support, and we want to be safe:
            // Let's try rename first. If fails, we might need dbal. 
            // Laravel 9+ supports renameColumn nicely.

            if (Schema::hasColumn('t_purchase_orders', 'status')) {
                $table->renameColumn('status', 'status_order_id');
            }
            else {
                // If status column doesn't exist (unexpected), create it
                $table->unsignedBigInteger('status_order_id')->after('po_category')->nullable();
            }

            $table->boolean('is_locked')->default(false)->after('status_order_id');
            $table->unsignedBigInteger('active_request_id')->nullable()->after('is_locked');

            $table->foreign('active_request_id')->references('id')->on('t_purchase_order_requests')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['active_request_id']);
            $table->dropColumn(['active_request_id', 'is_locked']);
            $table->renameColumn('status_order_id', 'status');
        });

        Schema::dropIfExists('t_purchase_order_requests');
    }
};
