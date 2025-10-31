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
        
        Schema::create('request_samples', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->unsignedBigInteger('customer_id')->index();
            $table->unsignedBigInteger('brand_id')->nullable()->index();
            $table->string('product_name')->nullable();
            $table->string('type_of_product')->nullable();
            $table->text('product_purpose')->nullable();
            $table->text('product_application')->nullable();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->string('distribution_channel')->nullable();
            $table->date('launch_schedule')->nullable();
            $table->string('benchmark')->nullable();
            $table->decimal('target_price', 10, 2)->nullable();
            $table->text('claim')->nullable();
            $table->text('how_to_use')->nullable();
            $table->string('skin_type')->nullable();
            $table->string('formulation')->nullable();
            $table->string('active_ingredients')->nullable();
            $table->string('color')->nullable();
            $table->string('fragrance')->nullable();
            $table->string('netto')->nullable();
            $table->string('unit')->nullable();
            $table->unsignedBigInteger('primary_packaging_id')->nullable();
            $table->string('secondary_packaging_id')->nullable();
            $table->text('note')->nullable();
            $table->enum('status', ['new', 'release', 'reject', 'pending', 'cancel'])->default('new')->index();
            $table->unsignedBigInteger('created_by')->index();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('brand_id')->references('id')->on('brands')->onDelete('set null');
            $table->foreign('category_id')->references('id')->on('category_product')->onDelete('set null');
            $table->foreign('primary_packaging_id')->references('id')->on('packagings')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('cascade');

            $table->index(['customer_id', 'status']);
            $table->index(['customer_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_samples');
    }
};
