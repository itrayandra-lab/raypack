<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('t_sample_acc_bpom_request', 't_bpom');
    }

    public function down(): void
    {
        Schema::rename('t_bpom', 't_sample_acc_bpom_request');
    }
};
