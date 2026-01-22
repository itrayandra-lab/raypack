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
        if (!Schema::hasColumn('m_ingredients_technical', 'ingredient_code')) {
            Schema::table('m_ingredients_technical', function (Blueprint $table) {
                $table->string('ingredient_code', 10)->nullable()->after('id');
            });
        }
        
        $ingredients = \App\Models\IngredientsTechnical::whereNull('ingredient_code')->orWhere('ingredient_code', '')->get();
        $year = date('y');
        $counter = 1;
        
        foreach ($ingredients as $ingredient) {
            $ingredient->ingredient_code = 'BB' . $year . str_pad($counter, 4, '0', STR_PAD_LEFT);
            $ingredient->save();
            $counter++;
        }
        
        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->string('ingredient_code', 10)->unique()->change();
            if (Schema::hasColumn('m_ingredients_technical', 'function_id')) {
                $table->dropForeign(['function_id']);
                $table->dropColumn('function_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->dropColumn('ingredient_code');
            $table->foreignId('function_id')->after('cas_number')->constrained('m_ingredient_function');
        });
    }
};
