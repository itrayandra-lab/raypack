<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\StabilitySignoff;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_stability_signoff')]
#[Description('Returns one ERP stability signoff by ID (read-only). Requires the view stability permission. Includes stability header and employee info.')]
#[IsReadOnly]
class GetStabilitySignoffTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'stability_signoff';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function idParameter(): string
    {
        return 'stability_signoff_id';
    }

    protected function requestQuery(): Builder
    {
        return StabilitySignoff::query()
            ->select([
                'id',
                'stability_header_id',
                'role',
                'title',
                'sign_status',
                'employee_id',
                'signed_name',
                'verification_code',
                'signed_at',
                'note',
                'order',
                'created_at',
                'updated_at',
            ])
            ->with(['header:id,data_no,status', 'employee:id,name']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'stability_header_id' => $row->stability_header_id,
            'stability_data_no' => $row->header?->data_no,
            'role' => $row->role,
            'title' => $row->title,
            'sign_status' => $row->sign_status,
            'employee_id' => $row->employee_id,
            'employee_name' => $row->employee?->name,
            'signed_name' => $row->signed_name,
            'verification_code' => $row->verification_code,
            'signed_at' => $row->signed_at?->toIso8601String(),
            'note' => $row->note,
            'order' => $row->order,
            'is_approved' => $row->isApproved(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
