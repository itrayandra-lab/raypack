<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ProductApprovalAttachment;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_product_approval_attachments')]
#[Description('Lists ERP product approval attachments (read-only). Requires the view product approvals permission. Look up by id; filter by product approval and type. Attachment paths are replaced with has_file flags.')]
#[IsReadOnly]
class ListProductApprovalAttachmentTool extends MasterDataListTool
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

    protected function nameColumn(): string
    {
        return 'title';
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
        $this->lookup->equal($query, $request, 'type', 'type');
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

    protected function aggregateGroups(): array
    {
        return [
            'type' => ['column' => 'type'],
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
            'type' => $schema->string()
                ->description('Filter by exact attachment type.'),
        ];
    }
}
