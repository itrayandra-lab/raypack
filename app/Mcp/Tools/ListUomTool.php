<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Uom;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_uoms')]
#[Description('Lists ERP units of measure (read-only). Requires the view uoms permission. Look up by id, exact name/symbol, or q prefix.')]
#[IsReadOnly]
class ListUomTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'uoms';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->uoms($user);
    }

    protected function baseQuery(): Builder
    {
        return Uom::query()
            ->select([
                'id',
                'name',
                'symbol',
                'description',
                'created_at',
                'updated_at',
            ])
            ->withCount('productVariants');
    }

    protected function nameColumn(): string
    {
        return 'name';
    }

    protected function codeColumn(): ?string
    {
        return 'symbol';
    }

    protected function orderByColumn(): string
    {
        return 'name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        //
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'name' => $row->name,
            'symbol' => $row->symbol,
            'description' => $row->description,
            'product_variants_count' => (int) ($row->product_variants_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [];
    }
}
