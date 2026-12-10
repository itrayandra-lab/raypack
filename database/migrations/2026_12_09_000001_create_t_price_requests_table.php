<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_price_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no', 30)->unique();
            // Opsional: marketing boleh mengajukan tanpa nomor formulasi.
            $table->foreignId('formula_id')->nullable()->constrained('t_formula')->nullOnDelete();
            $table->text('brief');
            $table->string('status', 20)->default('new');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_price_requests');
    }
};
