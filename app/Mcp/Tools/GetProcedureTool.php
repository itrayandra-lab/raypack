<?php

namespace App\Mcp\Tools;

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

#[Name('get_procedure')]
#[Description('Returns the ordered production procedure steps for one formula. Requires the view procedures permission.')]
#[IsReadOnly]
class GetProcedureTool extends Tool
{
    public function __construct(
        private readonly GlobalAccess $access,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->access->procedures($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->access->procedures($user)) {
            return Response::error('You do not have permission to view procedures.');
        }

        $validated = $request->validate([
            'formula_id' => ['required', 'integer', 'min:1'],
        ]);

        $formula = Formula::with([
            'customer',
            'sampleRequest.brand',
            'procedures' => fn ($query) => $query->orderBy('step_no'),
        ])->find($validated['formula_id']);

        if (! $formula) {
            return Response::error('Formula not found.');
        }

        return Response::structured([
            'formula' => [
                'id' => $formula->id,
                'formula_no' => $formula->formula_no,
                'product_name' => $formula->product_name,
                'status' => $formula->status,
                'customer_name' => $formula->customer?->full_name,
                'sample_request_no' => $formula->sampleRequest?->no_request,
                'brand_name' => $formula->sampleRequest?->brand?->brand_name,
            ],
            'procedure_count' => $formula->procedures->count(),
            'procedures' => $formula->procedures->map(fn ($procedure) => [
                'id' => $procedure->id,
                'phase' => $procedure->phase,
                'step_no' => $procedure->step_no,
                'description' => $procedure->description,
                'logged_at' => $procedure->logged_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'formula_id' => $schema->integer()
                ->required()
                ->description('The formula ID returned by list_procedures or list_formulas.'),
        ];
    }
}
