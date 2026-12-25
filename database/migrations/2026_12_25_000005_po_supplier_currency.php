<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Mata uang dikunci di PO, supaya mengubah data supplier tidak mengubah arti PO lama.
    public function up(): void
    {
        Schema::table('po_suppliers', fn (Blueprint $t) => $t->string('currency', 3)->default('IDR'));
        DB::table('suppliers')->orderBy('id')->each(
            fn ($s) => DB::table('po_suppliers')->where('supplier_id', $s->id)->update(['currency' => $s->currency])
        );
    }

    public function down(): void
    {
        Schema::table('po_suppliers', fn (Blueprint $t) => $t->dropColumn('currency'));
    }
};
