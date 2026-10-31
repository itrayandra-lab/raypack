<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\StabilityDetailFile;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_stability_detail_files')]
#[Description('Lists ERP stability detail files (read-only). Requires the view stability permission. Look up by id; filter by stability header, point type, and week. File paths are replaced with has_file flags.')]
#[IsReadOnly]
class ListStabilityDetailFileTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'stability';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function baseQuery(): Builder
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

    protected function nameColumn(): string
    {
        return 'file_name';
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
        $this->lookup->equal($query, $request, 'stability_header_id', 'stability_header_id');
        $this->lookup->equal($query, $request, 'point_type', 'point_type');
        $this->lookup->equal($query, $request, 'week', 'week');

        $printVisible = filter_var($request->get('print_visible'), FILTER_VALIDATE_BOOLEAN);
        if ($printVisible !== false) {
            $query->where('print_visible', $printVisible);
        }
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

    protected function aggregateGroups(): array
    {
        return [
            'point_type' => ['column' => 'point_type'],
            'print_visible' => ['column' => 'print_visible'],
            'mime_type' => ['column' => 'mime_type'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'stability_header_id' => $schema->integer()
                ->description('Filter by stability header ID (from list_stability_headers).'),
            'point_type' => $schema->string()
                ->description('Filter by exact point type.'),
            'week' => $schema->integer()
                ->description('Filter by exact observation week.'),
            'print_visible' => $schema->boolean()
                ->description('Filter by print visible flag.'),
        ];
    }
}
