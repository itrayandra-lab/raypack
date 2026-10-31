<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Bpom;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_bpoms')]
#[Description('Lists ERP BPOM registrations (read-only). Requires the view bpom permission. Look up by id, exact code, or q prefix; filter by brand. Includes products count.')]
#[IsReadOnly]
class ListBpomTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'bpom';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->bpom($user);
    }

    protected function baseQuery(): Builder
    {
        return Bpom::query()
            ->select([
                'id',
                'code',
                'brand_id',
                'request_date',
                'created_by',
                'created_at',
                'updated_at',
            ])
            ->with(['brand:id,brand_name,brand_code', 'creator:id:name'])
            ->withCount('products');
    }

    protected function nameColumn(): string
    {
        return 'code';
    }

    protected function codeColumn(): ?string
    {
        return 'code';
    }

    protected function orderByColumn(): string
    {
        return 'code';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'brand_id', 'brand_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'code' => $row->code,
            'brand_id' => $row->brand_id,
            'brand_name' => $row->brand?->brand_name,
            'brand_code' => $row->brand?->brand_code,
            'request_date' => $row->request_date?->format('Y-m-d'),
            'formatted_request_date' => $row->getFormattedRequestDateAttribute(),
            'created_by' => $row->created_by,
            'created_by_name' => $row->creator?->name,
            'products_count' => (int) ($row->products_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'brand' => ['column' => 'brand_id', 'label_table' => 'm_brand', 'label_column' => 'brand_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'brand_id' => $schema->integer()
                ->description('Filter by brand ID (from list_brands).'),
        ];
    }
}
