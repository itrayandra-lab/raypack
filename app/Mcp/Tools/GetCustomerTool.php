<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerContact;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_customer')]
#[Description('Returns one ERP CRM customer by ID (read-only). Requires the view customers permission. Includes sales PIC, addresses, contacts, and assigned brands. Bank accounts are not returned.')]
#[IsReadOnly]
class GetCustomerTool extends MasterDataShowTool
{
    private const ADDRESS_LIMIT = 25;

    private const CONTACT_LIMIT = 25;

    private const BRAND_LIMIT = 50;

    protected function module(): string
    {
        return 'customer';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->customers($user);
    }

    protected function idParameter(): string
    {
        return 'customer_id';
    }

    protected function requestQuery(): Builder
    {
        return Customer::query()
            ->select(['id', 'greeting', 'nama_customer', 'code_cust', 'address', 'phone', 'sales_pic_id', 'created_at', 'updated_at'])
            ->with([
                'salesPic:id,name',
                'salesPic.employee:id,name,company_id,division_id',
                'salesPic.employee.company:id,nama,code',
                'salesPic.employee.division:id,division_name,code_div',
            ])
            ->withCount(['contacts', 'brands', 'addresses']);
    }

    protected function scopeForUser(Builder $query, User $user): void
    {
        $this->lookup->applyCompanyAccess($query, $user, 'salesPic.employee');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        $addresses = CustomerAddress::query()
            ->select(['id', 'customer_id', 'name', 'phone_number', 'receiver_name', 'address', 'is_primary'])
            ->where('customer_id', $row->id)
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->limit(self::ADDRESS_LIMIT)
            ->get();

        $contacts = CustomerContact::query()
            ->select(['id', 'customer_id', 'salutation', 'pic_name', 'position', 'phone'])
            ->where('customer_id', $row->id)
            ->orderBy('id')
            ->limit(self::CONTACT_LIMIT)
            ->get();

        $brands = $row->brandAccess()
            ->select(['m_brand.id', 'm_brand.brand_name', 'm_brand.brand_code'])
            ->orderBy('m_brand.brand_name')
            ->limit(self::BRAND_LIMIT)
            ->get();

        return [
            'id' => $row->id,
            'full_name' => $row->full_name,
            'nama_customer' => $row->nama_customer,
            'greeting' => $row->greeting,
            'code_cust' => $row->code_cust,
            'address' => $row->address,
            'phone' => $row->phone,
            'sales_pic' => $row->salesPic === null ? null : [
                'id' => $row->salesPic->id,
                'name' => $row->salesPic->name,
                'company_name' => $row->salesPic->employee?->company?->nama,
                'company_code' => $row->salesPic->employee?->company?->code,
                'division_name' => $row->salesPic->employee?->division?->division_name,
            ],
            'contacts_count' => (int) ($row->contacts_count ?? 0),
            'brands_count' => (int) ($row->brands_count ?? 0),
            'addresses_count' => (int) ($row->addresses_count ?? 0),
            'addresses' => $addresses->map(fn (CustomerAddress $address) => [
                'id' => $address->id,
                'name' => $address->name,
                'receiver_name' => $address->receiver_name,
                'phone_number' => $address->phone_number,
                'address' => $address->address,
                'is_primary' => (bool) $address->is_primary,
            ])->values()->all(),
            'contacts' => $contacts->map(fn (CustomerContact $contact) => [
                'id' => $contact->id,
                'full_name' => $contact->full_name,
                'position' => $contact->position,
                'phone' => $contact->phone,
            ])->values()->all(),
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
