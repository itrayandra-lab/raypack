<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\FormulaListQuery;
use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalCompanyScope;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Global\MasterDataAggregate;
use App\Mcp\Global\MasterDataQuery;
use App\Models\SampleRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('sample_requests')]
#[Description('Single tool for ERP sample requests: list, detail, total count, grouped counts, and chart-ready data. Tracking mode: one-call journey summary (progress + formula, delivery, feedback, product approval, BPOM sections) when sample_request_id is set and tracking is enabled. Filters by status (pending = Menunggu Review / Sedang Ditinjau), sales PIC, request type (RND/non-RND/innovation), has_formula, delivery_status, feedback_status, creator name, product, category, customer, brand, request prefix, date range, year/month, and whitelisted fields. Use group_by for counts/charts, or no mode for a paginated list. Requires monitoring all sample requests, view rnd sample requests, or view marketing sample requests. RND scope hides new requests unless the creator is in the RND/R&D division.')]
#[IsReadOnly]
class SampleRequestsTool extends Tool
{
    private const STATUSES = ['all', 'new', 'pending', 'release', 'reject', 'cancel', 'hold'];

    private const REQUEST_TYPES = ['all', 'rnd', 'non_rnd', 'innovation'];

    private const DELIVERY_FILTERS = ['all', 'none', 'draft', 'sent', 'received', 'revision', 'cancelled'];

    private const FEEDBACK_FILTERS = ['all', 'none', 'has_feedback', 'pending', 'received', 'revision', 'cancelled'];

    private const TRACKING_SECTIONS = ['formula', 'delivery', 'feedback', 'approval', 'bpom'];

    private const GROUPS = [
        'status' => [
            'column' => 't_sample_request.status',
        ],
        'year' => [
            'expression' => 'YEAR(t_sample_request.created_at)',
            'order' => 'asc',
        ],
        'month' => [
            'expression' => "DATE_FORMAT(t_sample_request.created_at, '%Y-%m')",
            'order' => 'asc',
        ],
        'customer' => [
            'column' => 't_sample_request.customer_id',
            'label_table' => 'm_customer',
            'label_column' => 'nama_customer',
        ],
        'brand' => [
            'column' => 't_sample_request.brand_id',
            'label_table' => 'm_brand',
            'label_column' => 'brand_name',
        ],
        'category' => [
            'column' => 't_sample_request.category_id',
            'label_table' => 'm_product_category',
            'label_column' => 'category_name',
        ],
        'creator' => [
            'column' => 't_sample_request.created_by',
            'label_table' => 'users',
            'label_column' => 'name',
        ],
        'product' => [
            'column' => 't_sample_request.product_name',
        ],
        'type_request' => [
            'column' => 't_sample_request.type_request',
        ],
        'request_source' => [
            'column' => 't_sample_request.request_source',
        ],
    ];

    private const FIELD_FILTERS = [
        'no_request' => 't_sample_request.no_request',
        'product_name' => 't_sample_request.product_name',
        'type_request' => 't_sample_request.type_request',
        'product_purpose' => 't_sample_request.product_purpose',
        'benchmark' => 't_sample_request.benchmark',
        'distribution_channel' => 't_sample_request.distribution_channel',
        'skin_type' => 't_sample_request.skin_type',
        'product_application' => 't_sample_request.product_application',
        'claim' => 't_sample_request.claim',
        'how_to_use' => 't_sample_request.how_to_use',
        'color' => 't_sample_request.color',
        'fragrance' => 't_sample_request.fragrance',
        'formulation' => 't_sample_request.formulation',
        'active_ingredients' => 't_sample_request.active_ingredients',
        'note_marketing' => 't_sample_request.note_marketing',
        'note_rnd' => 't_sample_request.note_rnd',
        'request_source' => 't_sample_request.request_source',
        'status' => 't_sample_request.status',
    ];

    private const SORTS = ['created_at', 'updated_at', 'no_request', 'product_name', 'status', 'target_price'];

    public function __construct(
        private readonly GlobalAccess $access,
        private readonly GlobalPagination $pagination,
        private readonly GlobalCompanyScope $companyScope,
        private readonly MasterDataAggregate $aggregate,
        private readonly MasterDataQuery $lookup,
        private readonly FormulaListQuery $formulaQuery,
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

        $statusFilter = (string) ($request->get('status_filter') ?: 'all');

        if (! in_array($statusFilter, self::STATUSES, true)) {
            return Response::error('Unsupported status_filter value. Use '.implode(', ', self::STATUSES).'.');
        }

        $requestType = strtolower((string) ($request->get('request_type') ?: 'all'));

        if (! in_array($requestType, self::REQUEST_TYPES, true)) {
            return Response::error('Unsupported request_type value. Use '.implode(', ', self::REQUEST_TYPES).'.');
        }

        $deliveryStatus = strtolower((string) ($request->get('delivery_status') ?: 'all'));

        if (! in_array($deliveryStatus, self::DELIVERY_FILTERS, true)) {
            return Response::error('Unsupported delivery_status value. Use '.implode(', ', self::DELIVERY_FILTERS).'.');
        }

        $feedbackStatus = strtolower((string) ($request->get('feedback_status') ?: 'all'));

        if (! in_array($feedbackStatus, self::FEEDBACK_FILTERS, true)) {
            return Response::error('Unsupported feedback_status value. Use '.implode(', ', self::FEEDBACK_FILTERS).'.');
        }

        $include = $this->parseList($request->get('include'));

        foreach ($include as $section) {
            if (! in_array($section, self::TRACKING_SECTIONS, true)) {
                return Response::error('Unsupported include value. Use '.implode(', ', self::TRACKING_SECTIONS).'.');
            }
        }

        $field = $this->lookup->text($request->get('field'));

        if ($field !== null && ! array_key_exists($field, self::FIELD_FILTERS)) {
            return Response::error('Unsupported field value. Use '.implode(', ', array_keys(self::FIELD_FILTERS)).'.');
        }

        $fieldMatch = (string) ($request->get('field_match') ?: 'prefix');

        if (! in_array($fieldMatch, ['prefix', 'exact', 'contains'], true)) {
            return Response::error('Unsupported field_match value. Use prefix, exact, or contains.');
        }

        $year = $request->get('year');

        if ($year !== null && $year !== '' && (! is_numeric($year) || (int) $year < 1900 || (int) $year > 9999)) {
            return Response::error('year must be a four-digit year, for example 2026.');
        }

        $month = $request->get('month');

        if ($month !== null && $month !== '' && (! is_numeric($month) || (int) $month < 1 || (int) $month > 12)) {
            return Response::error('month must be between 1 and 12.');
        }

        $sampleRequestId = $request->get('sample_request_id');

        if ($sampleRequestId !== null && $sampleRequestId !== '') {
            return $this->show($request, $user, $mode, $include);
        }

        $groupBy = $this->lookup->text($request->get('group_by'));
        $countOnly = filter_var($request->get('count_only'), FILTER_VALIDATE_BOOLEAN);

        if ($groupBy !== null || $countOnly) {
            return $this->aggregate($request, $user, $mode, $groupBy ?? 'total', $statusFilter);
        }

        $sortBy = (string) ($request->get('sort_by') ?: 'created_at');

        if (! in_array($sortBy, self::SORTS, true)) {
            return Response::error('Unsupported sort_by value. Use '.implode(', ', self::SORTS).'.');
        }

        $sortDir = strtolower((string) ($request->get('sort_dir') ?: 'desc'));

        if (! in_array($sortDir, ['asc', 'desc'], true)) {
            return Response::error('Unsupported sort_dir value. Use asc or desc.');
        }

        return $this->index($request, $user, $mode, $statusFilter, $sortBy, $sortDir);
    }

    private function show(Request $request, $user, string $mode, array $include): Response|ResponseFactory
    {
        $validated = $request->validate([
            'sample_request_id' => ['required', 'integer', 'min:1'],
        ]);

        $tracking = filter_var($request->get('tracking'), FILTER_VALIDATE_BOOLEAN) || $include !== [];

        if ($tracking && ! $this->access->sampleRequestTracking($user)) {
            return Response::error('You do not have permission to view sample request tracking.');
        }

        $query = SampleRequest::query()
            ->with(['customer.salesPic', 'brand', 'category', 'creator.employee.division', 'updater', 'nettoUom', 'appMech']);

        if ($tracking) {
            $this->eagerLoadForTracking($query);
        }

        $query = $this->companyScope->applySampleRequests(
            $query,
            $user,
            $mode === 'rnd' && ! $user->hasRole('MARKETING'),
        );

        if ($mode === 'rnd') {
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

        $sampleRequest = $query->find($validated['sample_request_id']);

        if (! $sampleRequest) {
            return Response::error('Sample request not found.');
        }

        $payload = [
            'id' => $sampleRequest->id,
            'no_request' => $sampleRequest->no_request,
            'status' => $sampleRequest->status,
            'status_label' => $this->statusLabel($sampleRequest->status),
            'customer_name' => $sampleRequest->customer?->full_name,
            'sales_name' => $sampleRequest->customer?->salesPic?->name,
            'brand_name' => $sampleRequest->brand?->brand_name,
            'category_name' => $sampleRequest->category?->category_name,
            'product_name' => $sampleRequest->product_name,
            'type_request' => $sampleRequest->type_request,
            'product_purpose' => $sampleRequest->product_purpose,
            'benchmark' => $sampleRequest->benchmark,
            'target_price' => $sampleRequest->target_price !== null ? (float) $sampleRequest->target_price : null,
            'distribution_channel' => $sampleRequest->distribution_channel,
            'launching_schedule' => $sampleRequest->launching_schedule?->format('Y-m-d'),
            'skin_type' => $sampleRequest->skin_type,
            'product_application' => $sampleRequest->product_application,
            'claim' => $sampleRequest->claim,
            'how_to_use' => $sampleRequest->how_to_use,
            'color' => $sampleRequest->color,
            'color_reference_file' => $sampleRequest->color_reference_file,
            'color_reference_url' => $sampleRequest->color_reference_file
                ? Storage::disk('public')->url($sampleRequest->color_reference_file)
                : null,
            'fragrance' => $sampleRequest->fragrance,
            'formulation' => $sampleRequest->formulation,
            'netto_value' => $sampleRequest->netto_value !== null ? (float) $sampleRequest->netto_value : null,
            'netto_uom' => $sampleRequest->nettoUom?->symbol,
            'active_ingredients' => $sampleRequest->active_ingredients_array,
            'primary_packaging_ids' => $sampleRequest->primary_packaging_array,
            'secondary_packaging_ids' => $sampleRequest->secondary_packaging_array,
            'primary_packaging' => $sampleRequest->primary_packaging->map(fn ($packaging) => [
                'id' => $packaging->id,
                'package_name' => $packaging->package_name,
                'type' => $packaging->type,
            ])->values()->all(),
            'secondary_packaging' => $sampleRequest->secondary_packaging->map(fn ($packaging) => [
                'id' => $packaging->id,
                'package_name' => $packaging->package_name,
                'type' => $packaging->type,
            ])->values()->all(),
            'application_mechanism' => $sampleRequest->appMech?->name,
            'note_marketing' => $sampleRequest->note_marketing,
            'note_rnd' => $sampleRequest->note_rnd,
            'request_source' => $sampleRequest->request_source,
            'is_innovation' => (bool) $sampleRequest->is_innovation,
            'creator_name' => $sampleRequest->creator?->name,
            'creator_division' => $sampleRequest->creator?->employee?->division?->division_name,
            'updater_name' => $sampleRequest->updater?->name,
            'created_at' => $sampleRequest->created_at?->toIso8601String(),
            'updated_at' => $sampleRequest->updated_at?->toIso8601String(),
        ];

        if ($tracking) {
            $payload['progress'] = $this->progressSummary($sampleRequest->formulas);
            $payload['sections'] = $this->trackingSections($user, $sampleRequest, $include);
            $payload['meta'] = ['tracking' => true];
        }

        return Response::structured($payload);
    }

    private function index(
        Request $request,
        $user,
        string $mode,
        string $statusFilter,
        string $sortBy,
        string $sortDir,
    ): Response|ResponseFactory {
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $query = $this->baseQuery($request, $user, $mode, $statusFilter)
            ->with(['customer.salesPic', 'brand', 'category', 'creator.employee.division'])
            ->orderBy('t_sample_request.'.$sortBy, $sortDir);

        if ($sortBy !== 'created_at') {
            $query->orderByDesc('t_sample_request.created_at');
        }

        $query->orderByDesc('t_sample_request.id');

        $paginator = $query->paginate($window['per_page'], ['t_sample_request.*'], 'page', $window['page']);

        return Response::structured([
            'data' => collect($paginator->items())
                ->values()
                ->map(fn (SampleRequest $sampleRequest) => $this->formatRequest($sampleRequest))
                ->all(),
            'meta' => [
                ...$this->pagination->meta($window, $this->filters($request, $mode, $statusFilter)),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    private function aggregate(
        Request $request,
        $user,
        string $mode,
        string $groupBy,
        string $statusFilter,
    ): Response|ResponseFactory {
        if ($groupBy !== 'total' && ! array_key_exists($groupBy, self::GROUPS)) {
            return Response::error('Unsupported group_by value. Use total, '.implode(', ', array_keys(self::GROUPS)).'.');
        }

        $query = $this->baseQuery($request, $user, $mode, $statusFilter);
        $total = $this->aggregate->total($query);
        $countLimit = (int) ($request->get('count_limit') ?: 25);
        $countLimit = max(1, min($countLimit, MasterDataAggregate::MAX_GROUPS));
        $year = $this->year($request);

        if ($groupBy === 'month' && $year !== null) {
            $countLimit = max($countLimit, 12);
        }

        if ($groupBy === 'total') {
            $data = [['key' => 'total', 'label' => 'Total', 'count' => $total]];
            $truncated = false;
            $chart = null;
        } else {
            $grouped = $this->aggregate->group($query, $groupBy, self::GROUPS[$groupBy], $countLimit);
            $includeZeroMonths = filter_var($request->get('include_zero_months', true), FILTER_VALIDATE_BOOLEAN);
            $data = $this->formatGroups($grouped['data'], $groupBy, $year, $includeZeroMonths);
            $truncated = $grouped['truncated'];
            $chart = [
                'type' => 'bar',
                'title' => $this->chartTitle($groupBy, $request->get('request_prefix'), $year),
                'labels' => array_map(fn (array $row) => $row['short_label'] ?? $row['label'], $data),
                'values' => array_map(fn (array $row) => (int) $row['count'], $data),
            ];
        }

        return Response::structured([
            'data' => $data,
            'chart' => $chart,
            'meta' => [
                'total' => $total,
                'group_by' => $groupBy,
                'returned' => count($data),
                'truncated' => $truncated,
                'count_limit' => $countLimit,
                'limits' => ['max_groups' => MasterDataAggregate::MAX_GROUPS],
                'access_mode' => $mode,
                'filters' => $this->filters($request, $mode, $statusFilter),
            ],
        ]);
    }

    private function baseQuery(Request $request, $user, string $mode, string $statusFilter): Builder
    {
        $query = SampleRequest::query();

        $query = $this->companyScope->applySampleRequests(
            $query,
            $user,
            $mode === 'rnd' && ! $user->hasRole('MARKETING'),
        );

        $this->applyStatusFilter($query, $mode, $statusFilter);

        $customerFilter = $request->get('customer_filter');
        if ($customerFilter !== null && $customerFilter !== '') {
            $query->where('t_sample_request.customer_id', $customerFilter);
        }

        $brandFilter = $request->get('brand_filter');
        if ($brandFilter !== null && $brandFilter !== '') {
            $query->where('t_sample_request.brand_id', $brandFilter);
        }

        $categoryFilter = $request->get('category_filter');
        if ($categoryFilter !== null && $categoryFilter !== '') {
            $query->where('t_sample_request.category_id', $categoryFilter);
        }

        $creatorFilter = $request->get('creator_filter');
        if ($creatorFilter !== null && $creatorFilter !== '') {
            $query->where('t_sample_request.created_by', $creatorFilter);
        }

        $customer = $this->lookup->prefix($request->get('customer'));
        if ($customer !== null) {
            $query->whereHas('customer', fn (Builder $query) => $query->where('nama_customer', 'like', $customer));
        }

        $brand = $this->lookup->prefix($request->get('brand'));
        if ($brand !== null) {
            $query->whereHas('brand', fn (Builder $query) => $query->where('brand_name', 'like', $brand));
        }

        $category = $this->lookup->prefix($request->get('category'));
        if ($category !== null) {
            $query->whereHas('category', fn (Builder $query) => $query->where('category_name', 'like', $category));
        }

        $creator = $this->lookup->prefix($request->get('creator'));
        if ($creator !== null) {
            $query->whereHas('creator', fn (Builder $query) => $query->where('name', 'like', $creator));
        }

        $product = $this->lookup->prefix($request->get('product'));
        if ($product !== null) {
            $query->where('t_sample_request.product_name', 'like', $product);
        }

        $requestPrefix = $this->lookup->prefix($request->get('request_prefix'));
        if ($requestPrefix !== null) {
            $query->where('t_sample_request.no_request', 'like', $requestPrefix);
        }

        $typeRequest = $this->lookup->text($request->get('type_request'));
        if ($typeRequest !== null) {
            $query->where('t_sample_request.type_request', $typeRequest);
        }

        $requestSource = $this->lookup->text($request->get('request_source'));
        if ($requestSource !== null) {
            $query->where('t_sample_request.request_source', $requestSource);
        }

        $dateFrom = $this->lookup->text($request->get('date_from'));
        if ($dateFrom !== null) {
            $query->where('t_sample_request.created_at', '>=', $dateFrom.' 00:00:00');
        }

        $dateTo = $this->lookup->text($request->get('date_to'));
        if ($dateTo !== null) {
            $query->where('t_sample_request.created_at', '<=', $dateTo.' 23:59:59');
        }

        $year = $this->year($request);
        if ($year !== null) {
            $query->where('t_sample_request.created_at', '>=', $year.'-01-01 00:00:00')
                ->where('t_sample_request.created_at', '<', ($year + 1).'-01-01 00:00:00');
        }

        $month = $this->month($request);
        if ($month !== null) {
            if ($year !== null) {
                $start = sprintf('%04d-%02d-01 00:00:00', $year, $month);
                $end = (new \DateTimeImmutable($start))->modify('+1 month');

                $query->where('t_sample_request.created_at', '>=', $start)
                    ->where('t_sample_request.created_at', '<', $end->format('Y-m-d H:i:s'));
            } else {
                $query->whereMonth('t_sample_request.created_at', $month);
            }
        }

        $isInnovation = $request->get('is_innovation');
        if ($isInnovation !== null && $isInnovation !== '') {
            $query->where('t_sample_request.is_innovation', filter_var($isInnovation, FILTER_VALIDATE_BOOLEAN));
        }

        $this->applyRequestTypeFilter($query, $request);

        $salesPic = $this->lookup->prefix($request->get('sales_pic'));
        if ($salesPic !== null) {
            $query->whereHas('customer.salesPic', fn (Builder $q) => $q->where('name', 'like', $salesPic));
        }

        $salesPicId = $request->get('sales_pic_filter');
        if (is_numeric($salesPicId)) {
            $query->whereHas('customer', fn (Builder $q) => $q->where('sales_pic_id', (int) $salesPicId));
        }

        $hasFormula = $this->optionalBool($request, 'has_formula');
        if ($hasFormula !== null) {
            $hasFormula
                ? $query->whereHas('formulas')
                : $query->whereDoesntHave('formulas');
        }

        $this->applyDeliveryStatusFilter($query, $request);
        $this->applyFeedbackStatusFilter($query, $request);

        $this->applyFieldFilter($query, $request);
        $this->applySearch($query, $this->lookup->text($request->get('search')));

        return $query;
    }

    private function applyRequestTypeFilter(Builder $query, Request $request): void
    {
        $requestType = strtolower((string) ($request->get('request_type') ?: 'all'));

        if ($requestType === 'rnd') {
            $query->where(DB::raw('LOWER(LEFT(t_sample_request.no_request, 3))'), '=', 'rnd');

            return;
        }

        if ($requestType === 'non_rnd') {
            $query->where(DB::raw('LOWER(LEFT(t_sample_request.no_request, 3))'), '!=', 'rnd');

            return;
        }

        if ($requestType === 'innovation') {
            $query->where('t_sample_request.is_innovation', true);
        }
    }

    private function applyDeliveryStatusFilter(Builder $query, Request $request): void
    {
        $deliveryStatus = strtolower((string) ($request->get('delivery_status') ?: 'all'));

        if ($deliveryStatus === 'none') {
            $query->whereDoesntHave('formulas.deliveryItems.delivery');

            return;
        }

        if ($deliveryStatus !== 'all') {
            $query->whereHas('formulas.deliveryItems.delivery', fn (Builder $q) => $q->where('t_sample_delivery.status_delivery', $deliveryStatus));
        }
    }

    private function applyFeedbackStatusFilter(Builder $query, Request $request): void
    {
        $feedbackStatus = strtolower((string) ($request->get('feedback_status') ?: 'all'));

        $hasFeedback = fn (Builder $q) => $q->where(function (Builder $q) {
            $q->where('status_item', '!=', 'pending')->orWhereNotNull('feedback_date');
        });

        if ($feedbackStatus === 'none') {
            $query->whereDoesntHave('formulas.deliveryItems', $hasFeedback);

            return;
        }

        if ($feedbackStatus === 'has_feedback') {
            $query->whereHas('formulas.deliveryItems', $hasFeedback);

            return;
        }

        if ($feedbackStatus !== 'all') {
            $query->whereHas('formulas.deliveryItems', fn (Builder $q) => $q->where('status_item', $feedbackStatus));
        }
    }

    private function optionalBool(Request $request, string $key): ?bool
    {
        $value = $request->get($key);

        if ($value === null || $value === '') {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function applyStatusFilter(Builder $query, string $mode, string $statusFilter): void
    {
        if ($mode !== 'rnd') {
            if ($statusFilter !== 'all') {
                $query->where('t_sample_request.status', $statusFilter);
            }

            return;
        }

        if ($statusFilter === 'new') {
            $query->where('t_sample_request.status', 'new')
                ->whereHas('creator.employee.division', function (Builder $query) {
                    $query->whereIn('code_div', ['RND', 'R&D']);
                });

            return;
        }

        if ($statusFilter !== 'all') {
            $query->where('t_sample_request.status', $statusFilter);

            return;
        }

        $query->where(function (Builder $query) {
            $query->where('t_sample_request.status', '!=', 'new')
                ->orWhere(function (Builder $query) {
                    $query->where('t_sample_request.status', 'new')
                        ->whereHas('creator.employee.division', function (Builder $query) {
                            $query->whereIn('code_div', ['RND', 'R&D']);
                        });
                });
        });
    }

    private function applyFieldFilter(Builder $query, Request $request): void
    {
        $field = $this->lookup->text($request->get('field'));
        $value = $this->lookup->text($request->get('value'));

        if ($field === null || $value === null || ! isset(self::FIELD_FILTERS[$field])) {
            return;
        }

        $match = (string) ($request->get('field_match') ?: 'prefix');
        $value = str_replace(['%', '_'], '', $value);

        if ($match === 'exact') {
            $query->where(self::FIELD_FILTERS[$field], $value);

            return;
        }

        $pattern = $match === 'contains' ? '%'.$value.'%' : $value.'%';
        $query->where(self::FIELD_FILTERS[$field], 'like', $pattern);
    }

    private function applySearch(Builder $query, ?string $search): void
    {
        if ($search === null || $search === '') {
            return;
        }

        $query->where(function (Builder $query) use ($search) {
            $query->where('t_sample_request.no_request', 'like', "%{$search}%")
                ->orWhere('t_sample_request.product_name', 'like', "%{$search}%")
                ->orWhere('t_sample_request.status', 'like', "%{$search}%")
                ->orWhere('t_sample_request.type_request', 'like', "%{$search}%")
                ->orWhere('t_sample_request.product_purpose', 'like', "%{$search}%")
                ->orWhere('t_sample_request.benchmark', 'like', "%{$search}%")
                ->orWhere('t_sample_request.distribution_channel', 'like', "%{$search}%")
                ->orWhere('t_sample_request.skin_type', 'like', "%{$search}%")
                ->orWhere('t_sample_request.product_application', 'like', "%{$search}%")
                ->orWhere('t_sample_request.claim', 'like', "%{$search}%")
                ->orWhere('t_sample_request.color', 'like', "%{$search}%")
                ->orWhere('t_sample_request.fragrance', 'like', "%{$search}%")
                ->orWhere('t_sample_request.formulation', 'like', "%{$search}%")
                ->orWhere('t_sample_request.active_ingredients', 'like', "%{$search}%")
                ->orWhere('t_sample_request.note_marketing', 'like', "%{$search}%")
                ->orWhere('t_sample_request.note_rnd', 'like', "%{$search}%")
                ->orWhere('t_sample_request.target_price', 'like', "%{$search}%")
                ->orWhereHas('customer', function (Builder $query) use ($search) {
                    $query->where('nama_customer', 'like', "%{$search}%")
                        ->orWhere('greeting', 'like', "%{$search}%");
                })
                ->orWhereHas('customer.salesPic', function (Builder $query) use ($search) {
                    $query->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('brand', function (Builder $query) use ($search) {
                    $query->where('brand_name', 'like', "%{$search}%");
                })
                ->orWhereHas('category', function (Builder $query) use ($search) {
                    $query->where('category_name', 'like', "%{$search}%");
                })
                ->orWhereHas('creator', function (Builder $query) use ($search) {
                    $query->where('name', 'like', "%{$search}%");
                });
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function formatGroups(array $rows, string $groupBy, ?int $year, bool $includeZeroMonths): array
    {
        if ($groupBy === 'status') {
            return array_map(fn (array $row) => [
                'key' => $row['key'],
                'label' => $this->statusLabel(is_string($row['key']) ? $row['key'] : null),
                'count' => (int) $row['count'],
            ], $rows);
        }

        if ($groupBy !== 'month') {
            return $rows;
        }

        $data = [];

        foreach ($rows as $row) {
            $key = (string) $row['key'];
            $data[$key] = [
                'key' => $key,
                'label' => $this->monthLabel($key),
                'short_label' => $this->monthShortLabel($key),
                'count' => (int) $row['count'],
            ];
        }

        if (! $includeZeroMonths || $year === null) {
            ksort($data);

            return array_values($data);
        }

        $filled = [];

        for ($month = 1; $month <= 12; $month++) {
            $key = sprintf('%04d-%02d', $year, $month);

            $filled[] = $data[$key] ?? [
                'key' => $key,
                'label' => $this->monthLabel($key),
                'short_label' => $this->monthShortLabel($key),
                'count' => 0,
            ];
        }

        return $filled;
    }

    private function chartTitle(string $groupBy, mixed $requestPrefix, ?int $year): string
    {
        $suffix = match ($groupBy) {
            'month' => 'per Bulan',
            'year' => 'per Tahun',
            'status' => 'per Status',
            'customer' => 'per Customer',
            'brand' => 'per Brand',
            'category' => 'per Kategori',
            'creator' => 'per Pembuat',
            'product' => 'per Produk',
            'type_request' => 'per Tipe Request',
            'request_source' => 'per Sumber Request',
            default => 'per '.$groupBy,
        };

        $parts = ['Sample Request'];
        $prefix = $this->lookup->text($requestPrefix);

        if ($prefix !== null) {
            $parts[] = $prefix;
        }

        if ($year !== null) {
            $parts[] = (string) $year;
        }

        return implode(' ', $parts).' '.$suffix;
    }

    private function monthLabel(string $key): string
    {
        $parts = explode('-', $key);

        if (count($parts) !== 2) {
            return $key;
        }

        return ($this->monthShortLabel($key)).' '.$parts[0];
    }

    private function monthShortLabel(string $key): string
    {
        $parts = explode('-', $key);
        $month = (int) ($parts[1] ?? 0);

        return match ($month) {
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
            default => $key,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request, string $mode, string $statusFilter): array
    {
        return [
            'mode' => $mode,
            'status_filter' => $statusFilter,
            'search' => $this->lookup->text($request->get('search')),
            'request_prefix' => $this->lookup->text($request->get('request_prefix')),
            'customer_filter' => $request->get('customer_filter'),
            'customer' => $this->lookup->text($request->get('customer')),
            'brand_filter' => $request->get('brand_filter'),
            'brand' => $this->lookup->text($request->get('brand')),
            'category_filter' => $request->get('category_filter'),
            'category' => $this->lookup->text($request->get('category')),
            'creator_filter' => $request->get('creator_filter'),
            'creator' => $this->lookup->text($request->get('creator')),
            'product' => $this->lookup->text($request->get('product')),
            'type_request' => $this->lookup->text($request->get('type_request')),
            'request_source' => $this->lookup->text($request->get('request_source')),
            'date_from' => $this->lookup->text($request->get('date_from')),
            'date_to' => $this->lookup->text($request->get('date_to')),
            'year' => $this->year($request),
            'month' => $this->month($request),
            'is_innovation' => $request->get('is_innovation'),
            'request_type' => strtolower((string) ($request->get('request_type') ?: 'all')),
            'sales_pic' => $this->lookup->text($request->get('sales_pic')),
            'sales_pic_filter' => $request->get('sales_pic_filter'),
            'has_formula' => $this->optionalBool($request, 'has_formula'),
            'delivery_status' => strtolower((string) ($request->get('delivery_status') ?: 'all')),
            'feedback_status' => strtolower((string) ($request->get('feedback_status') ?: 'all')),
            'field' => $this->lookup->text($request->get('field')),
            'value' => $this->lookup->text($request->get('value')),
            'field_match' => $this->lookup->text($request->get('field_match')) ?? 'prefix',
            'sort_by' => $this->lookup->text($request->get('sort_by')) ?? 'created_at',
            'sort_dir' => strtolower((string) ($request->get('sort_dir') ?: 'desc')),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function parseList(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $items = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter(array_map('trim', array_map('strval', $items)), fn (string $item) => $item !== ''));
    }

    private function eagerLoadForTracking(Builder $query): void
    {
        $query->with([
            'formulas' => function ($q) {
                $q->select([
                    't_formula.id',
                    't_formula.sample_request_id',
                    't_formula.formula_no',
                    't_formula.product_name',
                    't_formula.status',
                    't_formula.trial_date',
                    't_formula.formulator_id',
                    't_formula.created_at',
                    't_formula.updated_at',
                ])->with([
                    'formulator:id,name',
                    'specification:id,formula_id,status',
                    'procedures:id,formula_id',
                    'productApproval',
                    'productApproval.manufacture:id,nama',
                    'bpomProducts:id,formula_id,bpom_id,product_name,product_form,product_color',
                    'bpomProducts.bpom:id,code,request_date,brand_id',
                    'bpomProducts.bpom.brand:id,brand_name',
                    'deliveryItems' => function ($q) {
                        $q->select([
                            't_sample_delivery_item.id',
                            't_sample_delivery_item.formula_id',
                            't_sample_delivery_item.delivery_id',
                            't_sample_delivery_item.unit_id',
                            't_sample_delivery_item.qty_send',
                            't_sample_delivery_item.netto_custom',
                            't_sample_delivery_item.status_item',
                            't_sample_delivery_item.feedback_notes',
                            't_sample_delivery_item.feedback_date',
                            't_sample_delivery_item.feedback_by',
                            't_sample_delivery_item.date',
                        ]);
                    },
                    'deliveryItems.formula:id,formula_no,product_name',
                    'deliveryItems.delivery:id,sj_no,delivery_date,status_delivery,sender_id,receiver_name,delivery_address',
                    'deliveryItems.delivery.sender:id,name',
                    'deliveryItems.unit:id,name,symbol',
                    'deliveryItems.feedbackBy:id,name',
                    'deliveryItems.feedbackRevisions:id,feedback_item_id,revision_formula_id',
                    'deliveryItems.feedbackRevisions.revisionFormula:id,formula_no',
                ]);
            },
        ]);
    }

    /**
     * @param  \App\Models\Formula[]|\Illuminate\Database\Eloquent\Collection  $formulas
     * @return array<string, mixed>
     */
    private function progressSummary($formulas): array
    {
        $formulas = $formulas->sortByDesc('created_at');
        $deliveries = $formulas->flatMap->deliveryItems->groupBy('delivery_id');
        $items = $formulas->flatMap->deliveryItems;
        $hasFeedbackItems = $items->filter(fn ($item) => $this->hasFeedback($item));
        $latestDelivery = $deliveries->flatMap(fn ($group) => $group)->sortByDesc('delivery_date');
        $approvals = $formulas->map->productApproval->filter();
        $bpoms = $formulas->flatMap->bpomProducts;

        return [
            'formula' => [
                'exists' => $formulas->isNotEmpty(),
                'count' => $formulas->count(),
                'latest_status' => $formulas->first()?->status ?? null,
                'latest_created_at' => $formulas->first()?->created_at?->toIso8601String(),
            ],
            'delivery' => [
                'exists' => $deliveries->isNotEmpty(),
                'count' => $deliveries->count(),
                'latest_status' => $latestDelivery->first()?->delivery?->status_delivery ?? null,
                'last_delivery_date' => $latestDelivery->first()?->delivery?->delivery_date?->toIso8601String(),
            ],
            'feedback' => [
                'exists' => $hasFeedbackItems->isNotEmpty(),
                'count' => $hasFeedbackItems->count(),
                'pending_count' => $items->count() - $hasFeedbackItems->count(),
                'last_feedback_date' => $hasFeedbackItems->sortByDesc('feedback_date')->first()?->feedback_date?->toIso8601String(),
            ],
            'approval' => [
                'exists' => $approvals->isNotEmpty(),
                'status' => $approvals->first()?->status ?? null,
                'approval_no' => $approvals->first()?->approval_no ?? null,
                'approval_date' => $approvals->first()?->approval_date?->toIso8601String(),
            ],
            'bpom' => [
                'exists' => $bpoms->isNotEmpty(),
                'count' => $bpoms->count(),
                'latest_request_date' => $bpoms->sortByDesc('bpom.request_date')->first()?->bpom?->request_date?->toIso8601String(),
            ],
        ];
    }

    private function hasFeedback($item): bool
    {
        return $item->status_item !== 'pending'
            || $item->feedback_date !== null
            || ((string) ($item->feedback_notes ?? '')) !== '';
    }

    /**
     * @param  \App\Models\User  $user
     * @return array<string, mixed>
     */
    private function trackingSections($user, $sampleRequest, array $include = []): array
    {
        $allowedStatuses = $this->formulaQuery->accessMode($user) === null
            ? []
            : $this->formulaQuery->allowedStatuses($user);

        $sections = [];

        foreach (self::TRACKING_SECTIONS as $section) {
            if ($include !== [] && ! in_array($section, $include, true)) {
                continue;
            }

            $available = match ($section) {
                'formula' => $this->formulaQuery->accessMode($user) !== null,
                'delivery' => $this->access->deliveryNotes($user) || $this->access->deliveryMonitoring($user),
                'feedback' => $this->access->sampleFeedback($user),
                'approval' => $this->access->productApprovals($user),
                'bpom' => $this->access->bpom($user),
                default => false,
            };

            if (! $available) {
                $sections[$section] = [
                    'available' => false,
                    'reason' => $this->sectionDeniedReason($section),
                ];

                continue;
            }

            $sections[$section] = match ($section) {
                'formula' => $this->formulaSection($sampleRequest, $allowedStatuses),
                'delivery' => $this->deliverySection($sampleRequest),
                'feedback' => $this->feedbackSection($sampleRequest),
                'approval' => $this->approvalSection($sampleRequest),
                'bpom' => $this->bpomSection($sampleRequest),
            };
        }

        return $sections;
    }

    private function sectionDeniedReason(string $section): string
    {
        return match ($section) {
            'formula' => 'Requires formula view permission (view formulas / monitoring formulas).',
            'delivery' => 'Requires delivery notes or delivery monitoring permission.',
            'feedback' => 'Requires sample feedback permission (view sample feedback).',
            'approval' => 'Requires product approvals permission (view product approvals).',
            'bpom' => 'Requires view bpom permission.',
            default => 'Not available for this section.',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function formulaSection($sampleRequest, array $allowedStatuses): array
    {
        $formulas = $sampleRequest->formulas
            ->filter(fn ($formula) => in_array($formula->status, $allowedStatuses, true));

        return [
            'available' => true,
            'data' => $formulas
                ->map(fn ($formula) => [
                    'id' => $formula->id,
                    'formula_no' => $formula->formula_no,
                    'product_name' => $formula->product_name,
                    'status' => $formula->status,
                    'status_label' => $formula->status_label,
                    'formulator_name' => $formula->formulator?->name,
                    'trial_date' => $formula->trial_date?->toIso8601String(),
                    'has_specification' => $formula->specification !== null,
                    'has_procedure' => $formula->procedures->isNotEmpty(),
                    'has_product_approval' => $formula->productApproval !== null,
                    'has_bpom' => $formula->bpomProducts->isNotEmpty(),
                    'has_delivery' => $formula->deliveryItems->isNotEmpty(),
                    'created_at' => $formula->created_at?->toIso8601String(),
                    'updated_at' => $formula->updated_at?->toIso8601String(),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function deliverySection($sampleRequest): array
    {
        $deliveries = $sampleRequest->formulas
            ->flatMap->deliveryItems
            ->groupBy('delivery_id')
            ->values();

        return [
            'available' => true,
            'data' => $deliveries
                ->map(function ($group) {
                    $delivery = $group->first()->delivery;

                    if ($delivery === null) {
                        return null;
                    }

                    return [
                        'id' => $delivery->id,
                        'sj_no' => $delivery->sj_no,
                        'delivery_date' => $delivery->delivery_date?->toIso8601String(),
                        'status_delivery' => $delivery->status_delivery,
                        'status_label' => $delivery->status_label,
                        'sender_name' => $delivery->sender?->name,
                        'receiver_name' => $delivery->receiver_name,
                        'delivery_address' => $delivery->delivery_address,
                        'items' => $group
                            ->values()
                            ->map(fn ($item) => $this->formatDeliveryItem($item))
                            ->values()
                            ->all(),
                    ];
                })
                ->filter()
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDeliveryItem($item): array
    {
        return [
            'id' => $item->id,
            'formula_no' => $item->formula?->formula_no,
            'product_name' => $item->formula?->product_name,
            'quantity' => $item->qty_send,
            'netto_custom' => $item->netto_custom,
            'unit_symbol' => $item->unit?->symbol,
            'delivery_date' => $item->date?->toIso8601String(),
            'status_item' => $item->status_item,
            'status_label' => $item->status_label,
            'feedback_notes' => $this->decodeFeedbackNotes($item),
            'feedback_date' => $item->feedback_date?->toIso8601String(),
            'feedback_by_name' => $item->feedbackBy?->name,
            'revision_count' => $item->feedbackRevisions->count(),
            'revision_formula_no' => $item->feedbackRevisions->map(fn ($revision) => $revision->revisionFormula?->formula_no)->first(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function feedbackSection($sampleRequest): array
    {
        $items = $sampleRequest->formulas
            ->flatMap->deliveryItems
            ->filter(fn ($item) => $this->hasFeedback($item));

        return [
            'available' => true,
            'data' => $items
                ->map(fn ($item) => [
                    'id' => $item->id,
                    'delivery_sj_no' => $item->delivery?->sj_no,
                    'delivery_status_label' => $item->delivery?->status_label,
                    'formula_no' => $item->formula?->formula_no,
                    'product_name' => $item->formula?->product_name,
                    'status_item' => $item->status_item,
                    'status_label' => $item->status_label,
                    'feedback_notes' => $this->decodeFeedbackNotes($item),
                    'feedback_date' => $item->feedback_date?->toIso8601String(),
                    'feedback_by_name' => $item->feedbackBy?->name,
                    'revisions' => $item->feedbackRevisions
                        ->map(fn ($revision) => [
                            'revision_formula_no' => $revision->revisionFormula?->formula_no,
                            'created_at' => $revision->created_at?->toIso8601String(),
                        ])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function approvalSection($sampleRequest): array
    {
        $approvals = $sampleRequest->formulas->map->productApproval->filter();

        return [
            'available' => true,
            'data' => $approvals
                ->map(fn ($approval) => [
                    'id' => $approval->id,
                    'approval_no' => $approval->approval_no,
                    'approval_date' => $approval->approval_date?->toIso8601String(),
                    'status' => $approval->status,
                    'status_label' => $this->productApprovalStatusLabel($approval->status),
                    'manufacture_name' => $approval->manufacture?->nama,
                    'application' => $approval->application,
                    'rnd_note' => $approval->rnd_note ?? null,
                    'signoffs_count' => (int) ($approval->signoffs_count ?? 0),
                    'attachments_count' => (int) ($approval->attachments_count ?? 0),
                ])
                ->values()
                ->all(),
        ];
    }

    private function productApprovalStatusLabel(?string $status): string
    {
        return match ($status) {
            'draft' => 'Draf',
            'waiting_signoff' => 'Menunggu Tanda Tangan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            default => (string) $status,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function bpomSection($sampleRequest): array
    {
        $bpoms = $sampleRequest->formulas
            ->flatMap->bpomProducts
            ->unique('bpom_id')
            ->values();

        return [
            'available' => true,
            'data' => $bpoms
                ->map(fn ($product) => [
                    'id' => $product->bpom_id,
                    'code' => $product->bpom?->code,
                    'request_date' => $product->bpom?->request_date?->toIso8601String(),
                    'brand_name' => $product->bpom?->brand?->brand_name,
                    'products' => $product->formula?->product_name,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeFeedbackNotes($item): array
    {
        $notes = $item->feedback_notes;

        if ($notes === null || $notes === '') {
            return [];
        }

        $decoded = json_decode((string) $notes, true);

        if (is_array($decoded)) {
            if (! array_is_list($decoded)) {
                return [$decoded];
            }

            return array_values(array_filter($decoded, fn ($entry) => is_array($entry)));
        }

        return [
            ['note' => (string) $notes, 'at' => $item->feedback_date?->toIso8601String()],
        ];
    }

    private function year(Request $request): ?int
    {
        $year = $request->get('year');

        return is_numeric($year) ? (int) $year : null;
    }

    private function month(Request $request): ?int
    {
        $month = $request->get('month');

        return is_numeric($month) ? (int) $month : null;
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
            'category_id' => $sampleRequest->category_id,
            'category_name' => $sampleRequest->category?->category_name,
            'customer_id' => $sampleRequest->customer_id,
            'customer_name' => $sampleRequest->customer?->full_name,
            'brand_id' => $sampleRequest->brand_id,
            'brand_name' => $sampleRequest->brand?->brand_name,
            'sales_name' => $sampleRequest->customer?->salesPic?->name,
            'creator_id' => $sampleRequest->created_by,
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

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'sample_request_id' => $schema->integer()
                ->description('Returns one sample request detail. When set, list and aggregate parameters are ignored. In tracking mode (tracking=true or include set), detail is extended with progress + sections.'),
            'group_by' => $schema->string()
                ->enum(['total', ...array_keys(self::GROUPS)])
                ->description('Aggregate mode: total, status, month, year, customer, brand, category, creator, product, type_request, or request_source. Returns data rows plus chart labels/values. Omit for list mode.'),
            'count_only' => $schema->boolean()
                ->default(false)
                ->description('Alias for group_by=total. Returns only the SQL COUNT.'),
            'status_filter' => $schema->string()
                ->enum(self::STATUSES)
                ->default('all')
                ->description('Use pending for "Sedang Ditinjau" / "Menunggu Review".'),
            'search' => $schema->string()
                ->description('General contains search across request number, product, status, customer, brand, category, creator, and request fields.'),
            'request_prefix' => $schema->string()
                ->description('Filters no_request by prefix, for example MYK or LCA.'),
            'customer_filter' => $schema->integer()
                ->description('Exact customer ID.'),
            'customer' => $schema->string()
                ->description('Customer name prefix.'),
            'brand_filter' => $schema->integer()
                ->description('Exact brand ID.'),
            'brand' => $schema->string()
                ->description('Brand name prefix.'),
            'category_filter' => $schema->integer()
                ->description('Exact product category ID.'),
            'category' => $schema->string()
                ->description('Product category name prefix.'),
            'creator_filter' => $schema->integer()
                ->description('Exact creator user ID.'),
            'creator' => $schema->string()
                ->description('Creator name prefix, for example "raisa".'),
            'product' => $schema->string()
                ->description('Product name prefix.'),
            'type_request' => $schema->string()
                ->description('Exact request type.'),
            'request_source' => $schema->string()
                ->description('Exact request source.'),
            'date_from' => $schema->string()
                ->description('created_at on or after YYYY-MM-DD.'),
            'date_to' => $schema->string()
                ->description('created_at on or before YYYY-MM-DD.'),
            'year' => $schema->integer()
                ->description('Filter one calendar year, for example 2026. With group_by=month, all 12 months are returned.'),
            'month' => $schema->integer()
                ->description('Filter one month (1-12). Uses year when provided; otherwise matches that month across years.'),
            'is_innovation' => $schema->boolean()
                ->description('Filter innovation requests.'),
            'request_type' => $schema->string()
                ->enum(self::REQUEST_TYPES)
                ->default('all')
                ->description('Filter by request type: rnd (no_request prefix RND), non_rnd (not RND prefix), innovation (is_innovation), or all.'),
            'sales_pic' => $schema->string()
                ->description('Customer sales PIC name prefix.'),
            'sales_pic_filter' => $schema->integer()
                ->description('Exact user ID of the sales PIC attached to the customer (Customer.sales_pic_id).'),
            'has_formula' => $schema->boolean()
                ->description('Filter requests that do (true) or do not (false) have a formula.'),
            'delivery_status' => $schema->string()
                ->enum(self::DELIVERY_FILTERS)
                ->default('all')
                ->description('Filter by the delivery status of formulas linked to the request: none = no delivery; otherwise the status_delivery of the delivery.'),
            'feedback_status' => $schema->string()
                ->enum(self::FEEDBACK_FILTERS)
                ->default('all')
                ->description('Filter by feedback status on delivery items: none = no feedback; has_feedback = item has feedback; otherwise the status_item of items.'),
            'tracking' => $schema->boolean()
                ->default(false)
                ->description('Detail mode: when sample_request_id is set and tracking is true, returns progress summary (formula/delivery/feedback/approval/BPOM stages) in "progress" and permission-gated sections in "sections". Requires view sample request tracking permission.'),
            'include' => $schema->array()
                ->items($schema->string()->enum(self::TRACKING_SECTIONS))
                ->description('With tracking mode: restrict the sections returned to these values (formula, delivery, feedback, approval, bpom). When omitted, all permitted sections are returned.'),
            'field' => $schema->string()
                ->enum(array_keys(self::FIELD_FILTERS))
                ->description('Filter any supported field. Combine with value and field_match.'),
            'value' => $schema->string()
                ->description('Value for field.'),
            'field_match' => $schema->string()
                ->enum(['prefix', 'exact', 'contains'])
                ->default('prefix')
                ->description('Match mode for field/value.'),
            'sort_by' => $schema->string()
                ->enum(self::SORTS)
                ->default('created_at')
                ->description('List mode sort column.'),
            'sort_dir' => $schema->string()
                ->enum(['asc', 'desc'])
                ->default('desc')
                ->description('List mode sort direction.'),
            'count_limit' => $schema->integer()
                ->default(25)
                ->description('Maximum grouped rows (capped at 50). For group_by=month with year, all 12 months are returned.'),
            'include_zero_months' => $schema->boolean()
                ->default(true)
                ->description('When group_by=month and year is set, include months with zero requests.'),
            'page' => $schema->integer()
                ->default(1)
                ->description('List mode page number.'),
            'per_page' => $schema->integer()
                ->default(10)
                ->description('List mode rows per page (capped at 25).'),
        ];
    }
}
