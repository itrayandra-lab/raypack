<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\IngredientFunction;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_ingredient_functions')]
#[Description('Lists ERP ingredient functions (read-only). Requires the view ingredient functions permission. Look up by id, exact name, exact function_code, or q prefix.')]
#[IsReadOnly]
class ListIngredientFunctionsTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'ingredient functions';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ingredientFunctions($user);
    }

    protected function baseQuery(): Builder
    {
        return IngredientFunction::query()
            ->select(['id', 'function_name', 'function_code', 'description'])
            ->withCount('ingredientMasters');
    }

    protected function nameColumn(): string
    {
        return 'function_name';
    }

    protected function codeColumn(): ?string
    {
        return 'function_code';
    }

    protected function orderByColumn(): string
    {
        return 'function_name';
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'name' => $row->function_name,
            'code' => $row->function_code,
            'description' => $row->description,
            'ingredient_masters_count' => (int) ($row->ingredient_masters_count ?? 0),
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [];
    }
}
