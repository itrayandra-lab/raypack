<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_feedback', function (Blueprint $table) {
            $table->id();
            // formula_review: review formulasi CRP dari HPP ke RnD; quotation_item: feedback quotation dari customer/marketing.
            $table->string('type', 30);
            $table->foreignId('formula_id')->nullable()->constrained('t_formula')->nullOnDelete();
            $table->foreignId('quotation_id')->nullable()->constrained('t_quotations')->nullOnDelete();
            $table->foreignId('quotation_item_id')->nullable()->constrained('t_quotation_items')->nullOnDelete();
            // pending | accepted | revision
            $table->string('decision', 20)->default('pending');
            $table->text('note')->nullable();
            $table->string('reviewer_name', 100)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'formula_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_feedback');
    }
};
