<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        // 1. Tabel Header: t_purchase_orders
        Schema::create('t_purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number', 255);
            $table->string('order_number', 10)->nullable()->comment('Sequential number filtered by category and month');
            $table->unsignedBigInteger('po_type_id')->nullable();
            $table->enum('type', ['in', 'out'])->default('in'); // Menambahkan tipe transaksi
            $table->date('po_date');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('po_source')->nullable()->comment('Company ID');
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('po_category')->comment('Attribute ID for SLS_CATEGORY');
            $table->unsignedBigInteger('status_order_id')->comment('Attribute ID for STS_ORDER');
            $table->tinyInteger('is_locked')->default(0);
            $table->unsignedBigInteger('active_request_id')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->tinyInteger('tax_status')->default(0);
            $table->decimal('tax', 15, 2)->default(0.00);
            $table->decimal('grand_total', 15, 2)->default(0.00);
            $table->unsignedBigInteger('currency_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            // KEY / Index sesuai SQL asli
            $table->index('customer_id', 'purchase_orders_customer_id_foreign');
            $table->index('po_source', 'purchase_orders_po_source_foreign');
            $table->index('created_by', 'purchase_orders_created_by_foreign');
            $table->index('brand_id', 'purchase_orders_brand_id_foreign');
            $table->index('supplier_id', 't_purchase_orders_supplier_id_foreign');
            $table->index('po_type_id', 't_purchase_orders_po_type_id_foreign');
            $table->index('currency_id', 't_purchase_orders_currency_id_foreign');
            $table->index('active_request_id', 't_purchase_orders_active_request_id_foreign');
        });

        // 2. Tabel Items: t_purchase_orders_items (Sesuai SQL)
        Schema::create('t_purchase_orders_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_orders_id'); // Sesuai SQL: purchase_orders_id
            $table->unsignedBigInteger('product_id')->nullable();
            $table->decimal('netto', 15, 3)->nullable();
            $table->unsignedBigInteger('uom_id')->nullable();
            $table->unsignedBigInteger('formula_id')->nullable();
            $table->text('description')->nullable();
            $table->integer('qty')->default(0);
            $table->decimal('price_per_qty', 15, 2)->default(0.00);
            $table->decimal('currency_rate', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('status_notif', 100)->nullable();
            $table->string('status_verif', 100)->nullable()->comment('Status Verifikasi Formulasi');
            $table->string('na_number', 255)->nullable()->comment('NA Number for tracking notification');
            $table->timestamps();

            // Index sesuai SQL asli
            $table->index('purchase_orders_id', 'purchase_orders_items_purchase_orders_id_foreign');
            $table->index('product_id', 'purchase_orders_items_product_id_foreign');
            $table->index('uom_id', 't_purchase_orders_items_uom_id_foreign');
            $table->index('formula_id', 't_purchase_orders_items_formula_id_foreign');
        });

        // 3. Tabel Request: t_purchase_order_requests (Sesuai SQL)
        Schema::create('t_purchase_order_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_order_id');
            $table->unsignedBigInteger('request_type')->comment('Attribute ID (TYP_REQUEST)');
            $table->unsignedBigInteger('request_status')->comment('Attribute ID (STS_REQUEST)');
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('requested_by');
            $table->unsignedBigInteger('reviewed_by')->nullable()->comment('General reviewer or Finance');
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('approved_by_finance')->nullable();
            $table->timestamp('approved_at_finance')->nullable();
            $table->unsignedBigInteger('approved_by_ppic')->nullable();
            $table->timestamp('approved_at_ppic')->nullable();
            $table->unsignedBigInteger('approved_by_regis')->nullable();
            $table->timestamp('approved_at_regis')->nullable();
            $table->timestamps();

            // Index sesuai SQL asli
            $table->index('purchase_order_id', 't_purchase_order_requests_purchase_order_id_foreign');
            $table->index('requested_by', 't_purchase_order_requests_requested_by_foreign');
            $table->index('reviewed_by', 't_purchase_order_requests_reviewed_by_foreign');
            $table->index('approved_by_finance', 't_purchase_order_requests_approved_by_finance_foreign');
            $table->index('approved_by_ppic', 't_purchase_order_requests_approved_by_ppic_foreign');
            $table->index('approved_by_regis', 't_purchase_order_requests_approved_by_regis_foreign');
        });

        // 4. Foreign Key Constraints (Sesuai SQL asli)
        Schema::table('t_purchase_orders', function (Blueprint $table) {
            $table->foreign('brand_id', 'purchase_orders_brand_id_foreign')->references('id')->on('m_brand')->onDelete('set null');
            $table->foreign('created_by', 'purchase_orders_created_by_foreign')->references('id')->on('users')->onDelete('set null');
            $table->foreign('customer_id', 'purchase_orders_customer_id_foreign')->references('id')->on('m_customer')->onDelete('restrict');
            $table->foreign('po_source', 'purchase_orders_po_source_foreign')->references('id')->on('m_company')->onDelete('restrict');
            $table->foreign('active_request_id', 't_purchase_orders_active_request_id_foreign')->references('id')->on('t_purchase_order_requests')->onDelete('set null');
            $table->foreign('currency_id', 't_purchase_orders_currency_id_foreign')->references('id')->on('m_attribute');
            $table->foreign('po_type_id', 't_purchase_orders_po_type_id_foreign')->references('id')->on('m_attribute');
            $table->foreign('supplier_id', 't_purchase_orders_supplier_id_foreign')->references('id')->on('m_supplier')->onDelete('set null');
        });

        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->foreign('product_id', 'purchase_orders_items_product_id_foreign')->references('id')->on('m_products')->onDelete('restrict');
            $table->foreign('purchase_orders_id', 'purchase_orders_items_purchase_orders_id_foreign')->references('id')->on('t_purchase_orders')->onDelete('cascade');
            $table->foreign('formula_id', 't_purchase_orders_items_formula_id_foreign')->references('id')->on('t_formula')->onDelete('restrict');
            $table->foreign('uom_id', 't_purchase_orders_items_uom_id_foreign')->references('id')->on('m_uom')->onDelete('restrict');
        });

        Schema::table('t_purchase_order_requests', function (Blueprint $table) {
            $table->foreign('approved_by_finance', 't_purchase_order_requests_approved_by_finance_foreign')->references('id')->on('users');
            $table->foreign('approved_by_ppic', 't_purchase_order_requests_approved_by_ppic_foreign')->references('id')->on('users');
            $table->foreign('approved_by_regis', 't_purchase_order_requests_approved_by_regis_foreign')->references('id')->on('users');
            $table->foreign('purchase_order_id', 't_purchase_order_requests_purchase_order_id_foreign')->references('id')->on('t_purchase_orders')->onDelete('cascade');
            $table->foreign('requested_by', 't_purchase_order_requests_requested_by_foreign')->references('id')->on('users');
            $table->foreign('reviewed_by', 't_purchase_order_requests_reviewed_by_foreign')->references('id')->on('users');
        });
    }

    /**
     * Rollback migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_purchase_order_requests');
        Schema::dropIfExists('t_purchase_orders_items');
        Schema::dropIfExists('t_purchase_orders');
    }
};