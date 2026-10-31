<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ProductApprovalSignoff;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_product_approval_signoffs')]
#[Description('Lists ERP product approval signoffs (read-only). Requires the view product approvals permission. Look up by id; filter by product approval, role, and sign status.')]
#[IsReadOnly]
class ListProductApprovalSignoffTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'product_approvals';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function baseQuery(): Builder
    {
        return ProductApprovalSignoff::query()
            ->select([
                'id',
                'product_approval_id',
                'role',
                'sign_status',
                'signed_by',
                'signed_name',
                'verification_code',
                'signed_at',
                'note',
                'order',
                'created_at',
                'updated_at',
            ])
            ->with([
                'productApproval:id,approval_no',
                'signedBy:id,name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'role';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'order';
    }

    protected function orderDirection(): string
    {
        return 'asc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'product_approval_id', 'product_approval_id');
        $this->lookup->equal($query, $request, 'role', 'role');
        $this->lookup->equal($query, $request, 'sign_status', 'sign_status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'product_approval_id' => $row->product_approval_id,
            'approval_no' => $row->productApproval?->approval_no,
            'role' => $row->role,
            'sign_status' => $row->sign_status,
            'signed_by' => $row->signed_by,
            'signed_name' => $row->signed_name,
            'signed_by_name' => $row->signedBy?->name,
            'verification_code' => $row->verification_code,
            'signed_at' => $row->signed_at?->toIso8601String(),
            'note' => $row->note,
            'order' => $row->order,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'role' => ['column' => 'role'],
            'sign_status' => ['column' => 'sign_status'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'product_approval_id' => $schema->integer()
                ->description('Filter by product approval ID (from list_product_approvals).'),
            'role' => $schema->string()
                ->description('Filter by exact signoff role.'),
            'sign_status' => $schema->string()
                ->description('Filter by exact sign status.'),
        ];
    }
}
