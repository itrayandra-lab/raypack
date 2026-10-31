<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\BrandContact;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_brand_contact')]
#[Description('Returns one ERP brand contact by ID (read-only). Requires the view brands permission. Includes brand and contact info.')]
#[IsReadOnly]
class GetBrandContactTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'brand_contact';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->brands($user);
    }

    protected function idParameter(): string
    {
        return 'brand_contact_id';
    }

    protected function requestQuery(): Builder
    {
        return BrandContact::query()
            ->select([
                'id',
                'brand_id',
                'contact_id',
                'created_at',
                'updated_at',
            ])
            ->with(['brand:id,brand_name,brand_code', 'contact:id,id,nama_customer']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'brand_id' => $row->brand_id,
            'brand_name' => $row->brand?->brand_name,
            'brand_code' => $row->brand?->brand_code,
            'contact_id' => $row->contact_id,
            'contact_name' => $row->contact?->nama_customer,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
