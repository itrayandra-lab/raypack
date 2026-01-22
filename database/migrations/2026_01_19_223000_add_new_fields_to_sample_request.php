<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->string('color')->nullable()->after('netto');
            $table->string('fragrance')->nullable()->after('color');
            $table->string('formulation')->nullable()->after('fragrance');
            $table->decimal('netto_value', 8, 2)->nullable()->after('formulation');
            $table->foreignId('netto_uom_id')->nullable()->constrained('m_uom')->onDelete('set null')->after('netto_value');
            $table->text('active_ingredients')->nullable()->after('netto_uom_id');
            
            // Drop old netto column
            $table->dropColumn('netto');
        });
    }

    public function down(): void
    {
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->string('netto')->nullable();
            $table->dropForeign(['netto_uom_id']);
            $table->dropColumn([
                'color',
                'fragrance', 
                'formulation',
                'netto_value',
                'netto_uom_id',
                'active_ingredients'
            ]);
        });
    }
};