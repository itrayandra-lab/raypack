<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE t_sekunder_boxes MODIFY COLUMN status_gudang ENUM('draft', 'dikirim', 'diterima', 'dikeluarkan', 'dikembalikan') DEFAULT 'draft' NOT NULL");

        Schema::table('t_sekunder_boxes', function (Blueprint $table) {
            $table->timestamp('returned_at')->nullable()->after('stock_id');
            $table->text('return_reason')->nullable()->after('returned_at');
            $table->foreignId('returned_by')->nullable()->after('return_reason')->constrained('users')->nullOnDelete();
            $table->string('returned_from_status', 20)->nullable()->after('returned_by');
            $table->boolean('needs_reprint')->default(false)->after('returned_from_status');
            $table->timestamp('last_printed_at')->nullable()->after('needs_reprint');
        });
    }

    public function down(): void
    {
        DB::statement("UPDATE t_sekunder_boxes SET status_gudang = 'draft' WHERE status_gudang = 'dikembalikan'");

        Schema::table('t_sekunder_boxes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('returned_by');
            $table->dropColumn([
                'returned_at',
                'return_reason',
                'returned_from_status',
                'needs_reprint',
                'last_printed_at',
            ]);
        });

        DB::statement("ALTER TABLE t_sekunder_boxes MODIFY COLUMN status_gudang ENUM('draft', 'dikirim', 'diterima', 'dikeluarkan') DEFAULT 'draft' NOT NULL");
    }
};
