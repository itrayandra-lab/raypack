<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\IngredientsTechnical;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_ingredient_technical')]
#[Description('Returns one ERP technical ingredient by ID (read-only). Requires the view ingredients technical permission. Includes file URLs (coa_file_url, msds_file_url, specification_file_url, halal_certificate_file_url) when files are attached.')]
#[IsReadOnly]
class GetIngredientTechnicalTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'technical ingredient';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ingredientsTechnical($user);
    }

    protected function idParameter(): string
    {
        return 'ingredient_technical_id';
    }

    protected function requestQuery(): Builder
    {
        return IngredientsTechnical::query()
            ->select([
                'id',
                'ingredient_code',
                'noi',
                'ingredient_master_id',
                'ingredient_name',
                'supplier_id',
                'appearance',
                'odor',
                'ph_range',
                'shelf_life_months',
                'halal_status',
                'halal_certification_body',
                'halal_certificate_number',
                'halal_certificate_start_date',
                'halal_certificate_expired_date',
                'halal_certificate_file_path',
                'msds_file_path',
                'coa_sample_path',
                'specification_file_path',
                'producer_country',
                'manufacturer',
                'technical_note',
                'type_stock',
                'status',
                'is_unlimited',
                'created_at',
                'updated_at',
            ])
            ->with([
                'ingredientMaster:id,name,cas_number',
                'supplier:id,prefix,supplier_name,supplier_code',
            ])
            ->withCount('breakdowns');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'ingredient_code' => $row->ingredient_code,
            'name' => $row->ingredient_name,
            'noi' => $row->noi,
            'ingredient_master' => $row->ingredientMaster === null ? null : [
                'id' => $row->ingredientMaster->id,
                'name' => $row->ingredientMaster->name,
                'cas_number' => $row->ingredientMaster->cas_number,
            ],
            'supplier' => $row->supplier === null ? null : [
                'id' => $row->supplier->id,
                'code' => $row->supplier->supplier_code,
                'name' => $row->supplier->prefix
                    ? $row->supplier->prefix.' '.$row->supplier->supplier_name
                    : $row->supplier->supplier_name,
            ],
            'appearance' => $row->appearance,
            'odor' => $row->odor,
            'ph_range' => $row->ph_range,
            'shelf_life_months' => $row->shelf_life_months !== null ? (int) $row->shelf_life_months : null,
            'halal_status' => $row->halal_status,
            'halal_certification_body' => $row->halal_certification_body,
            'halal_certificate_number' => $row->halal_certificate_number,
            'halal_certificate_start_date' => $row->halal_certificate_start_date?->format('Y-m-d'),
            'halal_certificate_expired_date' => $row->halal_certificate_expired_date?->format('Y-m-d'),
            'producer_country' => $row->producer_country,
            'manufacturer' => $row->manufacturer,
            'technical_note' => $row->technical_note,
            'type_stock' => $row->type_stock,
            'status' => $row->status,
            'is_unlimited' => (bool) $row->is_unlimited,
            'breakdowns_count' => (int) ($row->breakdowns_count ?? 0),
            'has_halal_certificate' => $row->halal_certificate_file_path !== null,
            'has_msds' => $row->msds_file_path !== null,
            'has_coa_sample' => $row->coa_sample_path !== null,
            'has_specification' => $row->specification_file_path !== null,
            'halal_certificate_file_url' => $row->halal_certificate_file_path ? Storage::disk('public')->url($row->halal_certificate_file_path) : null,
            'msds_file_url' => $row->msds_file_path ? Storage::disk('public')->url($row->msds_file_path) : null,
            'coa_sample_file_url' => $row->coa_sample_path ? Storage::disk('public')->url($row->coa_sample_path) : null,
            'specification_file_url' => $row->specification_file_path ? Storage::disk('public')->url($row->specification_file_path) : null,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
