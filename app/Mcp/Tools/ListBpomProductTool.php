<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\BpomProduct;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_bpom_products')]
#[Description('Lists ERP BPOM products (read-only). Requires the view bpom permission. Look up by id; filter by BPOM and formula. Includes netto and packaging summary.')]
#[IsReadOnly]
class ListBpomProductTool extends MasterDataListTool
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
        return BpomProduct::query()
            ->select([
                'id',
                'bpom_id',
                'formula_id',
                'product_name',
                'product_form',
                'product_color',
                'created_at',
                'updated_at',
            ])
            ->with([
                'bpom:id,code',
                'formula:id,formula_no',
            ])
            ->withCount('nettos');
    }

    protected function nameColumn(): string
    {
        return 'product_name';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'product_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'bpom_id', 'bpom_id');
        $this->lookup->equal($query, $request, 'formula_id', 'formula_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'bpom_id' => $row->bpom_id,
            'bpom_code' => $row->bpom?->code,
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'product_name' => $row->product_name,
            'product_form' => $row->product_form,
            'product_color' => $row->product_color,
            'formatted_netto' => $row->getFormattedNettoAttribute(),
            'formatted_packaging' => $row->getFormattedPackagingAttribute(),
            'nettos_count' => (int) ($row->nettos_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'bpom' => ['column' => 'bpom_id', 'label_table' => 't_bpom', 'label_column' => 'code'],
            'formula' => ['column' => 'formula_id', 'label_table' => 't_formula', 'label_column' => 'formula_no'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'bpom_id' => $schema->integer()
                ->description('Filter by BPOM ID (from list_bpoms).'),
            'formula_id' => $schema->integer()
                ->description('Filter by formula ID (from list_formulas).'),
        ];
    }
}
