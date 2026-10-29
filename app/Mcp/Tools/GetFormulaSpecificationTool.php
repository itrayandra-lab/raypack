<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Models\FormulaSpecification;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_formula_specification')]
#[Description('Returns one formula specification by specification ID. Requires the view formula specifications permission.')]
#[IsReadOnly]
class GetFormulaSpecificationTool extends Tool
{
    public function __construct(
        private readonly GlobalAccess $access,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->access->formulaSpecifications($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->access->formulaSpecifications($user)) {
            return Response::error('You do not have permission to view formula specifications.');
        }

        $validated = $request->validate([
            'specification_id' => ['required', 'integer', 'min:1'],
        ]);

        $specification = FormulaSpecification::with([
            'formula.customer',
            'formula.formulator',
            'formula.operator',
            'formula.sampleRequest.brand',
            'packagingType',
        ])->find($validated['specification_id']);

        if (! $specification) {
            return Response::error('Formula specification not found.');
        }

        return Response::structured($this->formatSpecification($specification));
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'specification_id' => $schema->integer()
                ->required()
                ->description('The specification ID returned by list_formula_specifications.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSpecification(FormulaSpecification $specification): array
    {
        $formula = $specification->formula;

        return [
            'id' => $specification->id,
            'formula' => $formula ? [
                'id' => $formula->id,
                'formula_no' => $formula->formula_no,
                'product_name' => $formula->product_name,
                'status' => $formula->status,
                'customer_name' => $formula->customer?->full_name,
                'formulator_name' => $formula->formulator?->name,
                'operator_name' => $formula->operator?->name,
                'sample_request_no' => $formula->sampleRequest?->no_request,
                'brand_name' => $formula->sampleRequest?->brand?->brand_name,
            ] : null,
            'status' => $specification->status,
            'dev_rnd_date' => $specification->dev_rnd_date?->format('Y-m-d'),
            'color' => $specification->color,
            'form_types' => $specification->form_types,
            'odor' => $specification->odor,
            'homogeneity' => $specification->homogeneity,
            'packaging_type' => $specification->packagingType ? [
                'id' => $specification->packagingType->id,
                'package_name' => $specification->packagingType->package_name,
                'type' => $specification->packagingType->type,
            ] : null,
            'ph_standard' => $specification->ph_standard,
            'ph_result' => $specification->ph_result,
            'viscosity_standard_rotor' => $specification->viscosity_standard_rotor,
            'viscosity_result_rotor' => $specification->viscosity_result_rotor,
            'viscosity' => $specification->viscosity,
            'revs_standard' => $specification->revs_standard,
            'revs_result' => $specification->revs_result,
            'viscosity_time_standard' => $specification->viscosity_time_standard,
            'viscosity_time_result' => $specification->viscosity_time_result,
            'angle_standard' => $specification->angle_standard,
            'angle_result' => $specification->angle_result,
            'range_standard' => $specification->range_standard,
            'range_result' => $specification->range_result,
            'density_standard' => $specification->density_standard,
            'density_result' => $specification->density_result,
            'note' => $specification->note,
            'created_at' => $specification->created_at?->toIso8601String(),
            'updated_at' => $specification->updated_at?->toIso8601String(),
        ];
    }
}
