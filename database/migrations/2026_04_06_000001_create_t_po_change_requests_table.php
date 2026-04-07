<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('t_po_change_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_order_id');
            $table->enum('scope', ['header', 'item', 'mixed'])->default('header');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            // Snapshot status PO sebelum di-lock, untuk di-restore jika reject
            $table->unsignedBigInteger('status_before_lock')->nullable()
                ->comment('status_order_id sebelum PO di-lock');
            $table->unsignedBigInteger('requested_by');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reviewer_notes')->nullable();
            $table->timestamps();

            $table->foreign('purchase_order_id')->references('id')->on('t_purchase_orders')->onDelete('cascade');
            $table->foreign('requested_by')->references('id')->on('users');
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['purchase_order_id', 'status']);
        });

        Schema::create('t_po_change_request_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('change_request_id');
            $table->enum('scope', ['header', 'item'])->default('header');
            $table->unsignedBigInteger('item_id')->nullable()
                ->comment('t_purchase_orders_items.id jika scope=item');
            $table->string('field_name', 100);   // e.g. po_date, customer_id, formula_id
            $table->string('model_class', 255)->nullable(); // e.g. App\Models\PurchaseOrder
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->timestamps();

            $table->foreign('change_request_id')->references('id')
                ->on('t_po_change_requests')->onDelete('cascade');
            $table->index(['change_request_id', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_po_change_request_details');
        Schema::dropIfExists('t_po_change_requests');
    }
};
