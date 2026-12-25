<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $t) {
            $t->id();
            $t->string('quote_number', 50)->unique();
            $t->foreignId('customer_id')->constrained();
            $t->date('quote_date');
            $t->date('valid_until')->nullable();
            $t->unsignedInteger('revision_number')->default(1);
            $t->foreignId('parent_quote_id')->nullable()->constrained('quotations')->nullOnDelete();
            $t->enum('status', ['DRAFT', 'SENT', 'APPROVED', 'REJECTED'])->default('DRAFT');
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('quotation_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->unsignedInteger('qty');
            $t->decimal('hpp', 15, 2);
            $t->decimal('jis_amount', 15, 2);
            $t->decimal('margin', 15, 2);
            $t->decimal('selling_price', 15, 2);
            $t->decimal('previous_price', 15, 2)->nullable();
            $t->date('previous_quote_date')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
    }
};
