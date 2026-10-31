<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\BrandContact;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_brand_contacts')]
#[Description('Lists ERP brand contacts (read-only). Requires the view brands permission. Look up by id; filter by brand and contact.')]
#[IsReadOnly]
class ListBrandContactTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'brands';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->brands($user);
    }

    protected function baseQuery(): Builder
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

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'brand_id', 'brand_id');
        $this->lookup->equal($query, $request, 'contact_id', 'contact_id');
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

    protected function aggregateGroups(): array
    {
        return [
            'brand' => ['column' => 'brand_id', 'label_table' => 'm_brand', 'label_column' => 'brand_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'brand_id' => $schema->integer()
                ->description('Filter by brand ID (from list_brands).'),
            'contact_id' => $schema->integer()
                ->description('Filter by contact ID (from list_customer_contacts).'),
        ];
    }
}
