<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Models\BpomProduct;
use App\Models\Formula;
use App\Models\FormulaProcedure;
use App\Models\FormulaSpecification;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductApproval;
use App\Models\ProductHistory;
use App\Models\PurchaseOrder;
use App\Models\SampleDeliveryItem;
use App\Models\SampleRequest;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_product_monitoring')]
#[Description('Returns the product monitoring page data (read-only): overview, sample request, formulation with ingredients, specification, procedures, product approval, BPOM submissions, halal/kemenkes validity and history, sample deliveries, and purchase orders with invoices. Requires the view products permission. Use section to fetch only one part. Attachment paths are replaced with names/flags.')]
#[IsReadOnly]
class GetProductMonitoringTool extends Tool
{
    /**
     * @var array<int, string>
     */
    private const SECTIONS = [
        'overview',
        'sample-request',
        'formulation',
        'specification',
        'procedures',
        'product-approval',
        'bpom',
        'halal',
        'kemenkes',
        'delivery',
        'purchase-orders',
    ];

    private const ALL_SECTIONS = [
        'overview',
        'sample-request',
        'formulation',
        'specification',
        'procedures',
        'product-approval',
        'bpom',
        'halal',
        'kemenkes',
        'delivery',
        'purchase-orders',
    ];

    private const DETAIL_LIMIT = 100;

    private const HISTORY_LIMIT = 25;

    private const PO_LIMIT = 25;

    private const INVOICE_LIMIT = 10;

    public function __construct(
        private readonly GlobalAccess $access,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->access->products($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->access->products($user)) {
            return Response::error('You do not have permission to view products.');
        }

        $productId = $request->get('product_id');

        if (! is_numeric($productId)) {
            return Response::error('A numeric product_id is required.');
        }

        $section = $request->get('section');
        $section = is_string($section) && trim($section) !== '' ? trim($section) : 'all';

        if ($section !== 'all' && ! in_array($section, self::SECTIONS, true)) {
            return Response::error('Unknown section. Use one of: '.implode(', ', [...self::SECTIONS, 'all']).'.');
        }

        $historyLimit = max(1, min(self::HISTORY_LIMIT, (int) $request->get('history_limit', 10)));

        $product = Product::query()
            ->select([
                'id',
                'brand_id',
                'category_id',
                'formulation_id',
                'sku_code',
                'name',
                'description',
                'pendaftar_bpom',
                'notification_applicant_company',
                'no_bpom',
                'no_halal',
                'no_kemenkes',
                'bpom_start_date',
                'bpom_end_date',
                'halal_start_date',
                'halal_end_date',
                'kemenkes_start_date',
                'kemenkes_end_date',
                'bpom_attachment',
                'halal_attachment',
                'kemenkes_attachment',
                'status',
                'created_at',
                'updated_at',
            ])
            ->with([
                'brand:id,brand_name,brand_code,customer_id',
                'brand.customer:id,nama_customer,greeting',
                'category:id,category_name,code_cat',
                'formulation:id,formula_no,product_name,status,sample_request_id',
                'variants:id,product_id,netto,uom_id',
                'variants.uom:id,name,symbol',
            ])
            ->find((int) $productId);

        if ($product === null) {
            return Response::error('Product not found.');
        }

        $sections = $section === 'all' ? self::ALL_SECTIONS : [$section];
        $formula = null;

        if ($product->formulation_id !== null) {
            $formula = Formula::query()
                ->select([
                    'id',
                    'sample_request_id',
                    'customer_id',
                    'formula_no',
                    'product_name',
                    'trial_no',
                    'trial_date',
                    'formulator_id',
                    'operator_id',
                    'netto',
                    'unit',
                    'total_percentage',
                    'status',
                    'notes',
                    'created_by',
                    'updated_by',
                    'created_at',
                    'updated_at',
                ])
                ->with([
                    'customer:id,nama_customer,greeting',
                    'formulator:id,name',
                    'operator:id,name',
                    'creator:id,name',
                    'updater:id,name',
                ])
                ->find($product->formulation_id);
        }

        $data = [];

        foreach ($sections as $requested) {
            $data[match ($requested) {
                'overview' => 'product',
                'sample-request' => 'sample_request',
                'product-approval' => 'product_approval',
                'purchase-orders' => 'purchase_orders',
                default => $requested,
            }] = match ($requested) {
                'overview' => $this->overview($product),
                'sample-request' => $this->sampleRequest($formula),
                'formulation' => $this->formulation($formula),
                'specification' => $this->specification($formula),
                'procedures' => $this->procedures($formula),
                'product-approval' => $this->productApproval($formula),
                'bpom' => $this->bpomSection($product, $formula, $historyLimit),
                'halal' => $this->legalSection($product, 'halal', $historyLimit),
                'kemenkes' => $this->legalSection($product, 'kemenkes', $historyLimit),
                'delivery' => $this->delivery($formula),
                'purchase-orders' => $this->purchaseOrders($product, $user),
            };
        }

        return Response::structured([
            'data' => $data,
            'meta' => [
                'product_id' => $product->id,
                'section' => $section,
                'limits' => [
                    'details' => self::DETAIL_LIMIT,
                    'history' => $historyLimit,
                    'purchase_orders' => self::PO_LIMIT,
                    'invoices_per_po' => self::INVOICE_LIMIT,
                ],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function overview(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku_code' => $product->sku_code,
            'description' => $product->description,
            'status' => $product->status,
            'pendaftar_bpom' => $product->pendaftar_bpom,
            'notification_applicant_company' => $product->notification_applicant_company,
            'brand' => $product->brand === null ? null : [
                'id' => $product->brand->id,
                'name' => $product->brand->brand_name,
                'code' => $product->brand->brand_code,
                'customer_id' => $product->brand->customer_id,
                'customer_name' => $product->brand->customer?->full_name,
            ],
            'category' => $product->category === null ? null : [
                'id' => $product->category->id,
                'name' => $product->category->category_name,
                'code' => $product->category->code_cat,
            ],
            'formulation' => $product->formulation === null ? null : [
                'id' => $product->formulation->id,
                'formula_no' => $product->formulation->formula_no,
                'product_name' => $product->formulation->product_name,
                'status' => $product->formulation->status,
            ],
            'legal' => [
                'bpom' => $this->legalItem($product, 'bpom'),
                'halal' => $this->legalItem($product, 'halal'),
                'kemenkes' => $this->legalItem($product, 'kemenkes'),
            ],
            'variants' => $product->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'netto' => $variant->formatted_netto,
                'uom_name' => $variant->uom?->name,
                'uom_symbol' => $variant->uom?->symbol,
                'display' => $variant->display_name,
            ])->values()->all(),
            'created_at' => $product->created_at?->toIso8601String(),
            'updated_at' => $product->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function sampleRequest(?Formula $formula): ?array
    {
        if ($formula === null || $formula->sample_request_id === null) {
            return null;
        }

        $sample = SampleRequest::query()
            ->select([
                'id',
                'no_request',
                'customer_id',
                'brand_id',
                'product_name',
                'category_id',
                'target_price',
                'launching_schedule',
                'netto_value',
                'netto_uom_id',
                'note_marketing',
                'note_rnd',
                'status',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'brand:id,brand_name',
                'customer:id,nama_customer,greeting',
                'category:id,category_name',
                'nettoUom:id,name,symbol',
                'creator:id,name',
                'updater:id,name',
            ])
            ->find($formula->sample_request_id);

        if ($sample === null) {
            return null;
        }

        return [
            'id' => $sample->id,
            'no_request' => $sample->no_request,
            'product_name' => $sample->product_name,
            'brand_name' => $sample->brand?->brand_name,
            'customer_name' => $sample->customer?->full_name,
            'category_name' => $sample->category?->category_name,
            'target_price' => $sample->target_price !== null ? (float) $sample->target_price : null,
            'status' => $sample->status,
            'netto' => $sample->netto_value !== null
                ? rtrim(rtrim(number_format((float) $sample->netto_value, 3, '.', ''), '0'), '.')
                : null,
            'netto_uom' => $sample->nettoUom?->symbol ?? $sample->nettoUom?->name,
            'launching_schedule' => $sample->launching_schedule?->format('Y-m-d'),
            'note_marketing' => $sample->note_marketing,
            'note_rnd' => $sample->note_rnd,
            'created_by' => $sample->creator?->name,
            'updated_by' => $sample->updater?->name,
            'created_at' => $sample->created_at?->toIso8601String(),
            'updated_at' => $sample->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formulation(?Formula $formula): ?array
    {
        if ($formula === null) {
            return null;
        }

        $details = $formula->details()
            ->select(['id', 'formula_id', 'phase', 'ingredient_master_id', 'function_id'])
            ->with([
                'ingredientMaster:id,name',
                'function:id,function_name',
            ])
            ->orderBy('phase')
            ->orderBy('id')
            ->limit(self::DETAIL_LIMIT + 1)
            ->get();

        $truncated = $details->count() > self::DETAIL_LIMIT;
        $details = $details->take(self::DETAIL_LIMIT);

        return [
            'id' => $formula->id,
            'formula_no' => $formula->formula_no,
            'product_name' => $formula->product_name,
            'customer_name' => $formula->customer?->full_name,
            'trial_no' => $formula->trial_no,
            'trial_date' => $formula->trial_date?->format('Y-m-d'),
            'status' => $formula->status,
            'total_percentage' => $formula->total_percentage !== null ? (float) $formula->total_percentage : null,
            'netto' => $formula->netto !== null ? (float) $formula->netto : null,
            'unit' => $formula->unit,
            'formulator' => $formula->formulator?->name,
            'operator' => $formula->operator?->name,
            'notes' => $formula->notes,
            'ingredients' => $details->map(fn ($detail) => [
                'phase' => $detail->phase,
                'ingredient_id' => $detail->ingredient_master_id,
                'ingredient_name' => $detail->ingredientMaster?->name,
                'function_id' => $detail->function_id,
                'function_name' => $detail->function?->function_name,
            ])->values()->all(),
            'ingredients_truncated' => $truncated,
            'created_by' => $formula->creator?->name,
            'updated_by' => $formula->updater?->name,
            'created_at' => $formula->created_at?->toIso8601String(),
            'updated_at' => $formula->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function specification(?Formula $formula): ?array
    {
        if ($formula === null) {
            return null;
        }

        $specification = FormulaSpecification::query()
            ->select([
                'id',
                'formula_id',
                'dev_rnd_date',
                'color',
                'form_types',
                'odor',
                'packaging_type_id',
                'homogeneity',
                'ph_standard',
                'ph_result',
                'viscosity_standard_rotor',
                'viscosity_result_rotor',
                'revs_standard',
                'revs_result',
                'viscosity_time_standard',
                'viscosity_time_result',
                'angle_standard',
                'angle_result',
                'range_standard',
                'range_result',
                'density_standard',
                'density_result',
                'status',
                'note',
            ])
            ->with('packagingType:id,package_name')
            ->where('formula_id', $formula->id)
            ->first();

        if ($specification === null) {
            return null;
        }

        return [
            'id' => $specification->id,
            'dev_rnd_date' => $specification->dev_rnd_date?->format('Y-m-d'),
            'status' => $specification->status,
            'physical' => [
                'color' => $specification->color,
                'form' => $specification->form_types,
                'odor' => $specification->odor,
                'packaging' => $specification->packagingType?->package_name,
                'homogeneity' => $specification->homogeneity,
            ],
            'tests' => [
                'ph' => [
                    'standard' => $specification->ph_standard,
                    'result' => $specification->ph_result,
                ],
                'viscosity' => [
                    'rotor_standard' => $specification->viscosity_standard_rotor,
                    'rotor_result' => $specification->viscosity_result_rotor,
                    'revs_standard' => $specification->revs_standard,
                    'revs_result' => $specification->revs_result,
                    'time_standard' => $specification->viscosity_time_standard,
                    'time_result' => $specification->viscosity_time_result,
                    'angle_standard' => $specification->angle_standard,
                    'angle_result' => $specification->angle_result,
                    'range_standard' => $specification->range_standard,
                    'range_result' => $specification->range_result,
                ],
                'density' => [
                    'standard' => $specification->density_standard,
                    'result' => $specification->density_result,
                ],
            ],
            'note' => $specification->note,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function procedures(?Formula $formula): array
    {
        if ($formula === null) {
            return [];
        }

        return FormulaProcedure::query()
            ->select(['id', 'step_no', 'description'])
            ->where('formula_id', $formula->id)
            ->orderBy('step_no')
            ->limit(self::DETAIL_LIMIT)
            ->get()
            ->map(fn ($procedure) => [
                'step_no' => $procedure->step_no,
                'description' => $procedure->description,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function productApproval(?Formula $formula): ?array
    {
        if ($formula === null) {
            return null;
        }

        $approval = ProductApproval::query()
            ->select([
                'id',
                'approval_no',
                'approval_date',
                'formula_id',
                'manufacture_id',
                'application',
                'other_notes',
                'rnd_note',
                'status',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'signoffs:id,product_approval_id,role,sign_status,signed_by,signed_name,signed_at,note,order',
                'signoffs.signedBy:id,name',
                'manufacture:id,nama,code',
                'creator:id,name',
                'updater:id,name',
            ])
            ->withCount('attachments')
            ->where('formula_id', $formula->id)
            ->first();

        if ($approval === null) {
            return null;
        }

        return [
            'id' => $approval->id,
            'approval_no' => $approval->approval_no,
            'approval_date' => $approval->approval_date?->format('Y-m-d'),
            'status' => $approval->status,
            'application' => $approval->application,
            'manufacture' => $approval->manufacture?->nama,
            'other_notes' => $approval->other_notes,
            'rnd_note' => $approval->rnd_note,
            'attachments_count' => (int) ($approval->attachments_count ?? 0),
            'signoffs' => $approval->signoffs
                ->sortBy('order')
                ->map(fn ($signoff) => [
                    'role' => $signoff->role,
                    'status' => $signoff->sign_status,
                    'signed_by' => $signoff->signedBy?->name ?? $signoff->signed_name,
                    'signed_at' => $signoff->signed_at?->toIso8601String(),
                    'note' => $signoff->note,
                ])
                ->values()
                ->all(),
            'created_by' => $approval->creator?->name,
            'updated_by' => $approval->updater?->name,
            'created_at' => $approval->created_at?->toIso8601String(),
            'updated_at' => $approval->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function bpomSection(Product $product, ?Formula $formula, int $historyLimit): array
    {
        $submissions = [];

        if ($formula !== null) {
            $submissions = BpomProduct::query()
                ->select(['id', 'bpom_id', 'formula_id', 'product_name', 'product_form', 'product_color', 'created_at'])
                ->with([
                    'bpom:id,code,brand_id,request_date,created_by',
                    'bpom.brand:id,brand_name',
                    'bpom.creator:id,name',
                    'nettos:id,product_id,netto_value,uom_id',
                    'nettos.uom:id,symbol',
                    'packagingTypes:id,package_name',
                ])
                ->where('formula_id', $formula->id)
                ->limit(self::DETAIL_LIMIT)
                ->get()
                ->map(fn (BpomProduct $bpomProduct) => [
                    'id' => $bpomProduct->id,
                    'brand_name' => $bpomProduct->bpom?->brand?->brand_name,
                    'product_name' => $bpomProduct->product_name,
                    'product_form' => $bpomProduct->product_form,
                    'product_color' => $bpomProduct->product_color,
                    'bpom_code' => $bpomProduct->bpom?->code,
                    'request_date' => $bpomProduct->bpom?->request_date?->format('Y-m-d'),
                    'nettos' => $bpomProduct->nettos->map(fn ($netto) => [
                        'netto' => $netto->netto_value !== null ? (float) $netto->netto_value : null,
                        'uom' => $netto->uom?->symbol,
                        'display' => $netto->formatted_netto,
                    ])->values()->all(),
                    'packaging' => $bpomProduct->packagingTypes->pluck('package_name')->values()->all(),
                    'created_by' => $bpomProduct->bpom?->creator?->name,
                    'created_at' => $bpomProduct->created_at?->toIso8601String(),
                ])
                ->values()
                ->all();
        }

        return [
            'submissions' => $submissions,
            'current' => $this->legalItem($product, 'bpom'),
            'history' => $this->productHistory($product, 'bpom', $historyLimit),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function legalSection(Product $product, string $type, int $historyLimit): array
    {
        return [
            'current' => $this->legalItem($product, $type),
            'history' => $this->productHistory($product, $type, $historyLimit),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function productHistory(Product $product, string $type, int $limit): array
    {
        $column = 'no_'.$type;

        return ProductHistory::query()
            ->select([
                'id',
                'product_id',
                $column,
                'status',
                'pendaftar_bpom',
                'changed_by',
                'notes',
                'start_date',
                'end_date',
                'attachments',
                'created_at',
            ])
            ->with('changedBy:id,name')
            ->where('product_id', $product->id)
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (ProductHistory $history) => [
                'no' => $history->{$column},
                'start_date' => $history->start_date,
                'end_date' => $history->end_date,
                'status' => $history->status,
                'pendaftar_bpom' => $history->pendaftar_bpom,
                'attachment_names' => collect($history->attachments ?? [])
                    ->pluck('name')
                    ->filter()
                    ->values()
                    ->all(),
                'changed_by' => $history->changedBy?->name,
                'notes' => $history->notes,
                'created_at' => $history->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function delivery(?Formula $formula): array
    {
        if ($formula === null) {
            return [];
        }

        $items = SampleDeliveryItem::query()
            ->select(['id', 'delivery_id'])
            ->with([
                'delivery:id,sj_no,delivery_date,customer_id,sender_id,receiver_name,delivery_address,status_delivery',
                'delivery.customer:id,nama_customer,greeting',
                'delivery.sender:id,name',
            ])
            ->where('formula_id', $formula->id)
            ->orderByDesc('id')
            ->limit(self::DETAIL_LIMIT)
            ->get();

        return $items
            ->groupBy('delivery_id')
            ->take(self::PO_LIMIT)
            ->map(function ($group) {
                $delivery = $group->first()->delivery;

                if ($delivery === null) {
                    return null;
                }

                return [
                    'id' => $delivery->id,
                    'sj_no' => $delivery->sj_no,
                    'customer_name' => $delivery->customer?->full_name,
                    'receiver_name' => $delivery->receiver_name,
                    'status_delivery' => $delivery->status_delivery,
                    'delivery_date' => $delivery->delivery_date?->format('Y-m-d'),
                    'delivery_address' => $delivery->delivery_address,
                    'sender' => $delivery->sender?->name,
                    'items_count' => $group->count(),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function purchaseOrders(Product $product, User $user): array
    {
        $pricesVisible = $this->access->purchaseOrderPrices($user);
        $invoicePricesVisible = $this->access->purchaseOrderInvoicePrices($user);

        $query = PurchaseOrder::query()
            ->select(['id', 'po_number', 'order_number', 'po_date', 'po_category', 'status_order_id'])
            ->whereHas('items', fn ($items) => $items->where('product_id', $product->id))
            ->with('category:id,name')
            ->withCount('invoices');

        if ($pricesVisible) {
            $query
                ->withSum('invoices', 'grand_total')
                ->withSum('invoices', 'total_paid')
                ->withSum('invoices', 'unpaid_balance');
        }

        $orders = $query
            ->orderByDesc('id')
            ->limit(self::PO_LIMIT)
            ->get();

        $invoices = Invoice::query()
            ->select(['id', 'po_id', 'invoice_no', 'type', 'grand_total', 'total_paid', 'unpaid_balance', 'created_at'])
            ->whereIn('po_id', $orders->pluck('id')->all())
            ->orderBy('created_at')
            ->get()
            ->groupBy('po_id');

        return [
            'prices_visible' => $pricesVisible,
            'invoice_prices_visible' => $invoicePricesVisible,
            'data' => $orders->map(fn (PurchaseOrder $order) => [
                'id' => $order->id,
                'po_number' => $order->po_number ?? $order->order_number,
                'category' => $order->category?->name,
                'po_date' => $order->po_date?->format('Y-m-d'),
                'status_order_id' => $order->status_order_id,
                'invoice_count' => (int) ($order->invoices_count ?? 0),
                'grand_total' => $pricesVisible ? (float) ($order->invoices_sum_grand_total ?? 0) : null,
                'total_paid' => $pricesVisible ? (float) ($order->invoices_sum_total_paid ?? 0) : null,
                'unpaid_balance' => $pricesVisible ? (float) ($order->invoices_sum_unpaid_balance ?? 0) : null,
                'invoices' => $invoices->get($order->id, collect())
                    ->take(self::INVOICE_LIMIT)
                    ->map(fn (Invoice $invoice) => [
                        'invoice_no' => $invoice->invoice_no,
                        'type' => $invoice->type,
                        'date' => $invoice->created_at?->format('Y-m-d'),
                        'grand_total' => $invoicePricesVisible ? (float) $invoice->grand_total : null,
                        'total_paid' => $invoicePricesVisible ? (float) $invoice->total_paid : null,
                        'unpaid_balance' => $invoicePricesVisible ? (float) $invoice->unpaid_balance : null,
                    ])
                    ->values()
                    ->all(),
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function legalItem(Product $product, string $type): array
    {
        $start = $product->{$type.'_start_date'};
        $end = $product->{$type.'_end_date'};
        $attachment = $product->{$type.'_attachment'};

        return [
            'no' => $product->{'no_'.$type},
            'start_date' => $start?->format('Y-m-d'),
            'end_date' => $end?->format('Y-m-d'),
            'has_attachment' => $attachment !== null,
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'product_id' => $schema->integer()
                ->description('Product ID from list_products.'),
            'section' => $schema->string()
                ->enum([...self::SECTIONS, 'all'])
                ->default('all')
                ->description('Monitoring section to return. Default all returns every section with capped lists.'),
            'history_limit' => $schema->integer()
                ->default(10)
                ->description('Max legal history rows per BPOM/halal/kemenkes section (1-25).'),
        ];
    }
}
