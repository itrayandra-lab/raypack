<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Bpom;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_bpom')]
#[Description('Returns one ERP BPOM registration by ID (read-only). Requires the view bpom permission. Includes brand, creator, and products info.')]
#[IsReadOnly]
class GetBpomTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'bpom';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->bpom($user);
    }

    protected function idParameter(): string
    {
        return 'bpom_id';
    }

    protected function requestQuery(): Builder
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
            ->with([
                'brand:id,brand_name,brand_code',
                'creator:id,name',
                'products:id,bpom_id,product_name,product_form,product_color',
            ]);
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
            'products' => $row->products->map(fn ($p) => [
                'id' => $p->id,
                'product_name' => $p->product_name,
                'product_form' => $p->product_form,
                'product_color' => $p->product_color,
                'formatted_netto' => $p->getFormattedNettoAttribute(),
                'formatted_packaging' => $p->getFormattedPackagingAttribute(),
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
