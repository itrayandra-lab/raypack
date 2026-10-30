<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\IngredientMaster;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_ingredient_master')]
#[Description('Returns one ERP ingredient master with its INCI functions and up to 100 INCI names by ID (read-only). Requires the view ingredient master permission.')]
#[IsReadOnly]
class GetIngredientMasterTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'ingredient master';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ingredientMasters($user);
    }

    protected function idParameter(): string
    {
        return 'ingredient_master_id';
    }

    protected function requestQuery(): Builder
    {
        return IngredientMaster::query()
            ->select(['id', 'name', 'cas_number', 'usage_percentage', 'security_statement', 'dosage_form', 'created_at', 'updated_at'])
            ->with([
                'functions:id,function_name,function_code',
                'inciMaps' => fn ($query) => $query
                    ->select('id', 'ingredient_master_id', 'inci_name', 'percentage_breakdown', 'function_id')
                    ->orderBy('inci_name')
                    ->limit(100),
            ])
            ->withCount('technicalIngredients');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'name' => $row->name,
            'cas_number' => $row->cas_number,
            'usage_percentage' => $row->usage_percentage !== null ? (float) $row->usage_percentage : null,
            'security_statement' => $row->security_statement,
            'dosage_form' => $row->dosage_form,
            'functions' => $row->functions
                ->map(fn ($function) => [
                    'id' => $function->id,
                    'name' => $function->function_name,
                    'code' => $function->function_code,
                ])
                ->values()
                ->all(),
            'inci' => $row->inciMaps
                ->map(fn ($inci) => [
                    'id' => $inci->id,
                    'inci_name' => $inci->inci_name,
                    'percentage' => $inci->percentage_breakdown !== null ? (float) $inci->percentage_breakdown : null,
                    'function_id' => $inci->function_id,
                ])
                ->values()
                ->all(),
            'technical_count' => (int) ($row->technical_ingredients_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
