<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_suppliers')]
#[Description('Lists ERP suppliers (master data, read-only). Requires the view suppliers permission. Search by id, exact name, exact supplier_code, exact address, exact phone, exact email, or q prefix on name/code. Filter by status, supplier_type_id, address, phone, email. Bank accounts are not returned.')]
#[IsReadOnly]
class ListSuppliersTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'suppliers';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->suppliers($user);
    }

    protected function baseQuery(): Builder
    {
        return Supplier::query()
            ->select([
                'id',
                'supplier_code',
                'prefix',
                'supplier_name',
                'supplier_type_id',
                'address',
                'phone',
                'email',
                'contact_person',
                'status',
            ])
            ->with('type:id,name');
    }

    protected function nameColumn(): string
    {
        return 'supplier_name';
    }

    protected function codeColumn(): ?string
    {
        return 'supplier_code';
    }

    protected function orderByColumn(): string
    {
        return 'supplier_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'status', 'status');
        $this->lookup->equal($query, $request, 'supplier_type_id', 'supplier_type_id');

        $address = $this->lookup->text($request->get('address'));
        if ($address !== null) {
            $query->where('m_supplier.address', $address);
        }

        $phone = $this->lookup->text($request->get('phone'));
        if ($phone !== null) {
            $query->where('m_supplier.phone', $phone);
        }

        $email = $this->lookup->text($request->get('email'));
        if ($email !== null) {
            $query->where('m_supplier.email', $email);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'supplier_code' => $row->supplier_code,
            'name' => $row->supplier_name,
            'prefix' => $row->prefix,
            'full_name' => $row->prefix ? $row->prefix.' '.$row->supplier_name : $row->supplier_name,
            'type_id' => $row->supplier_type_id,
            'type_name' => $row->type?->name,
            'address' => $row->address,
            'phone' => $row->phone,
            'email' => $row->email,
            'contact_person' => $row->contact_person,
            'status' => $row->status,
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
            'type' => ['column' => 'supplier_type_id', 'label_table' => 'm_attribute', 'label_column' => 'name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()
                ->description('Filter by exact supplier status.'),
            'supplier_type_id' => $schema->integer()
                ->description('Filter by supplier type ID (m_attribute).'),
            'address' => $schema->string()
                ->description('Exact address match.'),
            'phone' => $schema->string()
                ->description('Exact phone number match.'),
            'email' => $schema->string()
                ->description('Exact email match.'),
        ];
    }
}
