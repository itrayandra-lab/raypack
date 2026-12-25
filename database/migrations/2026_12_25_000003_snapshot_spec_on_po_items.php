<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Spesifikasi yang disetujui customer disimpan di item PO, supaya invoice sama dengan penawarannya.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('po_customer_items', fn (Blueprint $t) => $t->text('specification')->nullable());
    }

    public function down(): void
    {
        Schema::table('po_customer_items', fn (Blueprint $t) => $t->dropColumn('specification'));
    }
};
