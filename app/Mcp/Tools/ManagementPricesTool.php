<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Global\MasterDataAggregate;
use App\Mcp\Global\MasterDataQuery;
use App\Models\CostingParameter;
use App\Models\HppCalculation;
use App\Models\IngredientsTechnical;
use App\Models\PackagingType;
use App\Models\Price;
use App\Models\ProductVariant;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('management_prices')]
#[Description('Single tool for ERP Management Price pages. section=price (default) covers Harga Produk / raw prices (m_prices) with context aliases and MOQ tiers; section=hpp covers Perhitungan HPP; section=quotation covers Quotation; section=parameter covers Parameter Biaya. Each section supports list, one-row detail by ID, SQL COUNT, and grouped counts. Replaces list_prices and get_price. Permissions are reused: view raw prices, view/create hpp calculations, view/create/edit/approve quotations, manage costing parameters.')]
#[IsReadOnly]
class ManagementPricesTool extends Tool
{
    private const SECTIONS = ['price', 'hpp', 'quotation', 'parameter'];

    /** @var array<string, class-string> */
    private const PRICE_CONTEXTS = [
        'product_variant' => ProductVariant::class,
        'product' => ProductVariant::class,
        'produk_jadi' => ProductVariant::class,
        'packaging_type' => PackagingType::class,
        'packaging' => PackagingType::class,
        'bahan_pengemas' => PackagingType::class,
        'ingredients_technical' => IngredientsTechnical::class,
        'ingredient' => IngredientsTechnical::class,
        'bahan_baku' => IngredientsTechnical::class,
    ];

    private const PRICE_GROUPS = [
        'context_type' => ['column' => 'm_prices.context_type'],
        'status' => ['column' => 'm_prices.status'],
        'currency' => ['column' => 'm_prices.currency_code'],
        'parent' => ['column' => 'm_prices.parent_id'],
    ];

    private const HPP_GROUPS = [
        'status' => ['column' => 't_hpp_calculations.status'],
        'locked' => ['column' => 't_hpp_calculations.is_locked'],
        'customer' => [
            'column' => 't_hpp_calculations.customer_id',
            'label_table' => 'm_customer',
            'label_column' => 'nama_customer',
            'label_key' => 'id',
        ],
        'formula' => [
            'column' => 't_hpp_calculations.formula_id',
            'label_table' => 't_formula',
            'label_column' => 'product_name',
            'label_key' => 'id',
        ],
        'creator' => [
            'column' => 't_hpp_calculations.created_by',
            'label_table' => 'users',
            'label_column' => 'name',
            'label_key' => 'id',
        ],
    ];

    private const QUOTATION_GROUPS = [
        'status' => ['column' => 't_quotations.status'],
        'customer' => [
            'column' => 't_quotations.customer_id',
            'label_table' => 'm_customer',
            'label_column' => 'nama_customer',
            'label_key' => 'id',
        ],
        'company' => [
            'column' => 't_quotations.company_id',
            'label_table' => 'm_company',
            'label_column' => 'nama',
            'label_key' => 'id',
        ],
        'creator' => [
            'column' => 't_quotations.created_by',
            'label_table' => 'users',
            'label_column' => 'name',
            'label_key' => 'id',
        ],
    ];

    private const PARAMETER_GROUPS = [
        'type' => ['column' => 't_costing_parameters.parameter_type'],
        'stage' => ['column' => 't_costing_parameters.application_stage'],
        'active' => ['column' => 't_costing_parameters.is_active'],
    ];

    /** @var array<string, string> */
    private const HINT_SECTIONS = [
        'price_id' => 'price',
        'context' => 'price',
        'context_type' => 'price',
        'context_id' => 'price',
        'currency_code' => 'price',
        'parent_id' => 'price',
        'product_name' => 'price',
        'brand_name' => 'price',
        'supplier_name' => 'price',
        'ingredient_name' => 'price',
        'package_name' => 'price',
        'hpp_calculation_id' => 'hpp',
        'hpp_no' => 'hpp',
        'formula_number' => 'hpp',
        'is_locked' => 'hpp',
        'quotation_id' => 'quotation',
        'quotation_no' => 'quotation',
        'company_id' => 'quotation',
        'parameter_id' => 'parameter',
        'code' => 'parameter',
        'parameter_type' => 'parameter',
        'application_stage' => 'parameter',
        'is_active' => 'parameter',
    ];

    /** @var array<string, array<class-string, array<int, string>>> */
    private const PRICE_NAME_SPECS = [
        'name' => [
            ProductVariant::class => ['product.name'],
            PackagingType::class => ['package_name', 'product.name'],
            IngredientsTechnical::class => ['ingredient_name'],
        ],
        'product_name' => [
            ProductVariant::class => ['product.name'],
            PackagingType::class => ['product.name'],
        ],
        'brand_name' => [
            ProductVariant::class => ['product.brand.brand_name'],
            PackagingType::class => ['product.brand.brand_name'],
        ],
        'supplier_name' => [
            PackagingType::class => ['supplier.supplier_name'],
            IngredientsTechnical::class => ['supplier.supplier_name'],
        ],
        'ingredient_name' => [
            IngredientsTechnical::class => ['ingredient_name'],
        ],
        'package_name' => [
            PackagingType::class => ['package_name'],
        ],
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

        if ($user === null) {
            return false;
        }

        return in_array(true, $this->sectionAccess($user), true);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user) {
            return Response::error('Unauthenticated.');
        }

        $access = $this->sectionAccess($user);
        $section = $this->resolveSection($request);

        if ($section === null) {
            return Response::error('Unsupported section value. Use '.implode(', ', self::SECTIONS).'.');
        }

        if (! $access[$section]) {
            return Response::error('You do not have permission to view '.($section === 'price' ? 'management prices' : $section.'.'));
        }

        return match ($section) {
            'hpp' => $this->handleHppSection($request),
            'quotation' => $this->handleQuotationSection($request),
            'parameter' => $this->handleParameterSection($request),
            default => $this->handlePriceSection($request),
        };
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'section' => $schema->string()
                ->enum(self::SECTIONS)
                ->default('price')
                ->description('Section to query: price (default, Harga Produk/raw prices), hpp (Perhitungan HPP), quotation, or parameter (Parameter Biaya). An ID/filter unique to a section selects that section automatically.'),

            'price_id' => $schema->integer()
                ->description('price section: returns one raw price row by ID. Replaces get_price(price_id).'),
            'context' => $schema->string()
                ->enum(array_keys(self::PRICE_CONTEXTS))
                ->description('price section: friendly context alias. product_variant/produk_jadi = Produk Jadi, packaging_type/bahan_pengemas = Bahan Pengemas, ingredients_technical/bahan_baku = Bahan Baku.'),
            'context_type' => $schema->string()
                ->description('price section: exact raw context_type (model class) filter. Usually prefer the context alias.'),
            'context_id' => $schema->integer()
                ->description('price section: exact context ID (ProductVariant, PackagingType, or IngredientsTechnical ID).'),
            'status' => $schema->string()
                ->description('price: price status (e.g. active). hpp/quotation: document status.'),
            'parent_id' => $schema->integer()
                ->description('price section: filter by parent price ID.'),
            'currency_code' => $schema->string()
                ->description('price section: filter by exact currency code.'),
            'name' => $schema->string()
                ->description('price section: prefix search on product/package/ingredient name. Same as search.'),
            'product_name' => $schema->string()
                ->description('price section: filter by product name (Produk Jadi/Bahan Pengemas).'),
            'brand_name' => $schema->string()
                ->description('price section: filter by brand name via product.brand.'),
            'supplier_name' => $schema->string()
                ->description('price section: filter by supplier name (Bahan Pengemas/Bahan Baku).'),
            'ingredient_name' => $schema->string()
                ->description('price section: filter by ingredient technical name.'),
            'package_name' => $schema->string()
                ->description('price section: filter by packaging type name.'),
            'name_match' => $schema->string()
                ->enum(['exact', 'prefix', 'contains'])
                ->default('prefix')
                ->description('price section: match mode for the dedicated name filters.'),

            'hpp_calculation_id' => $schema->integer()
                ->description('hpp section: returns one HPP calculation with items, quotation rows, and extra costs.'),
            'hpp_no' => $schema->string()
                ->description('hpp section: exact HPP number.'),
            'formula_number' => $schema->string()
                ->description('hpp section: exact formula number.'),
            'formula_id' => $schema->integer()
                ->description('hpp section: filter by exact formula ID.'),
            'customer_id' => $schema->integer()
                ->description('hpp/quotation section: filter by exact customer ID.'),
            'is_locked' => $schema->boolean()
                ->description('hpp section: filter locked/unlocked calculations.'),
            'creator_id' => $schema->integer()
                ->description('hpp/quotation section: filter by creator user ID.'),
            'date_from' => $schema->string()
                ->description('hpp/quotation section: created_at on or after this date (Y-m-d).'),
            'date_to' => $schema->string()
                ->description('hpp/quotation section: created_at on or before this date (Y-m-d).'),

            'quotation_id' => $schema->integer()
                ->description('quotation section: returns one quotation with items and selected notes.'),
            'quotation_no' => $schema->string()
                ->description('quotation section: exact quotation number.'),
            'company_id' => $schema->integer()
                ->description('quotation section: filter by exact company ID.'),
            'approver_id' => $schema->integer()
                ->description('quotation section: filter by approver user ID.'),

            'parameter_id' => $schema->integer()
                ->description('parameter section: returns one costing parameter by ID.'),
            'code' => $schema->string()
                ->description('parameter section: exact parameter code.'),
            'parameter_type' => $schema->string()
                ->description('parameter section: exact parameter type (e.g. quotation).'),
            'application_stage' => $schema->string()
                ->description('parameter section: exact application stage.'),
            'is_active' => $schema->boolean()
                ->description('parameter section: filter active/inactive parameters.'),
            'effective_from' => $schema->string()
                ->description('parameter section: effective_from on or after this date (Y-m-d).'),
            'effective_to' => $schema->string()
                ->description('parameter section: effective_to on or before this date (Y-m-d).'),

            'q' => $schema->string()
                ->description('Prefix search: price = context name, hpp = hpp_no/formula_number, quotation = quotation_no, parameter = code/name.'),
            'search' => $schema->string()
                ->description('Broader search across the fields visible in the selected section.'),

            'group_by' => $schema->string()
                ->enum(['total', ...array_unique(array_merge(
                    array_keys(self::PRICE_GROUPS),
                    array_keys(self::HPP_GROUPS),
                    array_keys(self::QUOTATION_GROUPS),
                    array_keys(self::PARAMETER_GROUPS),
                ))])
                ->default('total')
                ->description('Aggregation. total returns one COUNT. price: context_type/status/currency/parent. hpp: status/locked/customer/formula/creator. quotation: status/customer/company/creator. parameter: type/stage/active.'),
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

    /**
     * @return array<string, bool>
     */
    private function sectionAccess(User $user): array
    {
        return [
            'price' => $this->access->rawPrices($user),
            'hpp' => $this->access->hppCalculations($user),
            'quotation' => $this->access->quotations($user),
            'parameter' => $this->access->costingParameters($user),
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

        return 'price';
    }

    private function handlePriceSection(Request $request): Response|ResponseFactory
    {
        $priceId = $this->numericId($request, 'price_id');

        if ($priceId === false) {
            return Response::error('A numeric price_id is required.');
        }

        $contextType = $this->resolvePriceContext($request);

        if ($contextType === false) {
            return Response::error('Unsupported context value. Use '.implode(', ', array_keys(self::PRICE_CONTEXTS)).'.');
        }

        $query = $this->priceQuery();
        $this->applyPriceFilters($query, $request, $contextType);
        $filters = $this->priceFilters($request);

        if ($priceId !== null && ! $this->wantsCount($request)) {
            $price = $query->find($priceId);

            if ($price === null) {
                return Response::error('Price not found.');
            }

            return Response::structured([
                'data' => $this->formatPrice($price),
                'meta' => ['section' => 'price', 'filters' => $filters],
            ]);
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        if ($this->wantsCount($request)) {
            return $this->aggregateResponse($request, 'price', $query, self::PRICE_GROUPS, $filters);
        }

        $paginator = $query
            ->orderBy('m_prices.id', 'desc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        $data = collect($paginator->items())
            ->map(fn (Price $price) => $this->formatPrice($price))
            ->values()
            ->all();

        return Response::structured([
            'data' => $data,
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'section' => 'price',
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ]);
    }

    private function handleHppSection(Request $request): Response|ResponseFactory
    {
        $hppId = $this->numericId($request, 'hpp_calculation_id');

        if ($hppId === false) {
            return Response::error('A numeric hpp_calculation_id is required.');
        }

        $query = $this->hppQuery();
        $this->applyHppFilters($query, $request);
        $filters = $this->hppFilters($request);

        if ($hppId !== null && ! $this->wantsCount($request)) {
            $hpp = $query
                ->with(['items', 'quotationRows', 'quotationExtraCosts'])
                ->find($hppId);

            if ($hpp === null) {
                return Response::error('HPP calculation not found.');
            }

            return Response::structured([
                'data' => $this->formatHpp($hpp, true),
                'meta' => ['section' => 'hpp', 'filters' => $filters],
            ]);
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        if ($this->wantsCount($request)) {
            return $this->aggregateResponse($request, 'hpp', $query, self::HPP_GROUPS, $filters);
        }

        $paginator = $query
            ->orderBy('t_hpp_calculations.id', 'desc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        $data = collect($paginator->items())
            ->map(fn (HppCalculation $hpp) => $this->formatHpp($hpp, false))
            ->values()
            ->all();

        return Response::structured([
            'data' => $data,
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'section' => 'hpp',
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ]);
    }

    private function handleQuotationSection(Request $request): Response|ResponseFactory
    {
        $quotationId = $this->numericId($request, 'quotation_id');

        if ($quotationId === false) {
            return Response::error('A numeric quotation_id is required.');
        }

        $query = $this->quotationQuery();
        $this->applyQuotationFilters($query, $request);
        $filters = $this->quotationFilters($request);

        if ($quotationId !== null && ! $this->wantsCount($request)) {
            $quotation = $query
                ->with(['items.hpp.formula:id,formula_no,product_name', 'notes'])
                ->find($quotationId);

            if ($quotation === null) {
                return Response::error('Quotation not found.');
            }

            return Response::structured([
                'data' => $this->formatQuotation($quotation, true),
                'meta' => ['section' => 'quotation', 'filters' => $filters],
            ]);
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        if ($this->wantsCount($request)) {
            return $this->aggregateResponse($request, 'quotation', $query, self::QUOTATION_GROUPS, $filters);
        }

        $paginator = $query
            ->orderBy('t_quotations.id', 'desc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        $data = collect($paginator->items())
            ->map(fn (Quotation $quotation) => $this->formatQuotation($quotation, false))
            ->values()
            ->all();

        return Response::structured([
            'data' => $data,
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'section' => 'quotation',
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ]);
    }

    private function handleParameterSection(Request $request): Response|ResponseFactory
    {
        $parameterId = $this->numericId($request, 'parameter_id');

        if ($parameterId === false) {
            return Response::error('A numeric parameter_id is required.');
        }

        $query = $this->parameterQuery();
        $this->applyParameterFilters($query, $request);
        $filters = $this->parameterFilters($request);

        if ($parameterId !== null && ! $this->wantsCount($request)) {
            $parameter = $query->find($parameterId);

            if ($parameter === null) {
                return Response::error('Costing parameter not found.');
            }

            return Response::structured([
                'data' => $this->formatParameter($parameter),
                'meta' => ['section' => 'parameter', 'filters' => $filters],
            ]);
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        if ($this->wantsCount($request)) {
            return $this->aggregateResponse($request, 'parameter', $query, self::PARAMETER_GROUPS, $filters);
        }

        $paginator = $query
            ->orderBy('t_costing_parameters.id', 'desc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        $data = collect($paginator->items())
            ->map(fn (CostingParameter $parameter) => $this->formatParameter($parameter))
            ->values()
            ->all();

        return Response::structured([
            'data' => $data,
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'section' => 'parameter',
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ]);
    }

    private function priceQuery(): Builder
    {
        return Price::query()
            ->select([
                'm_prices.id',
                'm_prices.context_type',
                'm_prices.context_id',
                'm_prices.start_qty',
                'm_prices.end_qty',
                'm_prices.price',
                'm_prices.currency_code',
                'm_prices.status',
                'm_prices.parent_id',
                'm_prices.created_by',
                'm_prices.updated_by',
                'm_prices.created_at',
                'm_prices.updated_at',
            ])
            ->with([
                'context' => function (MorphTo $morphTo): void {
                    $morphTo->morphWith([
                        ProductVariant::class => ['product.brand', 'uom'],
                        PackagingType::class => ['supplier', 'product.brand', 'uom'],
                        IngredientsTechnical::class => ['supplier'],
                    ]);
                },
                'createdBy:id,name',
                'updatedBy:id,name',
                'parent:id,context_type,context_id,start_qty,end_qty,price,status',
            ]);
    }

    private function hppQuery(): Builder
    {
        return HppCalculation::query()
            ->select([
                't_hpp_calculations.id',
                't_hpp_calculations.formula_id',
                't_hpp_calculations.formula_number',
                't_hpp_calculations.quotation_no',
                't_hpp_calculations.customer_id',
                't_hpp_calculations.quotation_vat_status',
                't_hpp_calculations.quotation_vat_percentage',
                't_hpp_calculations.revision_no',
                't_hpp_calculations.vat_status',
                't_hpp_calculations.vat_percentage',
                't_hpp_calculations.addition_input',
                't_hpp_calculations.total_materials_cost',
                't_hpp_calculations.total_vat_amount',
                't_hpp_calculations.addition_amount',
                't_hpp_calculations.final_price_per_gram',
                't_hpp_calculations.status',
                't_hpp_calculations.created_by',
                't_hpp_calculations.approved_by',
                't_hpp_calculations.approved_at',
                't_hpp_calculations.hpp_no',
                't_hpp_calculations.is_locked',
                't_hpp_calculations.locked_at',
                't_hpp_calculations.created_at',
                't_hpp_calculations.updated_at',
            ])
            ->with([
                'formula:id,formula_no,product_name',
                'customer:id,nama_customer',
                'creator:id,name',
                'approver:id,name',
            ])
            ->withCount(['items', 'quotationRows']);
    }

    private function quotationQuery(): Builder
    {
        return Quotation::query()
            ->select([
                't_quotations.id',
                't_quotations.quotation_no',
                't_quotations.revision_no',
                't_quotations.customer_id',
                't_quotations.company_id',
                't_quotations.status',
                't_quotations.approved_at',
                't_quotations.approved_by',
                't_quotations.created_by',
                't_quotations.created_at',
                't_quotations.updated_at',
            ])
            ->with([
                'customer:id,nama_customer',
                'company:id,nama',
                'creator:id,name',
            ])
            ->withCount(['items', 'notes']);
    }

    private function parameterQuery(): Builder
    {
        return CostingParameter::query()
            ->select([
                't_costing_parameters.id',
                't_costing_parameters.code',
                't_costing_parameters.name',
                't_costing_parameters.parameter_type',
                't_costing_parameters.application_stage',
                't_costing_parameters.calculation_type',
                't_costing_parameters.value',
                't_costing_parameters.value_text',
                't_costing_parameters.currency_code',
                't_costing_parameters.target_currency_code',
                't_costing_parameters.calculation_basis',
                't_costing_parameters.basis_quantity',
                't_costing_parameters.effective_from',
                't_costing_parameters.effective_to',
                't_costing_parameters.is_active',
                't_costing_parameters.created_at',
                't_costing_parameters.updated_at',
            ]);
    }

    private function resolvePriceContext(Request $request): string|false|null
    {
        $alias = $this->lookup->text($request->get('context'));

        if ($alias !== null) {
            $key = strtolower(str_replace(['-', ' '], '_', $alias));

            return self::PRICE_CONTEXTS[$key] ?? false;
        }

        return $this->lookup->text($request->get('context_type'));
    }

    private function applyPriceFilters(Builder $query, Request $request, ?string $contextType): void
    {
        $this->lookup->equal($query, $request, 'price_id', 'm_prices.id');
        $this->lookup->equal($query, $request, 'context_id', 'm_prices.context_id');
        $this->lookup->equal($query, $request, 'status', 'm_prices.status');
        $this->lookup->equal($query, $request, 'parent_id', 'm_prices.parent_id');
        $this->lookup->equal($query, $request, 'currency_code', 'm_prices.currency_code');

        if ($contextType !== null && $contextType !== '') {
            $query->where('m_prices.context_type', $contextType);
        }

        $match = strtolower((string) ($request->get('name_match') ?: 'prefix'));

        $name = $request->get('name') ?? $request->get('search');

        if ($name !== null && $name !== '') {
            $this->applyPriceName($query, $name, $match, self::PRICE_NAME_SPECS['name']);
        }

        foreach (self::PRICE_NAME_SPECS as $parameter => $specs) {
            if ($parameter === 'name') {
                continue;
            }

            $value = $request->get($parameter);

            if ($value !== null && $value !== '') {
                $this->applyPriceName($query, $value, $match, $specs);
            }
        }

        $q = $this->lookup->text($request->get('q'));

        if ($q !== null) {
            $this->applyPriceName($query, $q, 'prefix', self::PRICE_NAME_SPECS['name']);
        }
    }

    /**
     * @param  array<class-string, array<int, string>>  $specs
     */
    private function applyPriceName(Builder $query, mixed $value, string $match, array $specs): void
    {
        $value = $this->lookup->text($value);

        if ($value === null) {
            return;
        }

        $match = in_array($match, ['exact', 'prefix', 'contains'], true) ? $match : 'prefix';
        $operator = $match === 'exact' ? '=' : 'like';
        $needle = $match === 'exact'
            ? $value
            : ($match === 'prefix' ? $value.'%' : '%'.$value.'%');

        $query->where(function (Builder $outer) use ($specs, $operator, $needle): void {
            foreach ($specs as $class => $columns) {
                $outer->orWhereHasMorph('context', [$class], function (Builder $context) use ($columns, $operator, $needle): void {
                    $context->where(function (Builder $inner) use ($columns, $operator, $needle): void {
                        foreach (array_values($columns) as $index => $column) {
                            $callback = function (Builder $related) use ($column, $operator, $needle): void {
                                $this->applyNestedColumn($related, explode('.', $column), $operator, $needle);
                            };

                            if ($index === 0) {
                                $inner->where($callback);
                            } else {
                                $inner->orWhere($callback);
                            }
                        }
                    });
                });
            }
        });
    }

    /**
     * @param  array<int, string>  $segments
     */
    private function applyNestedColumn(Builder $query, array $segments, string $operator, string $needle): void
    {
        $column = array_pop($segments);

        if ($column === null) {
            return;
        }

        $this->applyNestedRelation($query, $segments, $column, $operator, $needle);
    }

    /**
     * @param  array<int, string>  $relations
     */
    private function applyNestedRelation(Builder $query, array $relations, string $column, string $operator, string $needle): void
    {
        if ($relations === []) {
            $query->where($column, $operator, $needle);

            return;
        }

        $relation = array_shift($relations);

        $query->whereHas($relation, function (Builder $related) use ($relations, $column, $operator, $needle): void {
            $this->applyNestedRelation($related, $relations, $column, $operator, $needle);
        });
    }

    private function applyHppFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'hpp_calculation_id', 't_hpp_calculations.id');
        $this->lookup->equal($query, $request, 'formula_id', 't_hpp_calculations.formula_id');
        $this->lookup->equal($query, $request, 'customer_id', 't_hpp_calculations.customer_id');
        $this->lookup->equal($query, $request, 'status', 't_hpp_calculations.status');
        $this->lookup->equal($query, $request, 'creator_id', 't_hpp_calculations.created_by');
        $this->lookup->boolean($query, $request, 'is_locked', 't_hpp_calculations.is_locked');

        $hppNo = $this->lookup->text($request->get('hpp_no'));

        if ($hppNo !== null) {
            $query->where('t_hpp_calculations.hpp_no', $hppNo);
        }

        $formulaNumber = $this->lookup->text($request->get('formula_number'));

        if ($formulaNumber !== null) {
            $query->where('t_hpp_calculations.formula_number', $formulaNumber);
        }

        $prefix = $this->lookup->prefix($request->get('q'));

        if ($prefix !== null) {
            $query->where(function (Builder $query) use ($prefix): void {
                $query->where('t_hpp_calculations.hpp_no', 'like', $prefix)
                    ->orWhere('t_hpp_calculations.formula_number', 'like', $prefix);
            });
        }

        $search = $this->lookup->text($request->get('search'));

        if ($search !== null) {
            $pattern = '%'.$search.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('t_hpp_calculations.hpp_no', 'like', $pattern)
                    ->orWhere('t_hpp_calculations.formula_number', 'like', $pattern)
                    ->orWhereHas('formula', fn (Builder $formula) => $formula->where('product_name', 'like', $pattern))
                    ->orWhereHas('customer', fn (Builder $customer) => $customer->where('nama_customer', 'like', $pattern));
            });
        }

        $this->applyCreatedAtRange($query, $request);
    }

    private function applyQuotationFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'quotation_id', 't_quotations.id');
        $this->lookup->equal($query, $request, 'customer_id', 't_quotations.customer_id');
        $this->lookup->equal($query, $request, 'company_id', 't_quotations.company_id');
        $this->lookup->equal($query, $request, 'status', 't_quotations.status');
        $this->lookup->equal($query, $request, 'creator_id', 't_quotations.created_by');
        $this->lookup->equal($query, $request, 'approver_id', 't_quotations.approved_by');

        $quotationNo = $this->lookup->text($request->get('quotation_no'));

        if ($quotationNo !== null) {
            $query->where('t_quotations.quotation_no', $quotationNo);
        }

        $prefix = $this->lookup->prefix($request->get('q'));

        if ($prefix !== null) {
            $query->where('t_quotations.quotation_no', 'like', $prefix);
        }

        $search = $this->lookup->text($request->get('search'));

        if ($search !== null) {
            $pattern = '%'.$search.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('t_quotations.quotation_no', 'like', $pattern)
                    ->orWhereHas('customer', fn (Builder $customer) => $customer->where('nama_customer', 'like', $pattern))
                    ->orWhereHas('company', fn (Builder $company) => $company->where('nama', 'like', $pattern));
            });
        }

        $this->applyCreatedAtRange($query, $request);
    }

    private function applyParameterFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'parameter_id', 't_costing_parameters.id');
        $this->lookup->equal($query, $request, 'code', 't_costing_parameters.code');
        $this->lookup->equal($query, $request, 'parameter_type', 't_costing_parameters.parameter_type');
        $this->lookup->equal($query, $request, 'application_stage', 't_costing_parameters.application_stage');
        $this->lookup->boolean($query, $request, 'is_active', 't_costing_parameters.is_active');

        $name = $this->lookup->text($request->get('name') ?? $request->get('search'));

        if ($name !== null) {
            $query->where(function (Builder $query) use ($name): void {
                $query->where('t_costing_parameters.name', $name)
                    ->orWhere('t_costing_parameters.code', $name)
                    ->orWhere('t_costing_parameters.value_text', 'like', '%'.$name.'%');
            });
        }

        $prefix = $this->lookup->prefix($request->get('q'));

        if ($prefix !== null) {
            $query->where(function (Builder $query) use ($prefix): void {
                $query->where('t_costing_parameters.code', 'like', $prefix)
                    ->orWhere('t_costing_parameters.name', 'like', $prefix);
            });
        }

        $effectiveFrom = $this->lookup->text($request->get('effective_from'));

        if ($effectiveFrom !== null) {
            $query->whereDate('t_costing_parameters.effective_from', '>=', $effectiveFrom);
        }

        $effectiveTo = $this->lookup->text($request->get('effective_to'));

        if ($effectiveTo !== null) {
            $query->whereDate('t_costing_parameters.effective_to', '<=', $effectiveTo);
        }
    }

    private function applyCreatedAtRange(Builder $query, Request $request): void
    {
        $dateFrom = $this->lookup->text($request->get('date_from'));

        if ($dateFrom !== null) {
            $query->whereDate($query->getModel()->qualifyColumn('created_at'), '>=', $dateFrom);
        }

        $dateTo = $this->lookup->text($request->get('date_to'));

        if ($dateTo !== null) {
            $query->whereDate($query->getModel()->qualifyColumn('created_at'), '<=', $dateTo);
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
        array $filters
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
    private function priceFilters(Request $request): array
    {
        return [
            'price_id' => $request->get('price_id'),
            'context' => $this->lookup->text($request->get('context')),
            'context_type' => $this->lookup->text($request->get('context_type')),
            'context_id' => $request->get('context_id'),
            'status' => $request->get('status'),
            'parent_id' => $request->get('parent_id'),
            'currency_code' => $this->lookup->text($request->get('currency_code')),
            'name' => $this->lookup->text($request->get('name') ?? $request->get('search')),
            'product_name' => $this->lookup->text($request->get('product_name')),
            'brand_name' => $this->lookup->text($request->get('brand_name')),
            'supplier_name' => $this->lookup->text($request->get('supplier_name')),
            'ingredient_name' => $this->lookup->text($request->get('ingredient_name')),
            'package_name' => $this->lookup->text($request->get('package_name')),
            'name_match' => $this->lookup->text($request->get('name_match')),
            'q' => $this->lookup->text($request->get('q')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function hppFilters(Request $request): array
    {
        return [
            'hpp_calculation_id' => $request->get('hpp_calculation_id'),
            'hpp_no' => $this->lookup->text($request->get('hpp_no')),
            'formula_number' => $this->lookup->text($request->get('formula_number')),
            'formula_id' => $request->get('formula_id'),
            'customer_id' => $request->get('customer_id'),
            'status' => $request->get('status'),
            'is_locked' => $request->get('is_locked'),
            'creator_id' => $request->get('creator_id'),
            'date_from' => $this->lookup->text($request->get('date_from')),
            'date_to' => $this->lookup->text($request->get('date_to')),
            'q' => $this->lookup->text($request->get('q')),
            'search' => $this->lookup->text($request->get('search')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function quotationFilters(Request $request): array
    {
        return [
            'quotation_id' => $request->get('quotation_id'),
            'quotation_no' => $this->lookup->text($request->get('quotation_no')),
            'customer_id' => $request->get('customer_id'),
            'company_id' => $request->get('company_id'),
            'status' => $request->get('status'),
            'creator_id' => $request->get('creator_id'),
            'approver_id' => $request->get('approver_id'),
            'date_from' => $this->lookup->text($request->get('date_from')),
            'date_to' => $this->lookup->text($request->get('date_to')),
            'q' => $this->lookup->text($request->get('q')),
            'search' => $this->lookup->text($request->get('search')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function parameterFilters(Request $request): array
    {
        return [
            'parameter_id' => $request->get('parameter_id'),
            'code' => $this->lookup->text($request->get('code')),
            'name' => $this->lookup->text($request->get('name') ?? $request->get('search')),
            'parameter_type' => $this->lookup->text($request->get('parameter_type')),
            'application_stage' => $this->lookup->text($request->get('application_stage')),
            'is_active' => $request->get('is_active'),
            'effective_from' => $this->lookup->text($request->get('effective_from')),
            'effective_to' => $this->lookup->text($request->get('effective_to')),
            'q' => $this->lookup->text($request->get('q')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPrice(Price $price): array
    {
        $context = $price->context;
        $contextName = null;
        $brandName = null;
        $supplierName = null;
        $uomName = null;

        if ($context instanceof ProductVariant) {
            $contextName = $context->product?->name;
            $brandName = $context->product?->brand?->brand_name;
            $uomName = $context->uom?->name;
        } elseif ($context instanceof PackagingType) {
            $contextName = $context->package_name;
            $brandName = $context->product?->brand?->brand_name;
            $supplierName = $context->supplier?->full_name;
            $uomName = $context->uom?->name;
        } elseif ($context instanceof IngredientsTechnical) {
            $contextName = $context->ingredient_name;
            $supplierName = $context->supplier?->full_name;
        }

        return [
            'id' => $price->id,
            'context_type' => $price->context_type,
            'context_alias' => $this->priceContextAlias($price->context_type),
            'context_id' => $price->context_id,
            'context_name' => $contextName,
            'brand_name' => $brandName,
            'supplier_name' => $supplierName,
            'uom_name' => $uomName,
            'start_qty' => $price->start_qty !== null ? (float) $price->start_qty : null,
            'end_qty' => $price->end_qty !== null ? (float) $price->end_qty : null,
            'price' => $price->price !== null ? (float) $price->price : null,
            'currency_code' => $price->currency_code,
            'status' => $price->status,
            'parent_id' => $price->parent_id,
            'parent' => $price->parent ? [
                'id' => $price->parent->id,
                'start_qty' => $price->parent->start_qty !== null ? (float) $price->parent->start_qty : null,
                'end_qty' => $price->parent->end_qty !== null ? (float) $price->parent->end_qty : null,
                'price' => $price->parent->price !== null ? (float) $price->parent->price : null,
                'status' => $price->parent->status,
            ] : null,
            'created_by' => $price->created_by,
            'created_by_name' => $price->createdBy?->name,
            'updated_by' => $price->updated_by,
            'updated_by_name' => $price->updatedBy?->name,
            'created_at' => $price->created_at?->toIso8601String(),
            'updated_at' => $price->updated_at?->toIso8601String(),
        ];
    }

    private function priceContextAlias(?string $contextType): ?string
    {
        if ($contextType === null) {
            return null;
        }

        foreach (self::PRICE_CONTEXTS as $alias => $class) {
            if ($class === $contextType) {
                return $alias;
            }
        }

        return $contextType;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatHpp(HppCalculation $hpp, bool $includeRelations): array
    {
        $data = [
            'id' => $hpp->id,
            'hpp_no' => $hpp->hpp_no,
            'formula_id' => $hpp->formula_id,
            'formula_number' => $hpp->formula_number,
            'product_name' => $hpp->formula?->product_name,
            'quotation_no' => $hpp->quotation_no,
            'customer_id' => $hpp->customer_id,
            'customer_name' => $hpp->customer?->nama_customer,
            'revision_no' => $hpp->revision_no,
            'quotation_vat_status' => $hpp->quotation_vat_status,
            'quotation_vat_percentage' => $hpp->quotation_vat_percentage !== null ? (float) $hpp->quotation_vat_percentage : null,
            'vat_status' => $hpp->vat_status,
            'vat_percentage' => $hpp->vat_percentage !== null ? (float) $hpp->vat_percentage : null,
            'addition_input' => $hpp->addition_input,
            'total_materials_cost' => $hpp->total_materials_cost !== null ? (float) $hpp->total_materials_cost : null,
            'total_vat_amount' => $hpp->total_vat_amount !== null ? (float) $hpp->total_vat_amount : null,
            'addition_amount' => $hpp->addition_amount !== null ? (float) $hpp->addition_amount : null,
            'final_price_per_gram' => $hpp->final_price_per_gram !== null ? (float) $hpp->final_price_per_gram : null,
            'status' => $hpp->status,
            'is_locked' => (bool) $hpp->is_locked,
            'locked_at' => $hpp->locked_at?->toIso8601String(),
            'created_by' => $hpp->created_by,
            'created_by_name' => $hpp->creator?->name,
            'approved_by' => $hpp->approved_by,
            'approved_by_name' => $hpp->approver?->name,
            'approved_at' => $hpp->approved_at?->toIso8601String(),
            'items_count' => $hpp->items_count !== null ? (int) $hpp->items_count : null,
            'quotation_rows_count' => $hpp->quotation_rows_count !== null ? (int) $hpp->quotation_rows_count : null,
            'created_at' => $hpp->created_at?->toIso8601String(),
            'updated_at' => $hpp->updated_at?->toIso8601String(),
        ];

        if ($includeRelations) {
            $data['items'] = $hpp->items->sortBy('id')->map(fn (Model $item) => $item->toArray())->values()->all();
            $data['quotation_rows'] = $hpp->quotationRows->sortBy('id')->sortBy('sort_order')->map(fn (Model $row) => $row->toArray())->values()->all();
            $data['quotation_extra_costs'] = $hpp->quotationExtraCosts->sortBy('id')->sortBy('sort_order')->map(fn (Model $cost) => $cost->toArray())->values()->all();
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatQuotation(Quotation $quotation, bool $includeRelations): array
    {
        $data = [
            'id' => $quotation->id,
            'quotation_no' => $quotation->quotation_no,
            'label' => $quotation->label(),
            'revision_no' => $quotation->revision_no,
            'type' => $quotation->type,
            'customer_id' => $quotation->customer_id,
            'customer_name' => $quotation->customer?->nama_customer,
            'company_id' => $quotation->company_id,
            'company_name' => $quotation->company?->nama,
            'status' => $quotation->status,
            'approved_at' => $quotation->approved_at?->toIso8601String(),
            'approved_by' => $quotation->approved_by,
            'created_by' => $quotation->created_by,
            'created_by_name' => $quotation->creator?->name,
            'items_count' => $quotation->items_count !== null ? (int) $quotation->items_count : null,
            'notes_count' => $quotation->notes_count !== null ? (int) $quotation->notes_count : null,
            'created_at' => $quotation->created_at?->toIso8601String(),
            'updated_at' => $quotation->updated_at?->toIso8601String(),
        ];

        if ($includeRelations) {
            $data['items'] = $quotation->items->map(function (\App\Models\QuotationItem $item): array {
                return [
                    'id' => $item->id,
                    'item_name' => $item->isManual() ? $item->item_name : null,
                    'price' => $item->isManual() ? $item->price : null,
                    'hpp_calculation_id' => $item->hpp_calculation_id,
                    'hpp_no' => $item->hpp?->hpp_no,
                    'formula_number' => $item->hpp?->formula_number,
                    'product_name' => $item->hpp?->formula?->product_name,
                    'item_code' => $item->item_code,
                    'keterangan' => $item->keterangan,
                    'sort_order' => $item->sort_order,
                    'status' => $item->status,
                    'status_label' => $item->statusLabel(),
                    'feedback_name' => $item->feedback_name,
                    'feedback_note' => $item->feedback_note,
                    'feedback_at' => $item->feedback_at?->toIso8601String(),
                ];
            })->values()->all();

            $data['notes'] = $quotation->notes->map(fn (CostingParameter $note) => [
                'id' => $note->id,
                'code' => $note->code,
                'name' => $note->name,
                'parameter_type' => $note->parameter_type,
            ])->values()->all();
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatParameter(CostingParameter $parameter): array
    {
        return [
            'id' => $parameter->id,
            'code' => $parameter->code,
            'name' => $parameter->name,
            'parameter_type' => $parameter->parameter_type,
            'application_stage' => $parameter->application_stage,
            'calculation_type' => $parameter->calculation_type,
            'value' => $parameter->value !== null ? (float) $parameter->value : null,
            'value_text' => $parameter->value_text,
            'currency_code' => $parameter->currency_code,
            'target_currency_code' => $parameter->target_currency_code,
            'calculation_basis' => $parameter->calculation_basis,
            'basis_quantity' => $parameter->basis_quantity !== null ? (float) $parameter->basis_quantity : null,
            'effective_from' => $parameter->effective_from?->format('Y-m-d'),
            'effective_to' => $parameter->effective_to?->format('Y-m-d'),
            'is_active' => (bool) $parameter->is_active,
            'created_at' => $parameter->created_at?->toIso8601String(),
            'updated_at' => $parameter->updated_at?->toIso8601String(),
        ];
    }
}
