<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Tools\Concerns\CountsRows;
use App\Models\StabilityHeader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_stability_headers')]
#[Description('Lists stability test headers with formula, request, status, and current week. Requires the view stability permission.')]
#[IsReadOnly]
class ListStabilityHeadersTool extends Tool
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

        return $user !== null && $this->access->stability($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->access->stability($user)) {
            return Response::error('You do not have permission to view stability.');
        }

        $search = $request->get('search');
        $search = is_string($search) ? $search : null;
        $importStatus = $request->get('is_import');
        $importStatus = $importStatus === null ? null : (string) $importStatus;
        $overallStatus = $request->get('overall_status');
        $overallStatus = is_string($overallStatus) && $overallStatus !== '' ? $overallStatus : null;
        $formulaId = $request->get('formula_id');
        $formulaId = $formulaId !== null && $formulaId !== '' ? (int) $formulaId : null;
        $requestId = $request->get('request_id');
        $requestId = $requestId !== null && $requestId !== '' ? (int) $requestId : null;
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $query = StabilityHeader::query()
            ->select('t_stability_headers.*')
            ->with(['formula.product.brand', 'request'])
            ->withCount(['details', 'files'])
            ->withMax('details', 'week')
            ->withMax('details', 'actual_date')
            ->orderByDesc('t_stability_headers.created_at')
            ->orderByDesc('t_stability_headers.id');

        if ($importStatus !== null && $importStatus !== '') {
            if ($importStatus === '1') {
                $query->where('t_stability_headers.is_import', 1);
            } else {
                $query->where(function ($query) {
                    $query->where('t_stability_headers.is_import', 0)
                        ->orWhereNull('t_stability_headers.is_import');
                });
            }
        }

        if ($overallStatus !== null) {
            $query->where('t_stability_headers.overall_status', $overallStatus);
        }

        if ($formulaId !== null) {
            $query->where('t_stability_headers.formula_id', $formulaId);
        }

        if ($requestId !== null) {
            $query->where('t_stability_headers.request_id', $requestId);
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('t_stability_headers.data_no', 'like', "%{$search}%")
                    ->orWhere('t_stability_headers.overall_status', 'like', "%{$search}%")
                    ->orWhere('t_stability_headers.day', 'like', "%{$search}%")
                    ->orWhereRaw("DATE_FORMAT(t_stability_headers.dev_date, '%d/%m/%Y') LIKE ?", ["%{$search}%"])
                    ->orWhereHas('formula', function ($formulaQuery) use ($search) {
                        $formulaQuery->where('formula_no', 'like', "%{$search}%")
                            ->orWhere('product_name', 'like', "%{$search}%")
                            ->orWhereHas('product', function ($productQuery) use ($search) {
                                $productQuery->where('name', 'like', "%{$search}%")
                                    ->orWhereHas('brand', function ($brandQuery) use ($search) {
                                        $brandQuery->where('brand_name', 'like', "%{$search}%");
                                    });
                            });
                    })
                    ->orWhereHas('request', function ($requestQuery) use ($search) {
                        $requestQuery->where('no_request', 'like', "%{$search}%");
                    });
            });
        }

        if ($this->countOnlyRequested($request)) {
            return $this->countOnlyResponse($query);
        }

        $paginator = $query->paginate($window['per_page'], ['t_stability_headers.*'], 'page', $window['page']);

        return Response::structured([
            'data' => collect($paginator->items())
                ->values()
                ->map(fn (StabilityHeader $header) => [
                    'id' => $header->id,
                    'data_no' => $header->data_no,
                    'formula' => $header->formula ? [
                        'id' => $header->formula->id,
                        'formula_no' => $header->formula->formula_no,
                        'product_name' => $header->formula->product_name,
                        'brand_name' => $header->formula->product?->brand?->brand_name,
                    ] : null,
                    'request_no' => $header->request?->no_request,
                    'dev_date' => $header->dev_date?->format('Y-m-d'),
                    'day' => $header->day,
                    'overall_status' => $header->overall_status,
                    'completion_date' => $header->completion_date?->format('Y-m-d'),
                    'current_week' => $header->details_max_week !== null ? (int) $header->details_max_week : null,
                    'latest_observation_date' => $header->details_max_actual_date,
                    'details_count' => (int) $header->details_count,
                    'files_count' => (int) $header->files_count,
                    'has_files' => (int) $header->files_count > 0,
                    'is_import' => (bool) $header->is_import,
                    'created_at' => $header->created_at?->toIso8601String(),
                    'updated_at' => $header->updated_at?->toIso8601String(),
                ])
                ->all(),
            'meta' => [
                ...$this->pagination->meta($window, [
                    'search' => $search,
                    'is_import' => $importStatus,
                    'overall_status' => $overallStatus,
                    'formula_id' => $formulaId,
                    'request_id' => $requestId,
                ]),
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
                ->description('Searches data number, overall status, day, dev date, formula number, product, brand, and request number.'),
            'is_import' => $schema->string()
                ->description('Use 1 for imported data or 0 for non-imported data. Omit for all rows.'),
            'overall_status' => $schema->string()
                ->description('Filters by overall status: Stabil, Stabil dg Catatan, Tidak Stabil, Proses, Masih Doc Aja, or Tidak Lanjut.'),
            'formula_id' => $schema->integer()
                ->description('Filters by formula ID, for example the formula_id returned by get_formula.'),
            'request_id' => $schema->integer()
                ->description('Filters by sample request ID.'),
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
