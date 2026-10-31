<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\ProductApprovalAttachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_product_approval_attachment')]
#[Description('Returns one ERP product approval attachment by ID (read-only). Requires the view product approvals permission. Attachment path is replaced with has_file flag.')]
#[IsReadOnly]
class GetProductApprovalAttachmentTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'product_approval_attachment';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function idParameter(): string
    {
        return 'product_approval_attachment_id';
    }

    protected function requestQuery(): Builder
    {
        return ProductApprovalAttachment::query()
            ->select([
                'id',
                'product_approval_id',
                'type',
                'title',
                'description',
                'file_path',
                'file_name',
                'mime_type',
                'size',
                'width',
                'height',
                'meta',
                'order',
                'created_at',
                'updated_at',
            ])
            ->with(['productApproval:id,approval_no']);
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
            'type' => $row->type,
            'title' => $row->title,
            'description' => $row->description,
            'has_file' => $row->file_path !== null,
            'file_name' => $row->file_name,
            'mime_type' => $row->mime_type,
            'size' => $row->size,
            'width' => $row->width,
            'height' => $row->height,
            'meta' => $row->meta,
            'order' => $row->order,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
