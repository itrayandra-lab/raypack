<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_quotations', function (Blueprint $table) {
            $table->id();
            $table->string('quotation_no', 30);
            $table->unsignedInteger('revision_no')->default(1);
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->enum('status', ['draft', 'approved'])->default('draft');
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['quotation_no', 'revision_no']);
            $table->foreign('customer_id')->references('id')->on('m_customer')->nullOnDelete();
        });

        Schema::create('t_quotation_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('quotation_id');
            $table->unsignedBigInteger('hpp_calculation_id');
            $table->string('item_code', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['quotation_id', 'hpp_calculation_id']);
            $table->foreign('quotation_id')->references('id')->on('t_quotations')->cascadeOnDelete();
            $table->foreign('hpp_calculation_id')->references('id')->on('t_hpp_calculations')->restrictOnDelete();
        });

        Schema::table('t_hpp_calculations', function (Blueprint $table) {
            $table->string('hpp_no', 20)->nullable()->unique()->after('id');
            $table->boolean('is_locked')->default(false)->after('status');
            $table->timestamp('locked_at')->nullable()->after('is_locked');
        });
    }

    public function down(): void
    {
        Schema::table('t_hpp_calculations', function (Blueprint $table) {
            $table->dropUnique(['hpp_no']);
            $table->dropColumn(['hpp_no', 'is_locked', 'locked_at']);
        });
        Schema::dropIfExists('t_quotation_items');
        Schema::dropIfExists('t_quotations');
    }
};
