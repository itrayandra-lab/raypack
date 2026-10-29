<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\FormulaListQuery;
use App\Mcp\Global\GlobalAccess;
use App\Models\Formula;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_formula')]
#[Description('Returns one ERP RND formula with composition, plus procedures when the user has the view procedures permission. The formula must be visible to the authenticated user under the same status permissions as the Formula Datatable, with Monitoring RND access as an alternative.')]
#[IsReadOnly]
class GetFormulaTool extends Tool
{
    public function __construct(
        private readonly FormulaListQuery $formulaListQuery,
        private readonly GlobalAccess $access,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null
            && $this->formulaListQuery->accessMode($user) !== null
            && $this->formulaListQuery->allowedStatuses($user) !== [];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user) {
            return Response::error('Unauthenticated.');
        }

        if ($this->formulaListQuery->accessMode($user) === null) {
            return Response::error('You do not have permission to view formulas.');
        }

        $allowedStatuses = $this->formulaListQuery->allowedStatuses($user);

        if ($allowedStatuses === []) {
            return Response::error('You do not have permission to view formulas with any status.');
        }

        $validated = $request->validate([
            'formula_id' => ['required', 'integer', 'min:1'],
        ]);

        $canViewProcedures = $this->access->procedures($user);

        $relations = [
            'sampleRequest.brand',
            'customer',
            'sales',
            'formulator',
            'operator',
            'creator',
            'updater',
            'details.ingredientMaster',
            'details.function',
        ];

        if ($canViewProcedures) {
            $relations[] = 'procedures';
        }

        $formula = Formula::with($relations)->find($validated['formula_id']);

        if (! $formula || ! in_array($formula->status, $allowedStatuses, true)) {
            return Response::error('Formula not found or not accessible.');
        }

        return Response::structured($this->formatFormula($formula, $canViewProcedures));
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'formula_id' => $schema->integer()
                ->required()
                ->description('The formula ID returned by list_formulas.'),
        ];
    }

    private function formatFormula(Formula $formula, bool $includeProcedures): array
    {
        $details = $formula->details->sortBy('phase')->values();

        return [
            'id' => $formula->id,
            'formula_no' => $formula->formula_no,
            'is_innovation' => (bool) $formula->is_innovation,
            'trial_no' => $formula->trial_no,
            'sequence_no' => $formula->sequence_no,
            'trial_date' => $formula->trial_date?->format('Y-m-d'),
            'product_name' => $formula->product_name,
            'netto' => $formula->netto !== null ? (float) $formula->netto : null,
            'unit' => $formula->unit,
            'total_percentage' => $formula->total_percentage !== null ? (float) $formula->total_percentage : null,
            'total_quantity_weighted' => (float) $details->sum('quantity_weighted'),
            'status' => $formula->status,
            'status_label' => $formula->status_label,
            'status_color' => $formula->status_color,
            'notes' => $formula->notes,
            'sample_request' => $formula->sampleRequest ? [
                'id' => $formula->sampleRequest->id,
                'no_request' => $formula->sampleRequest->no_request,
                'product_name' => $formula->sampleRequest->product_name,
                'type_request' => $formula->sampleRequest->type_request,
                'status' => $formula->sampleRequest->status,
                'brand' => $formula->sampleRequest->brand ? [
                    'id' => $formula->sampleRequest->brand->id,
                    'brand_name' => $formula->sampleRequest->brand->brand_name,
                ] : null,
            ] : null,
            'customer' => $formula->customer ? [
                'id' => $formula->customer->id,
                'nama_customer' => $formula->customer->nama_customer,
                'full_name' => $formula->customer->full_name,
                'code_cust' => $formula->customer->code_cust,
            ] : null,
            'sales_company' => $formula->sales ? [
                'id' => $formula->sales->id,
                'nama' => $formula->sales->nama,
                'code' => $formula->sales->code,
            ] : null,
            'formulator' => $formula->formulator ? [
                'id' => $formula->formulator->id,
                'name' => $formula->formulator->name,
            ] : null,
            'operator' => $formula->operator ? [
                'id' => $formula->operator->id,
                'name' => $formula->operator->name,
            ] : null,
            'creator' => $formula->creator ? [
                'id' => $formula->creator->id,
                'name' => $formula->creator->name,
            ] : null,
            'updater' => $formula->updater ? [
                'id' => $formula->updater->id,
                'name' => $formula->updater->name,
            ] : null,
            'details' => $details->map(fn ($detail, int $index) => [
                'no' => $index + 1,
                'id' => $detail->id,
                'phase' => $detail->phase,
                'ingredient_master_id' => $detail->ingredient_master_id,
                'ingredient_name' => $detail->ingredientMaster?->name,
                'function_id' => $detail->function_id,
                'function_name' => $detail->function?->function_name,
                'percentage' => $detail->percentage !== null ? (float) $detail->percentage : null,
                'quantity_weighted' => $detail->quantity_weighted !== null ? (float) $detail->quantity_weighted : null,
                'note_change' => $detail->note_change,
            ])->all(),
            'procedures' => $includeProcedures ? $formula->procedures->map(fn ($procedure) => [
                'id' => $procedure->id,
                'phase' => $procedure->phase,
                'step_no' => $procedure->step_no,
                'description' => $procedure->description,
            ])->all() : null,
            'procedures_restricted' => ! $includeProcedures,
            'created_at' => $formula->created_at?->format('d/m/Y H:i'),
            'created_at_iso' => $formula->created_at?->toIso8601String(),
            'updated_at' => $formula->updated_at?->format('d/m/Y H:i'),
            'updated_at_iso' => $formula->updated_at?->toIso8601String(),
        ];
    }
}
