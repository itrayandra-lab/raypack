<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kop_batch_records', function (Blueprint $table) {
            $table->id();
            $table->string('number', 100)->comment('Document number, e.g. Lamp.PD.144.1.R3');
            $table->date('effective_date')->comment('Date when this version becomes effective');
            $table->unsignedBigInteger('replaces_id')->nullable()->comment('Previous version ID (self-referencing)');
            $table->unsignedBigInteger('prepared_by_id')->comment('User who prepared this document');
            $table->date('prepared_at');
            $table->unsignedBigInteger('reviewed_by_id')->comment('User who reviewed this document');
            $table->date('reviewed_at');
            $table->unsignedBigInteger('approved_by_id')->comment('User who approved this document');
            $table->date('approved_at');
            $table->boolean('is_active')->default(true)->comment('Whether this is the currently active version');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('replaces_id')->references('id')->on('kop_batch_records')->onDelete('set null');
            $table->foreign('prepared_by_id')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('reviewed_by_id')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('approved_by_id')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kop_batch_records');
    }
};
