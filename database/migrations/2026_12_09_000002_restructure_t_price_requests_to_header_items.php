<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Item: satu request harga bisa berisi beberapa item (brief + nomor formulasi).
        Schema::create('t_price_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('price_request_id')->constrained('t_price_requests')->cascadeOnDelete();
            $table->foreignId('formula_id')->nullable()->constrained('t_formula')->nullOnDelete();
            $table->text('description');
            $table->timestamps();
        });

        // Pindahkan data lama (satu baris = satu item) sebelum kolom header dilepas.
        DB::statement(
            'INSERT INTO t_price_request_items (price_request_id, formula_id, description, created_at, updated_at)
             SELECT id, formula_id, brief, created_at, updated_at FROM t_price_requests'
        );

        Schema::table('t_price_requests', function (Blueprint $table) {
            // Nullable untuk data lama yang belum punya customer; validasi form mewajibkannya untuk data baru.
            $table->foreignId('customer_id')->nullable()->after('request_no')->constrained('m_customer');
            $table->dropForeign(['formula_id']);
            $table->dropColumn(['formula_id', 'brief']);
        });
    }

    public function down(): void
    {
        Schema::table('t_price_requests', function (Blueprint $table) {
            $table->foreignId('formula_id')->nullable()->after('request_no')->constrained('t_formula')->nullOnDelete();
            $table->text('brief')->nullable()->after('formula_id');
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');
        });

        DB::statement(
            'UPDATE t_price_requests r
             JOIN (SELECT price_request_id, MIN(id) AS first_item_id FROM t_price_request_items GROUP BY price_request_id) f ON f.price_request_id = r.id
             JOIN t_price_request_items i ON i.id = f.first_item_id
             SET r.formula_id = i.formula_id, r.brief = i.description'
        );

        Schema::dropIfExists('t_price_request_items');
    }
};
