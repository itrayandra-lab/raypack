<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_filling', function (Blueprint $table) {
            $table->string('mesin_filling', 255)->nullable()->after('checklist_data');
            $table->enum('metode_transfer', ['box', 'conveyor'])->nullable()->after('mesin_filling');
        });

        Schema::create('t_filling_handovers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('filling_id');
            $table->string('box_no', 100)->nullable();
            $table->dateTime('jam_kirim')->nullable();
            $table->integer('qty');
            $table->enum('status', ['menunggu_sekunder', 'diterima'])->default('menunggu_sekunder');
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('filling_id')->references('id')->on('t_filling')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_filling_handovers');

        Schema::table('t_filling', function (Blueprint $table) {
            $table->dropColumn(['mesin_filling', 'metode_transfer']);
        });
    }
};
