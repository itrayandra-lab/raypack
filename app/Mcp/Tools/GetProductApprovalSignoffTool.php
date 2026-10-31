<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\ProductApprovalSignoff;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_product_approval_signoff')]
#[Description('Returns one ERP product approval signoff by ID (read-only). Requires the view product approvals permission. Includes product approval and signer info.')]
#[IsReadOnly]
class GetProductApprovalSignoffTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'product_approval_signoff';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function idParameter(): string
    {
        return 'product_approval_signoff_id';
    }

    protected function requestQuery(): Builder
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
}
