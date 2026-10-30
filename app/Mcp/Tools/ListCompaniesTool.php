<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Company;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_companies')]
#[Description('Lists ERP companies (master data, read-only). Requires the view companies permission. Look up by id, exact name, exact code, or q prefix.')]
#[IsReadOnly]
class ListCompaniesTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'companies';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->companies($user);
    }

    protected function baseQuery(): Builder
    {
        return Company::query()->select([
            'id',
            'nama',
            'code',
            'address',
            'color',
            'npwp',
            'phone',
            'email',
            'email_delivery_note',
            'email_purchase_order',
        ]);
    }

    protected function nameColumn(): string
    {
        return 'nama';
    }

    protected function codeColumn(): ?string
    {
        return 'code';
    }

    protected function orderByColumn(): string
    {
        return 'nama';
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'name' => $row->nama,
            'code' => $row->code,
            'address' => $row->address,
            'color' => $row->color,
            'npwp' => $row->npwp,
            'phone' => $row->phone,
            'email' => $row->email,
            'email_delivery_note' => $row->email_delivery_note,
            'email_purchase_order' => $row->email_purchase_order,
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [];
    }
}
