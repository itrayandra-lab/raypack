<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\StabilityDetailFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_stability_detail_file')]
#[Description('Returns one ERP stability detail file by ID (read-only). Requires the view stability permission. File path is replaced with has_file flag. Includes stability header and uploader info.')]
#[IsReadOnly]
class GetStabilityDetailFileTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'stability_detail_file';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function idParameter(): string
    {
        return 'stability_detail_file_id';
    }

    protected function requestQuery(): Builder
    {
        return StabilityDetailFile::query()
            ->select([
                'id',
                'stability_header_id',
                'point_type',
                'actual_date',
                'point_type_weeks',
                'week',
                'share_token',
                'file_path',
                'file_name',
                'mime_type',
                'size',
                'meta',
                'order',
                'uploaded_by',
                'uploaded_name',
                'uploaded_ip',
                'print_visible',
                'created_at',
                'updated_at',
            ])
            ->with(['stabilityHeader:id,data_no', 'uploadedBy:id,name']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'stability_header_id' => $row->stability_header_id,
            'stability_data_no' => $row->stabilityHeader?->data_no,
            'point_type' => $row->point_type,
            'actual_date' => $row->actual_date?->format('Y-m-d'),
            'point_type_weeks' => $row->point_type_weeks,
            'week' => $row->week,
            'share_token' => $row->share_token,
            'has_file' => $row->file_path !== null,
            'file_name' => $row->file_name,
            'mime_type' => $row->mime_type,
            'size' => $row->size,
            'size_human' => $row->getSizeHumanAttribute(),
            'is_image' => $row->getIsImageAttribute(),
            'meta' => $row->meta,
            'order' => $row->order,
            'uploaded_by' => $row->uploaded_by,
            'uploaded_name' => $row->uploaded_name,
            'uploaded_display_name' => $row->getUploadedDisplayNameAttribute(),
            'print_visible' => (bool) $row->print_visible,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
