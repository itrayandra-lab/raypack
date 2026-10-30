<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Tools\Concerns\CountsRows;
use App\Models\ProductionItem;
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

#[Name('list_expired_products')]
#[Description('Lists production batches with their expired dates. Requires the view rnd expired products permission.')]
#[IsReadOnly]
class ListExpiredProductsTool extends Tool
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

        return $user !== null && $this->access->expiredProducts($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->access->expiredProducts($user)) {
            return Response::error('You do not have permission to view RND expired products.');
        }

        $search = $request->get('search');
        $search = is_string($search) ? $search : null;
        $filter = (string) ($request->get('filter') ?: 'all');
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $query = ProductionItem::query()
            ->select([
                't_production_items.*',
                'p.production_no',
                'p.product_id',
                'p.formula_id',
                'f.formula_no',
                'prod.name as product_name',
                'b.brand_name',
                'p.netto',
                'u.symbol as uom_symbol',
            ])
            ->from('t_production_items')
            ->join('t_production as p', 'p.id', '=', 't_production_items.production_id')
            ->leftJoin('t_formula as f', 'f.id', '=', 'p.formula_id')
            ->leftJoin('m_products as prod', 'prod.id', '=', 'p.product_id')
            ->leftJoin('m_brand as b', 'b.id', '=', 'prod.brand_id')
            ->leftJoin('m_uom as u', 'u.id', '=', 'p.uom_id')
            ->orderByDesc('t_production_items.created_at');

        if ($filter === 'belum') {
            $query->whereNull('t_production_items.expired_date');
        } elseif ($filter === 'sudah') {
            $query->whereNotNull('t_production_items.expired_date');
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('t_production_items.batch_no', 'like', "%{$search}%")
                    ->orWhere('p.production_no', 'like', "%{$search}%")
                    ->orWhere('f.formula_no', 'like', "%{$search}%")
                    ->orWhere('prod.name', 'like', "%{$search}%")
                    ->orWhere('b.brand_name', 'like', "%{$search}%");
            });
        }

        if ($this->countOnlyRequested($request)) {
            return $this->countOnlyResponse($query);
        }

        $paginator = $query->paginate($window['per_page'], ['t_production_items.*'], 'page', $window['page']);

        return Response::structured([
            'data' => collect($paginator->items())
                ->values()
                ->map(fn (ProductionItem $item) => [
                    'id' => $item->id,
                    'production_no' => $item->production_no,
                    'batch_no' => $item->batch_no,
                    'production_date' => $item->production_date
                        ? Carbon::parse($item->production_date)->format('Y-m-d')
                        : null,
                    'expired_date' => $item->expired_date
                        ? Carbon::parse($item->expired_date)->format('Y-m-d')
                        : null,
                    'expired_filled' => $item->expired_date !== null,
                    'formula_no' => $item->formula_no,
                    'product_name' => $item->product_name,
                    'brand_name' => $item->brand_name,
                    'netto' => $item->netto !== null ? (float) $item->netto : null,
                    'uom' => $item->uom_symbol,
                    'status' => $item->status,
                    'notes' => $item->notes,
                    'created_at' => $item->created_at?->toIso8601String(),
                ])
                ->all(),
            'meta' => [
                ...$this->pagination->meta($window, [
                    'search' => $search,
                    'filter' => $filter,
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
                ->description('Searches batch number, production number, formula number, product name, and brand name.'),
            'filter' => $schema->string()
                ->default('all')
                ->description('Use all, belum for batches without an expired date, or sudah for batches with an expired date.'),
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
