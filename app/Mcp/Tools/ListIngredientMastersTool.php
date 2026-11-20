<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\IngredientMaster;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_ingredient_masters')]
#[Description('Lists ERP ingredient master data (read-only). Requires the view ingredient master permission. Search by id, exact name, exact CAS number, or q prefix on name/CAS/INCI/function. Filter by function_id, dosage_form, halal_status, type_stock, status. Set include_inci=true to include INCI name breakdown and functions. Set include_technical=true to include technical ingredient details and COA/MSDS/Specification/Halal flags (file paths excluded unless requested separately).')]
#[IsReadOnly]
class ListIngredientMastersTool extends MasterDataListTool
{
    protected bool $includeInci = false;
    protected bool $includeTechnical = false;

    protected function module(): string
    {
        return 'ingredient masters';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ingredientMasters($user);
    }

    protected function baseQuery(): Builder
    {
        return IngredientMaster::query()
            ->select([
                'm_ingredient_master.id',
                'm_ingredient_master.name',
                'm_ingredient_master.cas_number',
                'm_ingredient_master.usage_percentage',
                'm_ingredient_master.dosage_form',
            ])
            ->withCount(['functions', 'inciMaps', 'technicalIngredients']);
    }

    protected function nameColumn(): string
    {
        return 'name';
    }

    protected function codeColumn(): ?string
    {
        return 'cas_number';
    }

    protected function orderByColumn(): string
    {
        return 'name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $functionId = $request->get('function_id');

        if (is_numeric($functionId)) {
            $query->whereHas('functions', fn (Builder $functions) => $functions->where('id', (int) $functionId));
        }

        $this->lookup->equal($query, $request, 'dosage_form', 'dosage_form');

        $includeInci = filter_var($request->get('include_inci'), FILTER_VALIDATE_BOOLEAN);
        $includeTechnical = filter_var($request->get('include_technical'), FILTER_VALIDATE_BOOLEAN);

        $this->includeInci = (bool) $includeInci;
        $this->includeTechnical = (bool) $includeTechnical;

        if ($this->includeInci) {
            $query->with([
                'functions:id,function_name,function_code',
                'inciMaps' => fn ($q) => $q
                    ->select('id', 'ingredient_master_id', 'inci_name', 'percentage_breakdown', 'function_id')
                    ->orderBy('inci_name')
                    ->limit(100),
            ]);
        }

        if ($this->includeTechnical) {
            $query->with([
                'technicalIngredients' => fn ($q) => $q
                    ->select([
                        'id',
                        'ingredient_code',
                        'noi',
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
                        'producer_country',
                        'manufacturer',
                        'type_stock',
                        'status',
                        'is_unlimited',
                        'halal_certificate_file_path',
                        'msds_file_path',
                        'coa_sample_path',
                        'specification_file_path',
                    ])
                    ->with('supplier:id,prefix,supplier_name,supplier_code')
                    ->limit(50),
            ]);
            $query->withCount('technicalIngredients');
        }

        $this->applyTechnicalFilters($query, $request);

        $prefix = $this->lookup->prefix($request->get('q'));

        if ($prefix !== null) {
            $query->where(function (Builder $q) use ($prefix): void {
                $q->where('m_ingredient_master.name', 'like', $prefix)
                    ->orWhere('m_ingredient_master.cas_number', 'like', $prefix);
            });

            if ($this->includeInci) {
                $query->orWhereHas('inciMaps', fn ($q) => $q->where('inci_name', 'like', $prefix));
            }

            if ($this->includeTechnical) {
                $query->orWhereHas('technicalIngredients', fn ($q) => $q->where('ingredient_name', 'like', $prefix));
            }
        }
    }

    protected function applyTechnicalFilters(Builder $query, Request $request): void
    {
        if (! $this->includeTechnical) {
            return;
        }

        $this->lookup->equal($query, $request, 'halal_status', 'halal_status');
        $this->lookup->equal($query, $request, 'type_stock', 'type_stock');
        $this->lookup->equal($query, $request, 'status', 'status');
        $this->lookup->equal($query, 'supplier_id', 'supplier_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        $base = [
            'id' => $row->id,
            'name' => $row->name,
            'cas_number' => $row->cas_number,
            'usage_percentage' => $row->usage_percentage !== null ? (float) $row->usage_percentage : null,
            'dosage_form' => $row->dosage_form,
            'functions_count' => (int) ($row->functions_count ?? 0),
            'inci_count' => (int) ($row->inci_maps_count ?? 0),
            'technical_count' => (int) ($row->technical_ingredients_count ?? 0),
        ];

        if (! $this->includeInci && ! $this->includeTechnical) {
            return $base;
        }

        $merged = $base;

        if ($this->includeInci) {
            $merged['functions'] = $row->functions
                ->map(fn ($function) => [
                    'id' => $function->id,
                    'name' => $function->function_name,
                    'code' => $function->function_code,
                ])
                ->values()
                ->all();

            $merged['inci'] = $row->inciMaps
                ->map(fn ($inci) => [
                    'id' => $inci->id,
                    'inci_name' => $inci->inci_name,
                    'percentage' => $inci->percentage_breakdown !== null ? (float) $inci->percentage_breakdown : null,
                    'function_id' => $inci->function_id,
                ])
                ->values()
                ->all();
        }

        if ($this->includeTechnical) {
            $merged['technical_ingredients'] = collect($row->technicalIngredients ?? [])->map(fn ($tech) => [
                'id' => $tech->id,
                'ingredient_code' => $tech->ingredient_code,
                'noi' => $tech->noi,
                'ingredient_name' => $tech->ingredient_name,
                'supplier_id' => $tech->supplier_id,
                'supplier_name' => $tech->supplier?->supplier_name,
                'supplier_code' => $tech->supplier?->supplier_code,
                'appearance' => $tech->appearance,
                'odor' => $tech->odor,
                'ph_range' => $tech->ph_range,
                'shelf_life_months' => $tech->shelf_life_months !== null ? (int) $tech->shelf_life_months : null,
                'halal_status' => $tech->halal_status,
                'halal_certification_body' => $tech->halal_certification_body,
                'halal_certificate_number' => $tech->halal_certificate_number,
                'halal_certificate_start_date' => $tech->halal_certificate_start_date?->format('Y-m-d'),
                'halal_certificate_expired_date' => $tech->halal_certificate_expired_date?->format('Y-m-d'),
                'producer_country' => $tech->producer_country,
                'manufacturer' => $tech->manufacturer,
                'type_stock' => $tech->type_stock,
                'status' => $tech->status,
                'is_unlimited' => (bool) $tech->is_unlimited,
                'has_coa_sample' => $tech->coa_sample_path !== null,
                'has_msds' => $tech->msds_file_path !== null,
                'has_specification' => $tech->specification_file_path !== null,
                'has_halal_certificate' => $tech->halal_certificate_file_path !== null,
            ])->values()->all();
        }

        return $merged;
    }

    protected function aggregateGroups(): array
    {
        return [
            'dosage_form' => ['column' => 'dosage_form'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'function_id' => $schema->integer()
                ->description('Filter by INCI function ID (from list_ingredient_functions).'),
            'dosage_form' => $schema->string()
                ->description('Filter by exact dosage form.'),
            'include_inci' => $schema->boolean()
                ->default(false)
                ->description('Set true to include INCI name breakdown and functions per ingredient.'),
            'include_technical' => $schema->boolean()
                ->default(false)
                ->description('Set true to include technical ingredient details and COA/MSDS/Specification/Halal flags (file paths excluded).'),
            'halal_status' => $schema->string()
                ->description('Filter by exact halal status (requires include_technical=true).'),
            'type_stock' => $schema->string()
                ->description('Filter by exact stock type (requires include_technical=true).'),
            'status' => $schema->string()
                ->description('Filter by exact item status (requires include_technical=true).'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (requires include_technical=true).'),
        ];
    }
}
