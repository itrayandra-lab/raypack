<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\StabilityDetail;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_stability_detail')]
#[Description('Returns one ERP stability test detail by ID (read-only). Requires the view stability permission. Includes stability header, creator, and updater info.')]
#[IsReadOnly]
class GetStabilityDetailTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'stability_detail';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function idParameter(): string
    {
        return 'stability_detail_id';
    }

    protected function requestQuery(): Builder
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
}
