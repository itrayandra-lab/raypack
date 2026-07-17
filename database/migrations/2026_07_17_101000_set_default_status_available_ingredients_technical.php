<?php

use App\Models\IngredientsTechnical;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        IngredientsTechnical::whereNull('status')->update(['status' => 'Available']);
    }

    public function down(): void
    {
        // No rollback needed
    }
};
