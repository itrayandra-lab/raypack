<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\DeliveryNoteTracking;
use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Global\MasterDataAggregate;
use App\Mcp\Global\MasterDataQuery;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\DeliveryNoteSignoff;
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

#[Name('delivery_notes')]
#[Description('Single read-only tool for ERP delivery notes (surat jalan). section=header lists delivery notes with company, customer, PO, items and signoffs; section=item lists delivery note items; section=signoff lists signoff history; section=tracking traces SJ -> PO -> invoice per PO (payment_status=belum_lunas answers "PO sudah dikirim tapi belum lunas"). Supports SQL COUNT and whitelisted GROUP BY aggregates per section. Requires view delivery notes. Replaces list_delivery_notes, get_delivery_note, list_delivery_note_items, and list_delivery_note_signoffs.')]
#[IsReadOnly]
class DeliveryNotesTool extends Tool
{
    private const SECTIONS = ['header', 'item', 'signoff', 'tracking'];

    /** @var array<string, array<string, mixed>> */
    private const HEADER_GROUPS = [
        'status' => ['column' => 't_delivery_note.status'],
        'category_code' => ['column' => 't_delivery_note.category_code'],
        'company' => ['column' => 't_delivery_note.company_id', 'label_table' => 'm_company', 'label_column' => 'nama'],
        'customer' => ['column' => 't_delivery_note.customer_id', 'label_table' => 'm_customer', 'label_column' => 'nama_customer'],
        'po' => ['column' => 't_delivery_note.po_id', 'label_table' => 't_purchase_orders', 'label_column' => 'po_number'],
    ];

    /** @var array<string, array<string, mixed>> */
    private const ITEM_GROUPS = [
        'item_type' => ['column' => 't_delivery_note_item.item_type'],
        'delivery_note' => ['column' => 't_delivery_note_item.delivery_note_id', 'label_table' => 't_delivery_note', 'label_column' => 'sj_no'],
        'product' => ['column' => 't_delivery_note_item.product_id', 'label_table' => 'm_products', 'label_column' => 'name'],
    ];

    /** @var array<string, array<string, mixed>> */
    private const SIGNOFF_GROUPS = [
        'role' => ['column' => 't_delivery_note_signoffs.role'],
        'sign_status' => ['column' => 't_delivery_note_signoffs.sign_status'],
        'sign_method' => ['column' => 't_delivery_note_signoffs.sign_method'],
        'delivery_note' => ['column' => 't_delivery_note_signoffs.delivery_note_id', 'label_table' => 't_delivery_note', 'label_column' => 'sj_no'],
    ];

    /** Order matters: the first matching hint selects the section. */
    private const HINT_SECTIONS = [
        'payment_status' => 'tracking',
        'has_invoice' => 'tracking',
        'po_date_from' => 'tracking',
        'po_date_to' => 'tracking',
        'delivery_note_signoff_id' => 'signoff',
        'role' => 'signoff',
        'sign_status' => 'signoff',
        'sign_method' => 'signoff',
        'signed_by' => 'signoff',
        'delivery_note_item_id' => 'item',
        'item_type' => 'item',
        'product_id' => 'item',
        'batch_no' => 'item',
        'delivery_note_id' => 'header',
        'sj_no' => 'header',
        'order_number' => 'header',
        'po_id' => 'header',
        'company_id' => 'header',
        'customer_id' => 'header',
        'status' => 'header',
        'category_code' => 'header',
        'delivery_date_from' => 'header',
        'delivery_date_to' => 'header',
    ];

    /** @var array<string, array<string, array<string, mixed>>> */
    private const GROUPS_BY_SECTION = [
        'header' => self::HEADER_GROUPS,
        'item' => self::ITEM_GROUPS,
        'signoff' => self::SIGNOFF_GROUPS,
    ];

    /** @var array<string, string> */
    private const ID_PARAMETERS = [
        'header' => 'delivery_note_id',
        'item' => 'delivery_note_item_id',
        'signoff' => 'delivery_note_signoff_id',
    ];

    /** @var array<string, string> */
    private const ORDER_COLUMNS = [
        'header' => 't_delivery_note.sj_no',
        'item' => 't_delivery_note_item.row_number',
        'signoff' => 't_delivery_note_signoffs.order',
    ];

    public function __construct(
        private readonly GlobalAccess $access,
        private readonly GlobalPagination $pagination,
        private readonly MasterDataQuery $lookup,
        private readonly MasterDataAggregate $aggregate,
        private readonly DeliveryNoteTracking $tracking,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->access->deliveryNotes($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if ($user === null) {
            return Response::error('Unauthenticated.');
        }

        if (! $this->access->deliveryNotes($user)) {
            return Response::error('You do not have permission to view delivery notes.');
        }

        $section = $this->resolveSection($request);

        if ($section === null) {
            return Response::error('Unsupported section value. Use '.implode(', ', self::SECTIONS).'.');
        }

        return match ($section) {
            'item' => $this->handleSection($request, 'item'),
            'signoff' => $this->handleSection($request, 'signoff'),
            'tracking' => $this->handleTracking($request),
            default => $this->handleSection($request, 'header'),
        };
    }

    private function handleTracking(Request $request): Response|ResponseFactory
    {
        $payload = $this->tracking->build($request);

        if (isset($payload['error'])) {
            return Response::error((string) $payload['error']);
        }

        return Response::structured([
            'data' => $payload['data'] ?? [],
            'meta' => array_merge(['section' => 'tracking'], $payload['meta'] ?? []),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'section' => $schema->string()
                ->enum(self::SECTIONS)
                ->default('header')
                ->description('Section to query: header (default, delivery notes with company/customer/PO/items/signoffs), item (delivery note items), signoff (signoff history), or tracking (SJ -> PO -> invoice per PO; use payment_status=belum_lunas for "PO sudah dikirim tapi belum lunas"). A filter unique to a section selects that section automatically.'),

            'delivery_note_id' => $schema->integer()
                ->description('header section: returns one delivery note with items and signoffs. Also filters item and signoff sections.'),
            'delivery_note_item_id' => $schema->integer()
                ->description('item section: returns one delivery note item.'),
            'delivery_note_signoff_id' => $schema->integer()
                ->description('signoff section: returns one signoff record.'),
            'id' => $schema->integer()
                ->description('Backward-compatible alias for the section detail ID (delivery_note_id / delivery_note_item_id / delivery_note_signoff_id).'),

            'sj_no' => $schema->string()
                ->description('header section: exact surat jalan number.'),
            'order_number' => $schema->string()
                ->description('header section: exact order number.'),
            'company_id' => $schema->integer()
                ->description('header section: filter by company ID.'),
            'customer_id' => $schema->integer()
                ->description('header section: filter by customer ID.'),
            'po_id' => $schema->integer()
                ->description('header section: filter by purchase order ID.'),
            'status' => $schema->string()
                ->description('header section: exact status (draft, warehouse, qc, driver, received, pending, cancelled).'),
            'category_code' => $schema->string()
                ->description('header section: exact surat jalan category code.'),
            'delivery_date_from' => $schema->string()
                ->description('header section: delivery date on or after this date (Y-m-d).'),
            'delivery_date_to' => $schema->string()
                ->description('header section: delivery date on or before this date (Y-m-d).'),

            'item_type' => $schema->string()
                ->description('item section: exact item type.'),
            'product_id' => $schema->integer()
                ->description('item section: filter by product ID.'),
            'batch_no' => $schema->string()
                ->description('item section: exact batch number.'),

            'role' => $schema->string()
                ->description('signoff section: exact signoff role (pengirim, gudang, qc, driver, penerima).'),
            'sign_status' => $schema->string()
                ->description('signoff section: exact sign status (pending, approved, rejected).'),
            'sign_method' => $schema->string()
                ->description('signoff section: exact sign method.'),
            'signed_by' => $schema->integer()
                ->description('signoff section: filter by signing user ID.'),
            'has_photo' => $schema->boolean()
                ->description('signoff section: filter by presence of a photo.'),

            'payment_status' => $schema->string()
                ->enum([...DeliveryNoteTracking::PAYMENT_STATUSES, 'belum lunas', 'lunas', 'sebagian', 'belum_bayar', 'belum ditagih'])
                ->description('tracking section: all (default), belum_lunas (invoice billable dengan sisa tagihan > 0, mencakup unpaid dan partial), unpaid, partial, paid, atau no_invoice. Indonesia: "belum lunas", "lunas", "sebagian".'),
            'has_invoice' => $schema->boolean()
                ->description('tracking section: only PO with (true) or without (false) a billable invoice.'),
            'po_date_from' => $schema->string()
                ->description('tracking section: PO date on or after this date (Y-m-d).'),
            'po_date_to' => $schema->string()
                ->description('tracking section: PO date on or before this date (Y-m-d).'),

            'q' => $schema->string()
                ->description('Prefix search: header = sj_no, item = nama_produk, signoff = role.'),
            'name' => $schema->string()
                ->description('Backward-compatible alias for q.'),
            'search' => $schema->string()
                ->description('Broader search across sj_no, order number, customer, product, or signoff name depending on section.'),

            'group_by' => $schema->string()
                ->enum(['total', ...array_unique(array_merge(
                    array_keys(self::HEADER_GROUPS),
                    array_keys(self::ITEM_GROUPS),
                    array_keys(self::SIGNOFF_GROUPS),
                    ['supplier', 'department'],
                ))])
                ->default('total')
                ->description('SQL GROUP BY aggregate. Available keys depend on the section: header = total, status, category_code, company, customer, po; item = total, item_type, delivery_note, product; signoff = total, role, sign_status, sign_method, delivery_note; tracking = total, status, customer, supplier, company, department.'),
            'count_by' => $schema->string()
                ->description('Backward-compatible alias for group_by.'),
            'count_only' => $schema->boolean()
                ->default(false)
                ->description('Return only the SQL COUNT for the current section and filters. No rows are scanned or returned.'),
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

    private function resolveSection(Request $request): ?string
    {
        $section = strtolower((string) ($request->get('section') ?? ''));

        if ($section !== '') {
            return in_array($section, self::SECTIONS, true) ? $section : null;
        }

        foreach (self::HINT_SECTIONS as $key => $hintSection) {
            $value = $request->get($key);

            if ($value !== null && $value !== '') {
                return $hintSection;
            }
        }

        return 'header';
    }

    private function handleSection(Request $request, string $section): Response|ResponseFactory
    {
        $detailId = $this->detailId($request, self::ID_PARAMETERS[$section]);

        if ($detailId === false) {
            return Response::error('A numeric '.self::ID_PARAMETERS[$section].' is required.');
        }

        $query = $this->query($section);
        $this->applyFilters($query, $request, $section);
        $filters = $this->filters($request, $section);

        if ($detailId !== null && ! $this->wantsCount($request)) {
            if ($section === 'header') {
                $query->with(['items.product', 'items.uom', 'signoffs.signedBy']);
            }

            $row = $query->find($detailId);

            if ($row === null) {
                return Response::error('Delivery note '.($section === 'header' ? '' : $section.' ').'record not found.');
            }

            return Response::structured([
                'data' => $this->format($row, $section, true),
                'meta' => ['section' => $section, 'filters' => $filters],
            ]);
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        if ($this->wantsCount($request)) {
            return $this->aggregateResponse($request, $section, $query, $filters);
        }

        $paginator = $query
            ->orderBy(self::ORDER_COLUMNS[$section], 'asc')
            ->orderBy($this->qualifiedId($section), 'asc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        return Response::structured([
            'data' => collect($paginator->items())
                ->map(fn (Model $row) => $this->format($row, $section, false))
                ->values()
                ->all(),
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'section' => $section,
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ]);
    }

    private function query(string $section): Builder
    {
        return match ($section) {
            'item' => DeliveryNoteItem::query()
                ->select([
                    't_delivery_note_item.id',
                    't_delivery_note_item.delivery_note_id',
                    't_delivery_note_item.row_number',
                    't_delivery_note_item.item_type',
                    't_delivery_note_item.item_id',
                    't_delivery_note_item.product_id',
                    't_delivery_note_item.nama_produk',
                    't_delivery_note_item.na_number',
                    't_delivery_note_item.qty_po',
                    't_delivery_note_item.qty',
                    't_delivery_note_item.uom_id',
                    't_delivery_note_item.qty_dispatched',
                    't_delivery_note_item.batch_no',
                    't_delivery_note_item.keterangan',
                    't_delivery_note_item.created_at',
                    't_delivery_note_item.updated_at',
                ])
                ->with([
                    'deliveryNote:id,sj_no,status',
                    'product:id,name,sku_code',
                    'uom:id,name,symbol',
                ]),
            'signoff' => DeliveryNoteSignoff::query()
                ->select([
                    't_delivery_note_signoffs.id',
                    't_delivery_note_signoffs.delivery_note_id',
                    't_delivery_note_signoffs.role',
                    't_delivery_note_signoffs.sign_status',
                    't_delivery_note_signoffs.signed_by',
                    't_delivery_note_signoffs.signed_name',
                    't_delivery_note_signoffs.employee_no',
                    't_delivery_note_signoffs.verification_code',
                    't_delivery_note_signoffs.signed_at',
                    't_delivery_note_signoffs.photo',
                    't_delivery_note_signoffs.sign_method',
                    't_delivery_note_signoffs.note',
                    't_delivery_note_signoffs.order',
                    't_delivery_note_signoffs.created_at',
                    't_delivery_note_signoffs.updated_at',
                ])
                ->with([
                    'deliveryNote:id,sj_no,status',
                    'signedBy:id,name',
                ]),
            default => DeliveryNote::query()
                ->select([
                    't_delivery_note.id',
                    't_delivery_note.company_id',
                    't_delivery_note.sj_no',
                    't_delivery_note.order_number',
                    't_delivery_note.po_id',
                    't_delivery_note.po_date',
                    't_delivery_note.category_code',
                    't_delivery_note.delivery_date',
                    't_delivery_note.customer_id',
                    't_delivery_note.customer_address_id',
                    't_delivery_note.address_name',
                    't_delivery_note.delivery_address',
                    't_delivery_note.phone_number',
                    't_delivery_note.receiver_name',
                    't_delivery_note.sender_id',
                    't_delivery_note.status',
                    't_delivery_note.note',
                    't_delivery_note.created_by',
                    't_delivery_note.updated_by',
                    't_delivery_note.created_at',
                    't_delivery_note.updated_at',
                ])
                ->with([
                    'company:id,nama',
                    'customer:id,nama_customer',
                    'po:id,po_number',
                    'customerAddress:id,name,address',
                    'sender:id,name',
                    'creator:id,name',
                    'updater:id,name',
                ])
                ->withCount(['items', 'signoffs']),
        };
    }

    private function applyFilters(Builder $query, Request $request, string $section): void
    {
        if ($section === 'header') {
            $this->lookup->equal($query, $request, 'delivery_note_id', 't_delivery_note.id');
            $this->lookup->equal($query, $request, 'id', 't_delivery_note.id');
            $this->lookup->equal($query, $request, 'sj_no', 't_delivery_note.sj_no');
            $this->lookup->equal($query, $request, 'order_number', 't_delivery_note.order_number');
            $this->lookup->equal($query, $request, 'company_id', 't_delivery_note.company_id');
            $this->lookup->equal($query, $request, 'customer_id', 't_delivery_note.customer_id');
            $this->lookup->equal($query, $request, 'status', 't_delivery_note.status');
            $this->lookup->equal($query, $request, 'category_code', 't_delivery_note.category_code');
            $this->lookup->equal($query, $request, 'po_id', 't_delivery_note.po_id');

            $deliveryFrom = $this->lookup->text($request->get('delivery_date_from'));

            if ($deliveryFrom !== null) {
                $query->whereDate('t_delivery_note.delivery_date', '>=', $deliveryFrom);
            }

            $deliveryTo = $this->lookup->text($request->get('delivery_date_to'));

            if ($deliveryTo !== null) {
                $query->whereDate('t_delivery_note.delivery_date', '<=', $deliveryTo);
            }

            $prefix = $this->lookup->prefix($request->get('q') ?? $request->get('name'));

            if ($prefix !== null) {
                $query->where('t_delivery_note.sj_no', 'like', $prefix);
            }

            $search = $this->lookup->text($request->get('search'));

            if ($search !== null) {
                $pattern = '%'.$search.'%';

                $query->where(function (Builder $query) use ($pattern): void {
                    $query->where('t_delivery_note.sj_no', 'like', $pattern)
                        ->orWhere('t_delivery_note.order_number', 'like', $pattern)
                        ->orWhere('t_delivery_note.note', 'like', $pattern)
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->where('nama_customer', 'like', $pattern))
                        ->orWhereHas('po', fn (Builder $po) => $po->where('po_number', 'like', $pattern));
                });
            }

            return;
        }

        $this->lookup->equal($query, $request, 'delivery_note_id', $section === 'item'
            ? 't_delivery_note_item.delivery_note_id'
            : 't_delivery_note_signoffs.delivery_note_id');

        if ($section === 'item') {
            $this->lookup->equal($query, $request, 'delivery_note_item_id', 't_delivery_note_item.id');
            $this->lookup->equal($query, $request, 'id', 't_delivery_note_item.id');
            $this->lookup->equal($query, $request, 'item_type', 't_delivery_note_item.item_type');
            $this->lookup->equal($query, $request, 'product_id', 't_delivery_note_item.product_id');
            $this->lookup->equal($query, $request, 'batch_no', 't_delivery_note_item.batch_no');

            $prefix = $this->lookup->prefix($request->get('q') ?? $request->get('name'));

            if ($prefix !== null) {
                $query->where('t_delivery_note_item.nama_produk', 'like', $prefix);
            }

            $search = $this->lookup->text($request->get('search'));

            if ($search !== null) {
                $pattern = '%'.$search.'%';

                $query->where(function (Builder $query) use ($pattern): void {
                    $query->where('t_delivery_note_item.nama_produk', 'like', $pattern)
                        ->orWhere('t_delivery_note_item.na_number', 'like', $pattern)
                        ->orWhere('t_delivery_note_item.batch_no', 'like', $pattern)
                        ->orWhereHas('product', fn (Builder $product) => $product->where('name', 'like', $pattern));
                });
            }

            return;
        }

        $this->lookup->equal($query, $request, 'delivery_note_signoff_id', 't_delivery_note_signoffs.id');
        $this->lookup->equal($query, $request, 'id', 't_delivery_note_signoffs.id');
        $this->lookup->equal($query, $request, 'role', 't_delivery_note_signoffs.role');
        $this->lookup->equal($query, $request, 'sign_status', 't_delivery_note_signoffs.sign_status');
        $this->lookup->equal($query, $request, 'sign_method', 't_delivery_note_signoffs.sign_method');
        $this->lookup->equal($query, $request, 'signed_by', 't_delivery_note_signoffs.signed_by');

        $prefix = $this->lookup->prefix($request->get('q') ?? $request->get('name'));

        if ($prefix !== null) {
            $query->where('t_delivery_note_signoffs.role', 'like', $prefix);
        }

        $hasPhoto = $request->get('has_photo');

        if ($hasPhoto !== null && $hasPhoto !== '') {
            $query->whereNotNull('t_delivery_note_signoffs.photo');

            if (! filter_var($hasPhoto, FILTER_VALIDATE_BOOLEAN)) {
                $query->whereNull('t_delivery_note_signoffs.photo');
            }
        }

        $search = $this->lookup->text($request->get('search'));

        if ($search !== null) {
            $pattern = '%'.$search.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('t_delivery_note_signoffs.signed_name', 'like', $pattern)
                    ->orWhere('t_delivery_note_signoffs.role', 'like', $pattern)
                    ->orWhereHas('signedBy', fn (Builder $user) => $user->where('name', 'like', $pattern));
            });
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function aggregateResponse(
        Request $request,
        string $section,
        Builder $query,
        array $filters
    ): Response|ResponseFactory {
        $groups = self::GROUPS_BY_SECTION[$section];
        $groupBy = strtolower((string) ($this->lookup->text($request->get('group_by'))
            ?: $this->lookup->text($request->get('count_by'))
            ?: 'total'));

        if ($groupBy !== 'total' && ! array_key_exists($groupBy, $groups)) {
            return Response::error(sprintf(
                'Unsupported group_by "%s" for section %s. Available values: total, %s.',
                $groupBy,
                $section,
                implode(', ', array_keys($groups))
            ));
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

    /**
     * @return array<string, mixed>
     */
    private function format(Model $row, string $section, bool $includeRelations): array
    {
        return match ($section) {
            'item' => $this->formatItem($row),
            'signoff' => $this->formatSignoff($row),
            default => $this->formatHeader($row, $includeRelations),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function formatHeader(Model $row, bool $includeRelations): array
    {
        $data = [
            'id' => $row->id,
            'delivery_note_id' => $row->id,
            'company_id' => $row->company_id,
            'company_name' => $row->company?->nama,
            'sj_no' => $row->sj_no,
            'order_number' => $row->order_number,
            'po_id' => $row->po_id,
            'po_number' => $row->po?->po_number,
            'po_date' => $row->po_date?->format('Y-m-d'),
            'category_code' => $row->category_code,
            'category_label' => $row->getCategoryLabelAttribute(),
            'is_finish_good' => $row->isFinishGood(),
            'delivery_date' => $row->delivery_date?->format('Y-m-d'),
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'customer_address_id' => $row->customer_address_id,
            'customer_address_name' => $row->customerAddress?->name,
            'address_name' => $row->address_name,
            'delivery_address' => $row->delivery_address,
            'phone_number' => $row->phone_number,
            'receiver_name' => $row->receiver_name,
            'sender_id' => $row->sender_id,
            'sender_name' => $row->sender?->name,
            'status' => $row->status,
            'status_label' => $row->getStatusLabelAttribute(),
            'note' => $row->note,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'updater_name' => $row->updater?->name,
            'items_count' => (int) ($row->items_count ?? 0),
            'signoffs_count' => (int) ($row->signoffs_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];

        if ($includeRelations) {
            $data['items'] = $row->items->map(fn (Model $item) => [
                'id' => $item->id,
                'row_number' => $item->row_number,
                'item_type' => $item->item_type,
                'item_id' => $item->item_id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name,
                'nama_produk' => $item->nama_produk,
                'na_number' => $item->na_number,
                'qty_po' => $item->qty_po,
                'qty' => $item->qty,
                'uom_id' => $item->uom_id,
                'uom_name' => $item->uom?->name,
                'qty_dispatched' => $item->qty_dispatched,
                'batch_no' => $item->batch_no,
                'keterangan' => $item->keterangan,
            ])->values()->all();

            $data['signoffs'] = $row->signoffs->map(fn (Model $signoff) => [
                'id' => $signoff->id,
                'role' => $signoff->role,
                'sign_status' => $signoff->sign_status,
                'signed_name' => $signoff->signed_name,
                'signed_at' => $signoff->signed_at?->toIso8601String(),
                'is_approved' => $signoff->isApproved(),
            ])->values()->all();
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatItem(Model $row): array
    {
        return [
            'id' => $row->id,
            'delivery_note_item_id' => $row->id,
            'delivery_note_id' => $row->delivery_note_id,
            'sj_no' => $row->deliveryNote?->sj_no,
            'delivery_note_status' => $row->deliveryNote?->status,
            'row_number' => $row->row_number,
            'item_type' => $row->item_type,
            'item_id' => $row->item_id,
            'product_id' => $row->product_id,
            'product_name' => $row->product?->name,
            'product_sku_code' => $row->product?->sku_code,
            'nama_produk' => $row->nama_produk,
            'na_number' => $row->na_number,
            'qty_po' => $row->qty_po,
            'qty' => $row->qty,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'qty_dispatched' => $row->qty_dispatched,
            'batch_no' => $row->batch_no,
            'keterangan' => $row->keterangan,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSignoff(Model $row): array
    {
        return [
            'id' => $row->id,
            'delivery_note_signoff_id' => $row->id,
            'delivery_note_id' => $row->delivery_note_id,
            'sj_no' => $row->deliveryNote?->sj_no,
            'role' => $row->role,
            'sign_status' => $row->sign_status,
            'signed_by' => $row->signed_by,
            'signed_name' => $row->signed_name,
            'employee_no' => $row->employee_no,
            'verification_code' => $row->verification_code,
            'signed_at' => $row->signed_at?->toIso8601String(),
            'has_photo' => $row->photo !== null,
            'sign_method' => $row->sign_method,
            'note' => $row->note,
            'order' => $row->order,
            'is_approved' => $row->isApproved(),
            'display_name' => $row->displayName(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    private function wantsCount(Request $request): bool
    {
        return ($request->get('group_by') !== null && $request->get('group_by') !== '')
            || ($request->get('count_by') !== null && $request->get('count_by') !== '')
            || filter_var($request->get('count_only'), FILTER_VALIDATE_BOOLEAN);
    }

    private function detailId(Request $request, string $parameter): int|false|null
    {
        $value = $request->get($parameter) ?? $request->get('id');

        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (int) $value : false;
    }

    private function qualifiedId(string $section): string
    {
        return match ($section) {
            'item' => 't_delivery_note_item.id',
            'signoff' => 't_delivery_note_signoffs.id',
            default => 't_delivery_note.id',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request, string $section): array
    {
        return [
            'section' => $section,
            'delivery_note_id' => $request->get('delivery_note_id'),
            'delivery_note_item_id' => $request->get('delivery_note_item_id'),
            'delivery_note_signoff_id' => $request->get('delivery_note_signoff_id'),
            'sj_no' => $this->lookup->text($request->get('sj_no')),
            'order_number' => $this->lookup->text($request->get('order_number')),
            'company_id' => $request->get('company_id'),
            'customer_id' => $request->get('customer_id'),
            'po_id' => $request->get('po_id'),
            'status' => $this->lookup->text($request->get('status')),
            'category_code' => $this->lookup->text($request->get('category_code')),
            'delivery_date_from' => $this->lookup->text($request->get('delivery_date_from')),
            'delivery_date_to' => $this->lookup->text($request->get('delivery_date_to')),
            'item_type' => $this->lookup->text($request->get('item_type')),
            'product_id' => $request->get('product_id'),
            'batch_no' => $this->lookup->text($request->get('batch_no')),
            'role' => $this->lookup->text($request->get('role')),
            'sign_status' => $this->lookup->text($request->get('sign_status')),
            'sign_method' => $this->lookup->text($request->get('sign_method')),
            'signed_by' => $request->get('signed_by'),
            'q' => $this->lookup->text($request->get('q')),
            'search' => $this->lookup->text($request->get('search')),
        ];
    }
}
