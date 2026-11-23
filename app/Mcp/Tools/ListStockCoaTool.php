<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\StockCoa;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_stock_coas')]
#[Description('Lists ERP stock COAs (read-only). Requires the view stock permission. Look up by id; filter by stock. Includes coa_file_url for download when file is attached.')]
#[IsReadOnly]
class ListStockCoaTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'stocks';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stocks($user);
    }

    protected function baseQuery(): Builder
    {
        return StockCoa::query()
            ->select([
                'id',
                'stock_id',
                'expired_date',
                'file_path',
                'created_by',
                'created_at',
                'updated_at',
            ])
            ->with(['stock:id,batch_number,item_type']);
    }

    protected function nameColumn(): string
    {
        return 'id';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'id';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'stock_id', 'stock_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'stock_id' => $row->stock_id,
            'stock_batch_number' => $row->stock?->batch_number,
            'expired_date' => $row->expired_date?->format('Y-m-d'),
            'has_file' => $row->file_path !== null,
            'coa_file_url' => $row->file_path ? Storage::disk('public')->url($row->file_path) : null,
            'created_by' => $row->created_by,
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
        return [
            'stock_id' => $schema->integer()
                ->description('Filter by stock ID (from list_stocks).'),
        ];
    }
}
