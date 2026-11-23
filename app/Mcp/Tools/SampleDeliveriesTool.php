<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Global\MasterDataAggregate;
use App\Mcp\Global\MasterDataQuery;
use App\Models\SampleDelivery;
use App\Models\SampleDeliveryItem;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('sample_deliveries')]
#[Description('Single tool for ERP Surat Jalan Sampel (sample deliveries). Header section (default): paginated list, one delivery by sample_delivery_id with its items, SQL COUNT, and grouped counts by status/customer/sender. Item section (section=item or an item-only filter): paginated sample delivery item rows, one row by sample_delivery_item_id, and grouped counts by status/approved/formula/delivery. Requires view delivery notes or view delivery monitoring. Replaces list_sample_deliveries and list_sample_delivery_items.')]
#[IsReadOnly]
class SampleDeliveriesTool extends Tool
{
    private const HEADER_GROUPS = [
        'status' => ['column' => 't_sample_delivery.status_delivery'],
        'customer' => ['column' => 't_sample_delivery.customer_id', 'label_table' => 'm_customer', 'label_column' => 'nama_customer'],
        'sender' => ['column' => 't_sample_delivery.sender_id', 'label_table' => 'm_employee', 'label_column' => 'name'],
    ];

    private const ITEM_GROUPS = [
        'status' => ['column' => 't_sample_delivery_item.status_item'],
        'approved' => ['column' => 't_sample_delivery_item.is_approved'],
        'formula' => ['column' => 't_sample_delivery_item.formula_id', 'label_table' => 't_formula', 'label_column' => 'formula_no'],
        'delivery' => ['column' => 't_sample_delivery_item.delivery_id', 'label_table' => 't_sample_delivery', 'label_column' => 'sj_no'],
    ];

    private const ITEM_HINTS = [
        'sample_delivery_item_id',
        'formula_id',
        'unit_id',
        'status_item',
        'is_approved',
    ];

    public function __construct(
        private readonly GlobalAccess $access,
        private readonly GlobalPagination $pagination,
        private readonly MasterDataQuery $lookup,
        private readonly MasterDataAggregate $aggregate,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->accessMode($user) !== null;
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user) {
            return Response::error('Unauthenticated.');
        }

        $accessMode = $this->accessMode($user);

        if ($accessMode === null) {
            return Response::error('You do not have permission to view sample deliveries.');
        }

        $section = $this->resolveSection($request);

        if ($section === null) {
            return Response::error('Unsupported section value. Use header or item.');
        }

        return $section === 'item'
            ? $this->handleItemSection($request, $accessMode)
            : $this->handleHeaderSection($request, $accessMode);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'section' => $schema->string()
                ->enum(['header', 'item'])
                ->description('Section to query. "header" (default) lists/counts Surat Jalan Sampel or returns one delivery by sample_delivery_id. "item" lists/counts delivery items or returns one row by sample_delivery_item_id. An item-only filter automatically selects the item section.'),
            'sample_delivery_id' => $schema->integer()
                ->description('In the header section, returns one delivery with its items. In section=item, filters item rows by delivery ID.'),
            'sample_delivery_item_id' => $schema->integer()
                ->description('Returns one sample delivery item row by ID. Automatically selects the item section.'),
            'sj_no' => $schema->string()
                ->description('Exact Surat Jalan Sampel number (t_sample_delivery.sj_no). Available in both sections.'),
            'q' => $schema->string()
                ->description('Prefix search on sj_no (indexed, no leading wildcard). Available in both sections.'),
            'search' => $schema->string()
                ->description('Header: searches sj_no, receiver name, customer name, and sender name. Item: searches remark, formula number/product name, and sj_no.'),
            'customer_id' => $schema->integer()
                ->description('Header section: filter by exact customer ID (from list_customers).'),
            'sender_id' => $schema->integer()
                ->description('Header section: filter by exact sender employee ID (from list_employees).'),
            'status_delivery' => $schema->string()
                ->description('Header section: filter by exact delivery status (draft, sent, received, revision, cancelled).'),
            'delivery_date_from' => $schema->string()
                ->description('Header section: delivery date on or after this date (Y-m-d).'),
            'delivery_date_to' => $schema->string()
                ->description('Header section: delivery date on or before this date (Y-m-d).'),
            'formula_id' => $schema->integer()
                ->description('Item section: filter by exact formula ID (from formulas). Automatically selects the item section.'),
            'unit_id' => $schema->integer()
                ->description('Item section: filter by exact UOM ID (from list_uoms). Automatically selects the item section.'),
            'status_item' => $schema->string()
                ->description('Item section: filter by exact item status (pending, received, revision, cancelled). Automatically selects the item section.'),
            'is_approved' => $schema->boolean()
                ->description('Item section: filter by approved flag. Automatically selects the item section.'),
            'date_from' => $schema->string()
                ->description('Item section: item date on or after this date (Y-m-d).'),
            'date_to' => $schema->string()
                ->description('Item section: item date on or before this date (Y-m-d).'),
            'group_by' => $schema->string()
                ->enum(['total', ...array_unique(array_merge(array_keys(self::HEADER_GROUPS), array_keys(self::ITEM_GROUPS)))])
                ->default('total')
                ->description('Aggregation. "total" returns one COUNT. Header: status/customer/sender. Item: status/approved/formula/delivery.'),
            'count_only' => $schema->boolean()
                ->default(false)
                ->description('Return only the SQL COUNT for the current section and filters.'),
            'count_limit' => $schema->integer()
                ->default(25)
                ->description('Maximum number of grouped count rows (capped at '.MasterDataAggregate::MAX_GROUPS.').'),
            'page' => $schema->integer()
                ->default(1)
                ->description('Page number, starting at 1. Pages beyond the configured row window are rejected.'),
            'per_page' => $schema->integer()
                ->default(10)
                ->description('Rows per page. Capped at the configured maximum (25 by default).'),
        ];
    }

    private function accessMode(User $user): ?string
    {
        if ($this->access->deliveryNotes($user)) {
            return 'delivery';
        }

        if ($this->access->deliveryMonitoring($user)) {
            return 'monitoring';
        }

        return null;
    }

    private function resolveSection(Request $request): ?string
    {
        $section = strtolower((string) ($request->get('section') ?? ''));

        if ($section !== '') {
            return in_array($section, ['header', 'item'], true) ? $section : null;
        }

        foreach (self::ITEM_HINTS as $key) {
            $value = $request->get($key);

            if ($value !== null && $value !== '') {
                return 'item';
            }
        }

        return 'header';
    }

    private function handleHeaderSection(Request $request, string $accessMode): Response|ResponseFactory
    {
        $deliveryId = $this->numericId($request, 'sample_delivery_id');

        if ($deliveryId === false) {
            return Response::error('A numeric sample_delivery_id is required.');
        }

        $query = $this->headerQuery();
        $this->applyHeaderFilters($query, $request);
        $filters = $this->headerFilters($request);

        if ($deliveryId !== null && ! $this->wantsCount($request)) {
            $delivery = $query->with([
                'items.formula.sampleRequest:id,created_at',
                'items.unit:id,name,symbol',
                'items.feedbackBy:id,name',
            ])->find($deliveryId);

            if ($delivery === null) {
                return Response::error('Sample delivery not found.');
            }

            return Response::structured([
                'data' => $this->formatHeader($delivery, true),
                'meta' => [
                    'section' => 'header',
                    'access_mode' => $accessMode,
                    'filters' => $filters,
                ],
            ]);
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        if ($this->wantsCount($request)) {
            return $this->aggregateResponse($request, 'header', $query, self::HEADER_GROUPS, $filters, $accessMode);
        }

        $paginator = $query
            ->orderBy('t_sample_delivery.id', 'desc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        $data = collect($paginator->items())
            ->map(fn (SampleDelivery $delivery) => $this->formatHeader($delivery, false))
            ->values()
            ->all();

        return Response::structured([
            'data' => $data,
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'section' => 'header',
                'access_mode' => $accessMode,
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ]);
    }

    private function handleItemSection(Request $request, string $accessMode): Response|ResponseFactory
    {
        $itemId = $this->numericId($request, 'sample_delivery_item_id');

        if ($itemId === false) {
            return Response::error('A numeric sample_delivery_item_id is required.');
        }

        $query = $this->itemQuery();
        $this->applyItemFilters($query, $request);
        $filters = $this->itemFilters($request);

        if ($itemId !== null && ! $this->wantsCount($request)) {
            $item = $query->find($itemId);

            if ($item === null) {
                return Response::error('Sample delivery item not found.');
            }

            return Response::structured([
                'data' => $this->formatItem($item),
                'meta' => [
                    'section' => 'item',
                    'access_mode' => $accessMode,
                    'filters' => $filters,
                ],
            ]);
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        if ($this->wantsCount($request)) {
            return $this->aggregateResponse($request, 'item', $query, self::ITEM_GROUPS, $filters, $accessMode);
        }

        $paginator = $query
            ->orderBy('t_sample_delivery_item.id', 'desc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        $data = collect($paginator->items())
            ->map(fn (SampleDeliveryItem $item) => $this->formatItem($item))
            ->values()
            ->all();

        return Response::structured([
            'data' => $data,
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'section' => 'item',
                'access_mode' => $accessMode,
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ]);
    }

    private function headerQuery(): Builder
    {
        return SampleDelivery::query()
            ->select([
                't_sample_delivery.id',
                't_sample_delivery.sj_no',
                't_sample_delivery.delivery_date',
                't_sample_delivery.customer_id',
                't_sample_delivery.sender_id',
                't_sample_delivery.receiver_name',
                't_sample_delivery.delivery_address',
                't_sample_delivery.status_delivery',
                't_sample_delivery.created_at',
                't_sample_delivery.updated_at',
            ])
            ->with([
                'customer:id,nama_customer',
                'sender:id,name',
            ])
            ->withCount('items');
    }

    private function itemQuery(): Builder
    {
        return SampleDeliveryItem::query()
            ->select([
                't_sample_delivery_item.id',
                't_sample_delivery_item.delivery_id',
                't_sample_delivery_item.formula_id',
                't_sample_delivery_item.unit_id',
                't_sample_delivery_item.date',
                't_sample_delivery_item.netto_custom',
                't_sample_delivery_item.qty_send',
                't_sample_delivery_item.remark_item',
                't_sample_delivery_item.status_item',
                't_sample_delivery_item.feedback_notes',
                't_sample_delivery_item.feedback_date',
                't_sample_delivery_item.feedback_by',
                't_sample_delivery_item.is_approved',
                't_sample_delivery_item.created_at',
                't_sample_delivery_item.updated_at',
            ])
            ->with([
                'delivery:id,sj_no,status_delivery',
                'formula:id,formula_no,product_name',
                'formula.sampleRequest:id,created_at',
                'unit:id,name,symbol',
                'feedbackBy:id,name',
            ]);
    }

    private function applyHeaderFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'sample_delivery_id', 't_sample_delivery.id');
        $this->lookup->equal($query, $request, 'customer_id', 't_sample_delivery.customer_id');
        $this->lookup->equal($query, $request, 'sender_id', 't_sample_delivery.sender_id');
        $this->lookup->equal($query, $request, 'status_delivery', 't_sample_delivery.status_delivery');

        $sjNo = $this->lookup->text($request->get('sj_no'));

        if ($sjNo !== null) {
            $query->where('t_sample_delivery.sj_no', $sjNo);
        }

        $prefix = $this->lookup->prefix($request->get('q'));

        if ($prefix !== null) {
            $query->where('t_sample_delivery.sj_no', 'like', $prefix);
        }

        $dateFrom = $this->lookup->text($request->get('delivery_date_from'));

        if ($dateFrom !== null) {
            $query->whereDate('t_sample_delivery.delivery_date', '>=', $dateFrom);
        }

        $dateTo = $this->lookup->text($request->get('delivery_date_to'));

        if ($dateTo !== null) {
            $query->whereDate('t_sample_delivery.delivery_date', '<=', $dateTo);
        }

        $search = $this->lookup->text($request->get('search'));

        if ($search !== null) {
            $pattern = '%'.$search.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('t_sample_delivery.sj_no', 'like', $pattern)
                    ->orWhere('t_sample_delivery.receiver_name', 'like', $pattern)
                    ->orWhereHas('customer', fn (Builder $customer) => $customer->where('nama_customer', 'like', $pattern))
                    ->orWhereHas('sender', fn (Builder $sender) => $sender->where('name', 'like', $pattern));
            });
        }
    }

    private function applyItemFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'sample_delivery_id', 't_sample_delivery_item.delivery_id');
        $this->lookup->equal($query, $request, 'sample_delivery_item_id', 't_sample_delivery_item.id');
        $this->lookup->equal($query, $request, 'formula_id', 't_sample_delivery_item.formula_id');
        $this->lookup->equal($query, $request, 'unit_id', 't_sample_delivery_item.unit_id');
        $this->lookup->equal($query, $request, 'status_item', 't_sample_delivery_item.status_item');
        $this->lookup->boolean($query, $request, 'is_approved', 't_sample_delivery_item.is_approved');

        $sjNo = $this->lookup->text($request->get('sj_no'));

        if ($sjNo !== null) {
            $query->whereHas('delivery', fn (Builder $delivery) => $delivery->where('sj_no', $sjNo));
        }

        $prefix = $this->lookup->prefix($request->get('q'));

        if ($prefix !== null) {
            $query->whereHas('delivery', fn (Builder $delivery) => $delivery->where('sj_no', 'like', $prefix));
        }

        $dateFrom = $this->lookup->text($request->get('date_from'));

        if ($dateFrom !== null) {
            $query->whereDate('t_sample_delivery_item.date', '>=', $dateFrom);
        }

        $dateTo = $this->lookup->text($request->get('date_to'));

        if ($dateTo !== null) {
            $query->whereDate('t_sample_delivery_item.date', '<=', $dateTo);
        }

        $search = $this->lookup->text($request->get('search'));

        if ($search !== null) {
            $pattern = '%'.$search.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('t_sample_delivery_item.remark_item', 'like', $pattern)
                    ->orWhereHas('formula', function (Builder $formula) use ($pattern): void {
                        $formula->where('formula_no', 'like', $pattern)
                            ->orWhere('product_name', 'like', $pattern);
                    })
                    ->orWhereHas('delivery', fn (Builder $delivery) => $delivery->where('sj_no', 'like', $pattern));
            });
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $groups
     * @param  array<string, mixed>  $filters
     */
    private function aggregateResponse(
        Request $request,
        string $section,
        Builder $query,
        array $groups,
        array $filters,
        string $accessMode
    ): Response|ResponseFactory {
        $groupBy = strtolower((string) ($this->lookup->text($request->get('group_by')) ?: 'total'));

        if ($groupBy !== 'total' && ! array_key_exists($groupBy, $groups)) {
            return Response::error('Unsupported group_by value for section '.$section.'. Use total, '.implode(', ', array_keys($groups)).'.');
        }

        $countQuery = (clone $query)->withoutEagerLoads();
        $total = $this->aggregate->total($countQuery);
        $limit = (int) ($request->get('count_limit') ?: 25);

        if ($groupBy === 'total') {
            $data = [['key' => 'total', 'label' => 'Total', 'count' => $total]];
            $truncated = false;
        } else {
            $grouped = $this->aggregate->group($countQuery, $groupBy, $groups[$groupBy], $limit);
            $data = $grouped['data'];
            $truncated = $grouped['truncated'];
        }

        return Response::structured([
            'data' => $data,
            'meta' => [
                'count_only' => true,
                'section' => $section,
                'access_mode' => $accessMode,
                'total' => $total,
                'group_by' => $groupBy,
                'returned' => count($data),
                'truncated' => $truncated,
                'count_limit' => $limit,
                'limits' => ['max_groups' => MasterDataAggregate::MAX_GROUPS],
                'filters' => $filters,
            ],
        ]);
    }

    private function wantsCount(Request $request): bool
    {
        return ($request->get('group_by') !== null && $request->get('group_by') !== '')
            || filter_var($request->get('count_only'), FILTER_VALIDATE_BOOLEAN);
    }

    private function numericId(Request $request, string $parameter): int|false|null
    {
        $value = $request->get($parameter);

        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (int) $value : false;
    }

    /**
     * @return array<string, mixed>
     */
    private function headerFilters(Request $request): array
    {
        return [
            'sample_delivery_id' => $request->get('sample_delivery_id'),
            'sj_no' => $this->lookup->text($request->get('sj_no')),
            'q' => $this->lookup->text($request->get('q')),
            'search' => $this->lookup->text($request->get('search')),
            'customer_id' => $request->get('customer_id'),
            'sender_id' => $request->get('sender_id'),
            'status_delivery' => $request->get('status_delivery'),
            'delivery_date_from' => $this->lookup->text($request->get('delivery_date_from')),
            'delivery_date_to' => $this->lookup->text($request->get('delivery_date_to')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function itemFilters(Request $request): array
    {
        return [
            'sample_delivery_item_id' => $request->get('sample_delivery_item_id'),
            'sample_delivery_id' => $request->get('sample_delivery_id'),
            'sj_no' => $this->lookup->text($request->get('sj_no')),
            'q' => $this->lookup->text($request->get('q')),
            'search' => $this->lookup->text($request->get('search')),
            'formula_id' => $request->get('formula_id'),
            'unit_id' => $request->get('unit_id'),
            'status_item' => $request->get('status_item'),
            'is_approved' => $request->get('is_approved'),
            'date_from' => $this->lookup->text($request->get('date_from')),
            'date_to' => $this->lookup->text($request->get('date_to')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatHeader(SampleDelivery $delivery, bool $includeItems): array
    {
        $items = $includeItems
            ? $delivery->items->sortBy('id')->map(fn (SampleDeliveryItem $item) => $this->formatItem($item))->values()->all()
            : null;

        return [
            'id' => $delivery->id,
            'sj_no' => $delivery->sj_no,
            'delivery_date' => $delivery->delivery_date?->format('Y-m-d'),
            'formatted_delivery_date' => $delivery->getFormattedDeliveryDateAttribute(),
            'customer_id' => $delivery->customer_id,
            'customer_name' => $delivery->customer?->nama_customer,
            'sender_id' => $delivery->sender_id,
            'sender_name' => $delivery->sender?->name,
            'receiver_name' => $delivery->receiver_name,
            'delivery_address' => $delivery->delivery_address,
            'status_delivery' => $delivery->status_delivery,
            'status_label' => $delivery->getStatusLabelAttribute(),
            'status_color' => $delivery->getStatusColorAttribute(),
            'items_count' => $delivery->items_count !== null
                ? (int) $delivery->items_count
                : ($includeItems ? count($items ?? []) : null),
            'items' => $items,
            'created_at' => $delivery->created_at?->toIso8601String(),
            'updated_at' => $delivery->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatItem(Model $item): array
    {
        /** @var SampleDeliveryItem $item */
        $requestDate = $item->formula?->sampleRequest?->created_at;

        return [
            'id' => $item->id,
            'delivery_id' => $item->delivery_id,
            'sj_no' => $item->delivery?->sj_no,
            'formula_id' => $item->formula_id,
            'formula_no' => $item->formula?->formula_no,
            'formula_product_name' => $item->formula?->product_name,
            'unit_id' => $item->unit_id,
            'unit_name' => $item->unit?->name,
            'unit_symbol' => $item->unit?->symbol,
            'date' => $item->date?->format('Y-m-d'),
            'netto_custom' => $item->netto_custom !== null ? (float) $item->netto_custom : null,
            'formatted_netto' => $item->getFormattedNettoAttribute(),
            'qty_send' => $item->qty_send !== null ? (int) $item->qty_send : null,
            'formatted_qty' => $item->getFormattedQtyAttribute(),
            'remark_item' => $item->remark_item,
            'status_item' => $item->status_item,
            'status_label' => $item->getStatusLabelAttribute(),
            'status_color' => $item->getStatusColorAttribute(),
            'feedback_notes' => $item->feedback_notes,
            'feedback_date' => $item->feedback_date?->toIso8601String(),
            'feedback_by' => $item->feedback_by,
            'feedback_by_name' => $item->feedbackBy?->name,
            'is_approved' => (bool) $item->is_approved,
            'formula_info' => $item->formula ? [
                'formula_no' => $item->formula->formula_no,
                'product_name' => $item->formula->product_name,
                'request_date' => $requestDate?->format('d/m/Y'),
                'unit' => $item->unit ? ($item->unit->symbol ?: $item->unit->name) : 'unit',
            ] : null,
            'created_at' => $item->created_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];
    }
}
