<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_brand')]
#[Description('Returns one ERP CRM brand by ID (read-only). Requires the view brands permission. Includes the owning customer, assigned customers, contacts, and product count.')]
#[IsReadOnly]
class GetBrandTool extends MasterDataShowTool
{
    private const CUSTOMER_LIMIT = 50;

    private const CONTACT_LIMIT = 50;

    protected function module(): string
    {
        return 'brand';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->brands($user);
    }

    protected function idParameter(): string
    {
        return 'brand_id';
    }

    protected function requestQuery(): Builder
    {
        return Brand::query()
            ->select(['id', 'customer_id', 'brand_name', 'brand_code', 'haki_number', 'created_at', 'updated_at'])
            ->with('customer:id,greeting,nama_customer,code_cust')
            ->withCount(['customers', 'contacts']);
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
        $customers = $row->customers()
            ->select(['m_customer.id', 'm_customer.greeting', 'm_customer.nama_customer', 'm_customer.code_cust'])
            ->orderBy('m_customer.nama_customer')
            ->limit(self::CUSTOMER_LIMIT)
            ->get();

        $contacts = $row->contacts()
            ->select(['m_customer_contact.id', 'm_customer_contact.salutation', 'm_customer_contact.pic_name', 'm_customer_contact.position'])
            ->orderBy('m_customer_contact.pic_name')
            ->limit(self::CONTACT_LIMIT)
            ->get();

        $productsCount = Product::query()->where('brand_id', $row->id)->count();

        return [
            'id' => $row->id,
            'brand_name' => $row->brand_name,
            'brand_code' => $row->brand_code,
            'haki_number' => $row->haki_number,
            'customer' => $row->customer === null ? null : [
                'id' => $row->customer->id,
                'full_name' => $row->customer->full_name,
                'code_cust' => $row->customer->code_cust,
            ],
            'customers_count' => (int) ($row->customers_count ?? 0),
            'contacts_count' => (int) ($row->contacts_count ?? 0),
            'products_count' => $productsCount,
            'customers' => $customers->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'code_cust' => $customer->code_cust,
            ])->values()->all(),
            'contacts' => $contacts->map(fn (CustomerContact $contact) => [
                'id' => $contact->id,
                'full_name' => $contact->full_name,
                'position' => $contact->position,
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
