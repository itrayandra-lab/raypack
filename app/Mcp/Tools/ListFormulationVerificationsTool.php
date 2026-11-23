<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Tools\Concerns\CountsRows;
use App\Models\PurchaseOrderItem;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_formulation_verifications')]
#[Description('Lists finished-good purchase order items that require formulation verification. Requires the view formulation verification permission. Use only_unverified=true (or status=pending) to find formulas that have not been verified yet.')]
#[IsReadOnly]
class ListFormulationVerificationsTool extends Tool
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

        return $user !== null && $this->access->formulationVerification($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->access->formulationVerification($user)) {
            return Response::error('You do not have permission to view formulation verification.');
        }

        $search = $request->get('search');
        $search = is_string($search) ? $search : null;
        $status = (string) ($request->get('status') ?: 'all');
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $query = PurchaseOrderItem::query()
            ->with([
                'purchaseOrder.customer',
                'purchaseOrder.supplier',
                'purchaseOrder.brand',
                'purchaseOrder.category',
                'purchaseOrder.statusOrder',
                'formula',
                'product.brand',
                'uom',
            ])
            ->whereHas('purchaseOrder', function ($query) {
                $query->whereHas('category', fn ($category) => $category->where('code', 'FG'))
                    ->whereHas('statusOrder', fn ($statusOrder) => $statusOrder->where('code', '!=', 'DRAFT_PO'));
            })
            ->orderByDesc('t_purchase_orders_items.id');

        if ($status !== 'all') {
            if ($status === 'pending') {
                $query->where(function ($query) {
                    $query->whereNull('status_verif')->orWhere('status_verif', '');
                });
            } else {
                $query->where('status_verif', $status);
            }
        }

        $onlyUnverified = filter_var($request->get('only_unverified'), FILTER_VALIDATE_BOOLEAN);
        if ($onlyUnverified) {
            $query->where(function ($query) {
                $query->whereNull('status_verif')->orWhere('status_verif', '');
            });
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('description', 'like', "%{$search}%")
                    ->orWhereHas('purchaseOrder', function ($poQuery) use ($search) {
                        $poQuery->where('po_number', 'like', "%{$search}%")
                            ->orWhere('po_date', 'like', "%{$search}%");
                    })
                    ->orWhereHas('purchaseOrder.customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('nama_customer', 'like', "%{$search}%")
                            ->orWhere('greeting', 'like', "%{$search}%");
                    })
                    ->orWhereHas('purchaseOrder.supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery->where('supplier_name', 'like', "%{$search}%")
                            ->orWhere('prefix', 'like', "%{$search}%")
                            ->orWhere('supplier_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('formula', function ($formulaQuery) use ($search) {
                        $formulaQuery->where('formula_no', 'like', "%{$search}%")
                            ->orWhere('product_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($this->countOnlyRequested($request)) {
            return $this->countOnlyResponse($query);
        }

        $paginator = $query->paginate($window['per_page'], ['t_purchase_orders_items.*'], 'page', $window['page']);

        return Response::structured([
            'data' => collect($paginator->items())
                ->values()
                ->map(fn (PurchaseOrderItem $item) => $this->formatItem($item))
                ->all(),
            'meta' => [
                ...$this->pagination->meta($window, [
                    'search' => $search,
                    'status' => $status,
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
                ->description('Searches PO number, PO date, customer, supplier, formula number, product name, and item description.'),
            'status' => $schema->string()
                ->default('all')
                ->description('Use all, pending, VERIFIED_FORM, PENDING_FORM, or CANCELED_FORM.'),
            'only_unverified' => $schema->boolean()
                ->default(false)
                ->description('Set true to show only formula verifications that have not been verified yet (same as status=pending).'),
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

    /**
     * @return array<string, mixed>
     */
    private function formatItem(PurchaseOrderItem $item): array
    {
        $po = $item->purchaseOrder;

        return [
            'id' => $item->id,
            'po_number' => $po?->po_number,
            'po_date' => $po?->po_date?->format('Y-m-d'),
            'item_type' => $item->item_type,
            'description' => $item->description,
            'formula' => $item->formula ? [
                'id' => $item->formula->id,
                'formula_no' => $item->formula->formula_no,
                'product_name' => $item->formula->product_name,
            ] : null,
            'product' => $item->product ? [
                'id' => $item->product->id,
                'name' => $item->product->name,
                'brand_name' => $item->product->brand?->brand_name,
            ] : null,
            'customer_name' => $po?->customer?->full_name,
            'po_brand_name' => $po?->brand?->brand_name,
            'supplier_name' => $po?->supplier ? trim(($po->supplier->prefix ? $po->supplier->prefix.' ' : '').$po->supplier->supplier_name) : null,
            'qty' => $item->qty,
            'netto' => $item->netto !== null ? (float) $item->netto : null,
            'uom' => $item->uom?->symbol,
            'status_verif' => $item->status_verif,
            'status_label' => $this->statusLabel($item->status_verif),
            'notes' => $item->notes,
            'created_at' => $item->created_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];
    }

    private function statusLabel(?string $status): string
    {
        return match ($status) {
            'VERIFIED_FORM' => 'Terverifikasi',
            'PENDING_FORM' => 'Tertunda',
            'CANCELED_FORM' => 'Dibatalkan',
            default => 'Tertunda',
        };
    }
}
