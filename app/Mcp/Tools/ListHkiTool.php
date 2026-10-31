<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Hki;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_hkis')]
#[Description('Lists ERP HKI registrations (read-only). Requires the view hki permission. Look up by id; filter by customer, brand, and creation state. File paths replaced with has_* flags.')]
#[IsReadOnly]
class ListHkiTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'hki';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->hki($user);
    }

    protected function baseQuery(): Builder
    {
        return Hki::query()
            ->select([
                'id',
                'customer_id',
                'brand_id',
                'ktp_file',
                'email',
                'phone',
                'mailing_address',
                'logo_file',
                'signature_file',
                'created_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'customer:id,nama_customer,greeting',
                'brand:id,brand_name,brand_code,customer_id',
                'creator:id,name',
            ])
            ->withCount('classes');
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

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'customer_id', 'customer_id');
        $this->lookup->equal($query, $request, 'brand_id', 'brand_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'brand_id' => $row->brand_id,
            'brand_name' => $row->brand?->brand_name,
            'brand_code' => $row->brand?->brand_code,
            'email' => $row->email,
            'phone' => $row->phone,
            'mailing_address' => $row->mailing_address,
            'has_ktp_file' => $row->ktp_file !== null,
            'has_logo_file' => $row->logo_file !== null,
            'has_signature_file' => $row->signature_file !== null,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'classes_count' => (int) ($row->classes_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'customer' => ['column' => 'customer_id', 'label_table' => 'm_customer', 'label_column' => 'nama_customer'],
            'brand' => ['column' => 'brand_id', 'label_table' => 'm_brand', 'label_column' => 'brand_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'customer_id' => $schema->integer()
                ->description('Filter by customer ID (from list_customers).'),
            'brand_id' => $schema->integer()
                ->description('Filter by brand ID (from list_brands).'),
        ];
    }
}
