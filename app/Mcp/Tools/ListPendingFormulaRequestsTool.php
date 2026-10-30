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

#[Name('list_pending_formula_requests')]
#[Description('Lists released sample requests that do not have a formula yet. Requires the view pending requests permission. Rows are limited to the user company codes and the RND request prefix when the user is not a marketing user.')]
#[IsReadOnly]
class ListPendingFormulaRequestsTool extends Tool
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

        return $user !== null && $this->access->pendingFormulaRequests($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->access->pendingFormulaRequests($user)) {
            return Response::error('You do not have permission to view pending formula requests.');
        }

        $search = $request->get('search');
        $search = is_string($search) ? $search : null;
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $query = SampleRequest::query()
            ->with(['customer.salesPic', 'brand', 'category', 'creator'])
            ->where('status', 'release')
            ->whereDoesntHave('formulas')
            ->orderByDesc('updated_at');

        $query = $this->companyScope->applySampleRequests($query, $user, ! $user->hasRole('MARKETING'));

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('no_request', 'like', "%{$search}%")
                    ->orWhere('product_name', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('nama_customer', 'like', "%{$search}%")
                            ->orWhere('greeting', 'like', "%{$search}%");
                    })
                    ->orWhereHas('brand', function ($brandQuery) use ($search) {
                        $brandQuery->where('brand_name', 'like', "%{$search}%");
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
                ->map(fn (SampleRequest $sampleRequest) => [
                    'id' => $sampleRequest->id,
                    'no_request' => $sampleRequest->no_request,
                    'product_name' => $sampleRequest->product_name,
                    'type_request' => $sampleRequest->type_request,
                    'customer_name' => $sampleRequest->customer?->full_name,
                    'brand_name' => $sampleRequest->brand?->brand_name,
                    'category_name' => $sampleRequest->category?->category_name,
                    'sales_name' => $sampleRequest->customer?->salesPic?->name,
                    'creator_name' => $sampleRequest->creator?->name,
                    'status' => $sampleRequest->status,
                    'approved_at' => $sampleRequest->updated_at?->toIso8601String(),
                    'created_at' => $sampleRequest->created_at?->toIso8601String(),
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
                ->description('Searches request number, product name, customer name, greeting, and brand name.'),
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
