<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\StockCoa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_stock_coa')]
#[Description('Returns one ERP stock COA by ID (read-only). Requires the view stock permission. Includes coa_file_url for download when file is attached. Includes stock info.')]
#[IsReadOnly]
class GetStockCoaTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'stock_coa';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stocks($user);
    }

    protected function idParameter(): string
    {
        return 'stock_coa_id';
    }

    protected function requestQuery(): Builder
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
}
