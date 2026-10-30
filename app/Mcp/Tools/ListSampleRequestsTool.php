<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalCompanyScope;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Tools\Concerns\CountsRows;
use App\Models\SampleRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_sample_requests')]
#[Description('Lists RND or marketing sample requests. Requires monitoring all sample requests, view rnd sample requests, or view marketing sample requests. RND scope hides new requests unless the creator is in the RND/R&D division.')]
#[IsReadOnly]
class ListSampleRequestsTool extends Tool
{
    use CountsRows;

    public function __construct(
        private readonly GlobalAccess $access,
        private readonly GlobalPagination $pagination,
        private readonly GlobalCompanyScope $companyScope,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->access->sampleRequestMode($user) !== null;
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();
        $mode = $user ? $this->access->sampleRequestMode($user) : null;

        if (! $user || $mode === null) {
            return Response::error('You do not have permission to view sample requests.');
        }

        $search = $request->get('search');
        $search = is_string($search) ? $search : null;
        $statusFilter = (string) ($request->get('status_filter') ?: 'all');
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $query = SampleRequest::query()
            ->with(['customer.salesPic', 'brand', 'category', 'creator.employee.division'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $query = $this->companyScope->applySampleRequests(
            $query,
            $user,
            $mode === 'rnd' && ! $user->hasRole('MARKETING'),
        );

        if ($mode === 'rnd') {
            $this->applyRndStatusVisibility($query, $statusFilter);
        } elseif ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $customerFilter = $request->get('customer_filter');
        if ($customerFilter !== null && $customerFilter !== '') {
            $query->where('customer_id', $customerFilter);
        }

        $brandFilter = $request->get('brand_filter');
        if ($brandFilter !== null && $brandFilter !== '') {
            $query->where('brand_id', $brandFilter);
        }

        $dateFrom = $request->get('date_from');
        if (is_string($dateFrom) && $dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        $dateTo = $request->get('date_to');
        if (is_string($dateTo) && $dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('no_request', 'like', "%{$search}%")
                    ->orWhere('product_name', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhere('type_request', 'like', "%{$search}%")
                    ->orWhere('product_purpose', 'like', "%{$search}%")
                    ->orWhere('benchmark', 'like', "%{$search}%")
                    ->orWhere('distribution_channel', 'like', "%{$search}%")
                    ->orWhere('skin_type', 'like', "%{$search}%")
                    ->orWhere('product_application', 'like', "%{$search}%")
                    ->orWhere('claim', 'like', "%{$search}%")
                    ->orWhere('color', 'like', "%{$search}%")
                    ->orWhere('fragrance', 'like', "%{$search}%")
                    ->orWhere('formulation', 'like', "%{$search}%")
                    ->orWhere('active_ingredients', 'like', "%{$search}%")
                    ->orWhere('note_marketing', 'like', "%{$search}%")
                    ->orWhere('note_rnd', 'like', "%{$search}%")
                    ->orWhere('target_price', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('nama_customer', 'like', "%{$search}%")
                            ->orWhere('greeting', 'like', "%{$search}%");
                    })
                    ->orWhereHas('brand', function ($brandQuery) use ($search) {
                        $brandQuery->where('brand_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('category', function ($categoryQuery) use ($search) {
                        $categoryQuery->where('category_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('creator', function ($creatorQuery) use ($search) {
                        $creatorQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($this->countOnlyRequested($request)) {
            return $this->countOnlyResponse($query);
        }

        $paginator = $query->paginate($window['per_page'], ['t_sample_request.*'], 'page', $window['page']);

        return Response::structured([
            'data' => collect($paginator->items())
                ->values()
                ->map(fn (SampleRequest $sampleRequest) => $this->formatRequest($sampleRequest))
                ->all(),
            'meta' => [
                ...$this->pagination->meta($window, [
                    'mode' => $mode,
                    'search' => $search,
                    'status_filter' => $statusFilter,
                    'customer_filter' => $customerFilter,
                    'brand_filter' => $brandFilter,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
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
                ->description('Searches request number, product, status, request details, customer, brand, category, and creator.'),
            'status_filter' => $schema->string()
                ->default('all')
                ->description('Use all, new, pending, release, reject, cancel, or hold. In RND scope, new only includes requests created by the RND/R&D division.'),
            'customer_filter' => $schema->integer()
                ->description('Filters by customer ID.'),
            'brand_filter' => $schema->integer()
                ->description('Filters by brand ID.'),
            'date_from' => $schema->string()
                ->description('Filters created_at on or after this date (YYYY-MM-DD).'),
            'date_to' => $schema->string()
                ->description('Filters created_at on or before this date (YYYY-MM-DD).'),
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

    private function applyRndStatusVisibility($query, string $statusFilter): void
    {
        if ($statusFilter === 'new') {
            $query->where('status', 'new')
                ->whereHas('creator.employee.division', function ($query) {
                    $query->whereIn('code_div', ['RND', 'R&D']);
                });

            return;
        }

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);

            return;
        }

        $query->where(function ($query) {
            $query->where('status', '!=', 'new')
                ->orWhere(function ($query) {
                    $query->where('status', 'new')
                        ->whereHas('creator.employee.division', function ($query) {
                            $query->whereIn('code_div', ['RND', 'R&D']);
                        });
                });
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRequest(SampleRequest $sampleRequest): array
    {
        return [
            'id' => $sampleRequest->id,
            'no_request' => $sampleRequest->no_request,
            'product_name' => $sampleRequest->product_name,
            'type_request' => $sampleRequest->type_request,
            'product_purpose' => $sampleRequest->product_purpose,
            'category_name' => $sampleRequest->category?->category_name,
            'customer_name' => $sampleRequest->customer?->full_name,
            'brand_name' => $sampleRequest->brand?->brand_name,
            'sales_name' => $sampleRequest->customer?->salesPic?->name,
            'creator_name' => $sampleRequest->creator?->name,
            'creator_division' => $sampleRequest->creator?->employee?->division?->division_name,
            'status' => $sampleRequest->status,
            'status_label' => $this->statusLabel($sampleRequest->status),
            'target_price' => $sampleRequest->target_price !== null ? (float) $sampleRequest->target_price : null,
            'netto_value' => $sampleRequest->netto_value !== null ? (float) $sampleRequest->netto_value : null,
            'netto_uom' => $sampleRequest->nettoUom?->symbol,
            'is_innovation' => (bool) $sampleRequest->is_innovation,
            'request_source' => $sampleRequest->request_source,
            'created_at' => $sampleRequest->created_at?->toIso8601String(),
            'updated_at' => $sampleRequest->updated_at?->toIso8601String(),
        ];
    }

    private function statusLabel(?string $status): string
    {
        return match ($status) {
            'new' => 'Baru',
            'pending' => 'Menunggu Review',
            'release' => 'Disetujui',
            'reject' => 'Ditolak',
            'cancel' => 'Dibatalkan',
            'hold' => 'Hold',
            default => (string) $status,
        };
    }
}
