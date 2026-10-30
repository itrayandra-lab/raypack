<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Tools\Concerns\CountsRows;
use App\Models\Formula;
use App\Models\FormulaProcedure;
use Carbon\Carbon;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_procedures')]
#[Description('Lists formulas that have production procedures. Requires the view procedures permission. Use get_procedure with the formula ID to retrieve the steps.')]
#[IsReadOnly]
class ListProceduresTool extends Tool
{
    use CountsRows;

    public function __construct(
        private readonly GlobalAccess $access,
        private readonly GlobalPagination $pagination,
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

        $search = $request->get('search');
        $search = is_string($search) ? $search : null;
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $lastLoggedAt = FormulaProcedure::selectRaw('MAX(logged_at)')
            ->whereColumn('formula_id', 't_formula.id');

        $query = Formula::query()
            ->with('customer')
            ->select('t_formula.*')
            ->addSelect(['last_logged_at' => $lastLoggedAt])
            ->whereHas('procedures')
            ->withCount('procedures')
            ->orderByDesc('t_formula.created_at');

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('formula_no', 'like', "%{$search}%")
                    ->orWhere('product_name', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('nama_customer', 'like', "%{$search}%");
                    });
            });
        }

        if ($this->countOnlyRequested($request)) {
            return $this->countOnlyResponse($query);
        }

        $paginator = $query->paginate($window['per_page'], ['t_formula.*'], 'page', $window['page']);

        return Response::structured([
            'data' => collect($paginator->items())
                ->values()
                ->map(fn (Formula $formula) => [
                    'formula_id' => $formula->id,
                    'formula_no' => $formula->formula_no,
                    'product_name' => $formula->product_name,
                    'customer_name' => $formula->customer?->full_name,
                    'procedure_count' => (int) $formula->procedures_count,
                    'last_logged_at' => $formula->last_logged_at
                        ? Carbon::parse($formula->last_logged_at)->toIso8601String()
                        : null,
                    'created_at' => $formula->created_at?->toIso8601String(),
                ])
                ->all(),
            'meta' => [
                ...$this->pagination->meta($window, ['search' => $search]),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()
                ->description('Searches formula number, product name, and customer name.'),
            'count_only' => $schema->boolean()
                ->default(false)
                ->description('Return only the SQL COUNT for the current filters. No rows are scanned or returned.'),
            'page' => $schema->integer()
                ->default(1)
                ->description('Page number, starting at 1. Pages beyond the configured row window are rejected.'),
            'per_page' => $schema->integer()
                ->default(10)
                ->description('Rows per page. Capped at the configured maximum (25 by default).'),
        ];
    }
}
