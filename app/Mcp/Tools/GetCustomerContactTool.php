<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Brand;
use App\Models\CustomerContact;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_customer_contact')]
#[Description('Returns one ERP CRM customer contact by ID (read-only). Requires the view customer contacts permission. Includes the customer and brands assigned to the contact.')]
#[IsReadOnly]
class GetCustomerContactTool extends MasterDataShowTool
{
    private const BRAND_LIMIT = 50;

    protected function module(): string
    {
        return 'customer contact';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->customerContacts($user);
    }

    protected function idParameter(): string
    {
        return 'customer_contact_id';
    }

    protected function requestQuery(): Builder
    {
        return CustomerContact::query()
            ->select(['id', 'customer_id', 'salutation', 'pic_name', 'position', 'phone', 'created_at', 'updated_at'])
            ->with('customer:id,greeting,nama_customer,code_cust')
            ->withCount('brands');
    }

    protected function scopeForUser(Builder $query, User $user): void
    {
        $this->lookup->applyCompanyAccess($query, $user, 'customer.salesPic.employee');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        $brands = $row->brands()
            ->select(['m_brand.id', 'm_brand.brand_name', 'm_brand.brand_code'])
            ->orderBy('m_brand.brand_name')
            ->limit(self::BRAND_LIMIT)
            ->get();

        return [
            'id' => $row->id,
            'full_name' => $row->full_name,
            'salutation' => $row->salutation,
            'pic_name' => $row->pic_name,
            'position' => $row->position,
            'phone' => $row->phone,
            'customer' => $row->customer === null ? null : [
                'id' => $row->customer->id,
                'full_name' => $row->customer->full_name,
                'code_cust' => $row->customer->code_cust,
            ],
            'brands_count' => (int) ($row->brands_count ?? 0),
            'brands' => $brands->map(fn (Brand $brand) => [
                'id' => $brand->id,
                'brand_name' => $brand->brand_name,
                'brand_code' => $brand->brand_code,
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
