<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Uom;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_uom')]
#[Description('Returns one ERP unit of measure by ID (read-only). Requires the view uoms permission. Includes product variants count.')]
#[IsReadOnly]
class GetUomTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'uom';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->uoms($user);
    }

    protected function idParameter(): string
    {
        return 'uom_id';
    }

    protected function requestQuery(): Builder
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
}
