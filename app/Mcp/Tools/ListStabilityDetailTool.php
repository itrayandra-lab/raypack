<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\StabilityDetail;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_stability_details')]
#[Description('Lists ERP stability test details (read-only). Requires the view stability permission. Look up by id; filter by stability header, point type, and week.')]
#[IsReadOnly]
class ListStabilityDetailTool extends MasterDataListTool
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
        return StabilityDetail::query()
            ->select([
                'id',
                'stability_id',
                'actual_date',
                'point_type',
                'point_type_weeks',
                'week',
                'color',
                'odor',
                'texture',
                'ph_result',
                'physical_test_result',
                'temperature',
                'visual_observation_status',
                'homogeneity',
                'remarks_status',
                'remarks',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with(['stability:id,data_no,status,overall_status', 'creator:id,name', 'updater:id,name']);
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
        return 'week';
    }

    protected function orderDirection(): string
    {
        return 'asc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'stability_id', 'stability_id');
        $this->lookup->equal($query, $request, 'point_type', 'point_type');
        $this->lookup->equal($query, $request, 'week', 'week');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'stability_id' => $row->stability_id,
            'stability_data_no' => $row->stability?->data_no,
            'actual_date' => $row->actual_date?->format('Y-m-d'),
            'point_type' => $row->point_type,
            'point_type_weeks' => $row->point_type_weeks,
            'week' => $row->week,
            'color' => $row->color,
            'odor' => $row->odor,
            'texture' => $row->texture,
            'ph_result' => $row->ph_result,
            'physical_test_result' => $row->physical_test_result,
            'temperature' => $row->temperature,
            'visual_observation_status' => $row->visual_observation_status,
            'homogeneity' => $row->homogeneity,
            'remarks_status' => $row->remarks_status,
            'remarks' => $row->remarks,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'updater_name' => $row->updater?->name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'point_type' => ['column' => 'point_type'],
            'week' => ['column' => 'week'],
            'visual_observation_status' => ['column' => 'visual_observation_status'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'stability_id' => $schema->integer()
                ->description('Filter by stability header ID (from list_stability_headers).'),
            'point_type' => $schema->string()
                ->description('Filter by exact point type, for example 1 minggu.'),
            'week' => $schema->integer()
                ->description('Filter by exact observation week.'),
        ];
    }
}
