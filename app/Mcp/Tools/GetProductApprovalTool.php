<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\ProductApproval;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_product_approval')]
#[Description('Returns one ERP product approval by ID (read-only). Requires the view product approvals permission. Includes formula, manufacture, signoffs, and attachments info.')]
#[IsReadOnly]
class GetProductApprovalTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'product_approval';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function idParameter(): string
    {
        return 'product_approval_id';
    }

    protected function requestQuery(): Builder
    {
        return ProductApproval::query()
            ->select([
                'id',
                'approval_no',
                'approval_date',
                'formula_id',
                'manufacture_id',
                'application',
                'other_notes',
                'rnd_note',
                'status',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'formula:id,formula_no,product_name,status',
                'manufacture:id,company_name',
                'creator:id,name',
                'updater:id,name',
                'signoffs:id,product_approval_id,role,sign_status,signed_name,signed_at,note',
                'attachments:id,product_approval_id,type,title,file_name,mime_type,size,order',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'approval_no' => $row->approval_no,
            'approval_date' => $row->approval_date?->format('Y-m-d'),
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'formula_product_name' => $row->formula?->product_name,
            'manufacture_id' => $row->manufacture_id,
            'manufacture_name' => $row->manufacture?->company_name,
            'application' => $row->application,
            'other_notes' => $row->other_notes,
            'rnd_note' => $row->rnd_note,
            'status' => $row->status,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'updater_name' => $row->updater?->name,
            'signoffs' => $row->signoffs->map(fn ($s) => [
                'id' => $s->id,
                'role' => $s->role,
                'sign_status' => $s->sign_status,
                'signed_name' => $s->signed_name,
                'signed_at' => $s->signed_at?->toIso8601String(),
                'note' => $s->note,
            ])->values()->all(),
            'attachments' => $row->attachments->map(fn ($a) => [
                'id' => $a->id,
                'type' => $a->type,
                'title' => $a->title,
                'file_name' => $a->file_name,
                'mime_type' => $a->mime_type,
                'size' => $a->size,
                'order' => $a->order,
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
