<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Guidance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_guidance')]
#[Description('Returns one ERP guidance document by ID (read-only). Requires the view guidance permission. Includes brand, product, customer, creator, and updater info. Token and arrays replaced with has_* flags.')]
#[IsReadOnly]
class GetGuidanceTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'guidance';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->guidance($user);
    }

    protected function idParameter(): string
    {
        return 'guidance_id';
    }

    protected function requestQuery(): Builder
    {
        return Guidance::query()
            ->select([
                'id',
                'doc_number',
                'effective_date',
                'brand_id',
                'product_id',
                'customer_id',
                'no_bpom',
                'primary_packaging',
                'secondary_packaging',
                'marking_design',
                'additional_notes',
                'signatures',
                'token',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'brand:id,brand_name,brand_code',
                'product:id,name,sku_code',
                'customer:id,nama_customer',
                'creator:id,name',
                'updater:id,name',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'doc_number' => $row->doc_number,
            'effective_date' => $row->effective_date?->format('Y-m-d'),
            'brand_id' => $row->brand_id,
            'brand_name' => $row->brand?->brand_name,
            'brand_code' => $row->brand?->brand_code,
            'product_id' => $row->product_id,
            'product_name' => $row->product?->name,
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'no_bpom' => $row->no_bpom,
            'bpom_number' => $row->getBpomNumberAttribute(),
            'primary_packaging' => $row->primary_packaging,
            'secondary_packaging' => $row->secondary_packaging,
            'marking_design' => $row->marking_design,
            'additional_notes' => $row->additional_notes,
            'signatures' => $row->signatures,
            'has_token' => $row->token !== null,
            'share_url' => $row->getShareUrlAttribute(),
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'updater_name' => $row->updater?->name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
