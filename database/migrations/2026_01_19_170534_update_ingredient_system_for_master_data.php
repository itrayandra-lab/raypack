<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('m_ingredient_function_map');
        
        Schema::create('m_ingredient_function_map', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_master_id')->constrained('m_ingredient_master')->onDelete('cascade');
            $table->foreignId('function_id')->constrained('m_ingredient_function')->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['ingredient_master_id', 'function_id'], 'ingredient_master_function_unique');
        });

        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            if (!Schema::hasColumn('m_ingredients_technical', 'ingredient_master_id')) {
                $table->unsignedBigInteger('ingredient_master_id')->nullable()->after('ingredient_code');
            }
            
            $columnsToDrop = ['inci_name', 'cas_number', 'dosage_form'];
            foreach ($columnsToDrop as $column) {
                if (Schema::hasColumn('m_ingredients_technical', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
        
        $firstMaster = \App\Models\IngredientMaster::first();
        if ($firstMaster) {
            \DB::table('m_ingredients_technical')
                ->whereNull('ingredient_master_id')
                ->update(['ingredient_master_id' => $firstMaster->id]);
                
            \DB::table('m_ingredients_technical')
                ->where('ingredient_master_id', 0)
                ->orWhere('ingredient_master_id', '<', 1)
                ->update(['ingredient_master_id' => $firstMaster->id]);
        }
        
        $invalidRecords = \DB::table('m_ingredients_technical')
            ->whereNotIn('ingredient_master_id', function($query) {
                $query->select('id')->from('m_ingredient_master');
            })
            ->count();
            
        if ($invalidRecords > 0) {
            \DB::table('m_ingredients_technical')
                ->whereNotIn('ingredient_master_id', function($query) {
                    $query->select('id')->from('m_ingredient_master');
                })
                ->update(['ingredient_master_id' => $firstMaster->id]);
        }
        
        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->foreign('ingredient_master_id')->references('id')->on('m_ingredient_master')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_ingredient_function_map', function (Blueprint $table) {
            $table->dropForeign(['ingredient_master_id']);
            $table->dropColumn('ingredient_master_id');
            $table->foreignId('ingredient_id')->after('id')->constrained('m_ingredients_technical')->onDelete('cascade');
            $table->unique(['ingredient_id', 'function_id']);
        });

        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->dropForeign(['ingredient_master_id']);
            $table->dropColumn('ingredient_master_id');
            $table->string('inci_name')->after('ingredient_name');
            $table->string('cas_number')->nullable()->after('inci_name');
            $table->enum('dosage_form', ['2 Phase', 'Padat', 'Cair', 'Cairan Kental', 'Serbuk', 'Serbuk Compact', 'Krim', 'Lotion', 'Krim Foam', 'Krim Gel', 'Gel', 'Paste', 'Clay', 'Oil'])->nullable();
        });
    }
};
