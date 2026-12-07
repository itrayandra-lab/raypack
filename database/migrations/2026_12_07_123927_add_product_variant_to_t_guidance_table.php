<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('t_guidance', 'product_variant')) {
            // Kolom sudah ada dari perubahan manual sebelumnya; selaraskan tipenya dengan definisi migration.
            Schema::table('t_guidance', function (Blueprint $table) {
                $table->json('product_variant')->nullable()->change();
            });

            return;
        }

        Schema::table('t_guidance', function (Blueprint $table) {
            $table->json('product_variant')->nullable()->after('signatures');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('t_guidance', 'product_variant')) {
            return;
        }

        Schema::table('t_guidance', function (Blueprint $table) {
            $table->dropColumn('product_variant');
        });
    }
};
