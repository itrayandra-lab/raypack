<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('t_filling_qc_check_item');
        Schema::dropIfExists('t_filling_qc_check');

        Schema::table('t_filling_qc', function (Blueprint $table) {
            $table->integer('qc_round')->default(1)->after('filling_id');
            $table->text('checklist_data')->nullable()->after('catatan');
        });

        DB::statement("ALTER TABLE t_filling_qc MODIFY COLUMN status ENUM('draft','sesuai','tidak_sesuai','diterima','revisi','ditolak') NOT NULL DEFAULT 'draft'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE t_filling_qc MODIFY COLUMN status ENUM('draft','sesuai','tidak_sesuai') NOT NULL DEFAULT 'draft'");

        Schema::table('t_filling_qc', function (Blueprint $table) {
            $table->dropColumn(['qc_round', 'checklist_data']);
        });

        Schema::create('t_filling_qc_check', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filling_id')->constrained('t_filling')->cascadeOnDelete();
            $table->integer('qc_round')->default(1);
            $table->string('qc_no')->nullable();
            $table->foreignId('checker_id')->nullable()->constrained('users');
            $table->text('catatan')->nullable();
            $table->enum('status', ['draft', 'diterima', 'revisi', 'ditolak'])->default('draft');
            $table->dateTime('checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('t_filling_qc_check_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filling_qc_check_id')->constrained('t_filling_qc_check')->cascadeOnDelete();
            $table->string('point_pengecekan');
            $table->string('standar')->nullable();
            $table->string('hasil')->nullable();
            $table->enum('status', ['sesuai', 'tidak_sesuai'])->nullable();
            $table->timestamps();
        });
    }
};
