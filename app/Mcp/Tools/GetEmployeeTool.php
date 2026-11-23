<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_employee')]
#[Description('Returns one ERP employee by ID (read-only), including assigned assets/inventory. Requires the view employees permission. Sensitive fields (KTP, NPWP, BPJS, bank, signature file) are never returned.')]
#[IsReadOnly]
class GetEmployeeTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'employee';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->employees($user);
    }

    protected function idParameter(): string
    {
        return 'employee_record_id';
    }

    protected function requestQuery(): Builder
    {
        return Employee::query()
            ->select([
                'id',
                'employee_id',
                'salutation',
                'name',
                'gender',
                'division_id',
                'company_id',
                'email',
                'phone',
                'join_date',
                'end_date',
                'education',
                'status',
                'avatar',
                'signature',
            ])
            ->with([
                'division:id,division_name,code_div',
                'company:id,nama,code',
                'user:id,employee_id,name,email,is_active,last_login_at',
                'inventories',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'employee_id' => $row->employee_id,
            'name' => $row->name,
            'salutation' => $row->salutation,
            'gender' => $row->gender,
            'division' => $row->division === null ? null : [
                'id' => $row->division->id,
                'name' => $row->division->division_name,
                'code' => $row->division->code_div,
            ],
            'company' => $row->company === null ? null : [
                'id' => $row->company->id,
                'name' => $row->company->nama,
                'code' => $row->company->code,
            ],
            'email' => $row->email,
            'phone' => $row->phone,
            'join_date' => $row->join_date?->format('Y-m-d'),
            'end_date' => $row->end_date?->format('Y-m-d'),
            'education' => $row->education,
            'status' => $row->status,
            'has_avatar' => $row->avatar !== null,
            'has_signature' => $row->signature !== null,
            'user_account' => $row->user === null ? null : [
                'id' => $row->user->id,
                'name' => $row->user->name,
                'email' => $row->user->email,
                'is_active' => (bool) $row->user->is_active,
                'last_login_at' => $row->user->last_login_at?->toIso8601String(),
            ],
            'inventories' => collect($row->inventories ?? [])->map(fn ($inv) => [
                'id' => $inv->id,
                'item_name' => $inv->item_name,
                'category' => $inv->category,
                'brand' => $inv->brand,
                'model' => $inv->model,
                'serial_number' => $inv->serial_number,
                'condition' => $inv->condition,
                'has_photo' => $inv->photo !== null,
                'photo_url' => $inv->getPhotoUrlAttribute(),
                'received_date' => $inv->received_date?->format('Y-m-d'),
                'notes' => $inv->notes,
            ])->values()->all(),
        ];
    }
}
