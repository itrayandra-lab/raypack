<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\CostingParameter;
use App\Models\MasterData\Attribute;
use App\Models\Price;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PackagingType;
use App\Models\IngredientsTechnical;
use App\Models\Uom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yajra\DataTables\Facades\DataTables;

class RawHargaController extends Controller
{
    private array $contextMap = [
        'product_variant'      => ProductVariant::class,
        'packaging_type'       => PackagingType::class,
        'ingredients_technical'=> IngredientsTechnical::class,
    ];

    private array $contextLabels = [
        'product_variant'      => 'Produk Jadi',
        'packaging_type'       => 'Bahan Pengemas',
        'ingredients_technical'=> 'Bahan Baku',
    ];

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view raw prices'), 403);

        $activeTab = $request->input('tab', 'produk-jadi');

        return view('pages.admin.finance.prices.index', [
            'page'       => $activeTab === 'produk-jadi' ? 'Harga Produk' : 'Raw Harga',
            'activeTab'  => $activeTab,
            'contextMap' => $this->contextMap,
            'contextLabels' => $this->contextLabels,
            'currencyOptions' => $this->getActiveCurrencyOptions(),
        ]);
    }

    /**
     * Mata uang = sama dengan dropdown "From Currency" di Converter (master attribute group CURRENCY).
     */
    private function getActiveCurrencyOptions(): array
    {
        return Attribute::whereHas('group', fn ($q) => $q->where('code', 'CURRENCY'))
            ->orderBy('name')
            ->get()
            ->map(fn (Attribute $currency) => [
                'code' => $currency->code,
                'label' => $currency->name . ' (' . $currency->code . ')',
            ])
            ->filter(fn ($option) => filled($option['code']))
            ->unique('code')
            ->values()
            ->all();
    }

    public function getCurrencyOptions()
    {
        abort_unless(auth()->user()->can('view raw prices'), 403);

        return response()->json($this->getActiveCurrencyOptions());
    }

    public function getData(Request $request)
    {
        abort_unless(auth()->user()->can('view raw prices'), 403);

        $contextType = $request->input('type');
        $modelClass = $this->contextMap[$contextType] ?? null;

        if (!$modelClass) {
            return DataTables::of(collect())->make(true);
        }

        if ($contextType === 'product_variant') {
            $query = ProductVariant::with(['product.brand', 'uom']);
        } elseif ($contextType === 'packaging_type') {
            $query = PackagingType::with(['supplier', 'product.brand', 'uom']);
        } elseif ($contextType === 'ingredients_technical') {
            $query = IngredientsTechnical::with('supplier');
        } else {
            return DataTables::of(collect())->make(true);
        }

        if ($request->filled('search.value')) {
            $search = $request->input('search.value');
            if ($contextType === 'product_variant') {
                $query->whereHas('product', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhereHas('brand', function ($bq) use ($search) {
                          $bq->where('brand_name', 'like', "%{$search}%");
                      });
                });
            } elseif ($contextType === 'packaging_type') {
                $query->where('package_name', 'like', "%{$search}%");
            } elseif ($contextType === 'ingredients_technical') {
                $query->where('ingredient_name', 'like', "%{$search}%");
            }
        }

        $contextTypeClass = $modelClass;
        $activePrices = [];
        $getActivePrice = function ($item) use ($contextTypeClass, &$activePrices) {
            $id = $item->getKey();
            if (!array_key_exists($id, $activePrices)) {
                $activePrices[$id] = Price::where('context_type', $contextTypeClass)
                    ->where('context_id', $id)
                    ->where('status', 'active')
                    ->orderByDesc('id')
                    ->first();
            }

            return $activePrices[$id];
        };

        $dataTable = DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('name', function ($item) use ($contextType) {
                return $this->getItemName($item, $contextType);
            });

        if ($contextType === 'product_variant') {
            $dataTable->addColumn('moq', function ($item) use ($contextTypeClass) {
                $prices = Price::where('context_type', $contextTypeClass)
                    ->where('context_id', $item->getKey())
                    ->where('status', 'active')
                    ->orderBy('start_qty')
                    ->get();

                if ($prices->isEmpty()) {
                    return '<span class="text-muted">Belum ada MOQ</span>';
                }

                return $prices->map(function ($moq) {
                    $start = number_format($moq->start_qty, 0, ',', '.');
                    $end = number_format($moq->end_qty, 0, ',', '.');
                    $price = $this->formatPrice($moq->price);
                    return '<span class="label label-info" style="font-size:11px; margin:1px;">' . $start . ' - ' . $end . ' @ ' . e($moq->currency_code ?: 'IDR') . ' ' . $price . '</span>';
                })->implode(' ');
            });
        } else {
            $dataTable
                ->addColumn('supplier', fn ($item) => $item->supplier?->full_name ?? '-')
                ->addColumn('price', function ($item) use ($getActivePrice) {
                    $price = $getActivePrice($item);
                    if (!$price) {
                        return '<span class="text-muted">Belum ada harga</span>';
                    }

                    return e($price->currency_code ?: 'IDR') . ' ' . $this->formatPrice($price->price);
                });
        }

        $dataTable->addColumn('action', function ($item) use ($contextType, $getActivePrice) {
            $url = route('prices.show', [$contextType, $item->getKey()]);
            if ($contextType === 'product_variant') {
                return '<a href="' . $url . '" class="btn btn-primary btn-sm"><i class="fa fa-eye"></i> Detail</a>';
            }

            $activePrice = $getActivePrice($item);
            $canEdit = auth()->user()->can('edit raw prices');
            $canCreate = auth()->user()->can('create raw prices');
            $itemName = e($this->getItemName($item, $contextType));
            if ($activePrice && $canEdit) {
                return '<button type="button" class="btn btn-primary btn-sm btn-edit-material-price" data-context-type="' . e($contextType) . '" data-context-id="' . $item->getKey() . '" data-name="' . $itemName . '" data-price-id="' . $activePrice->id . '" data-price="' . e($activePrice->price) . '" data-currency-code="' . e($activePrice->currency_code ?: 'IDR') . '"><i class="fa fa-pencil"></i> Edit</button>';
            }
            if (!$activePrice && $canCreate) {
                return '<button type="button" class="btn btn-success btn-sm btn-add-material-price" data-context-type="' . e($contextType) . '" data-context-id="' . $item->getKey() . '" data-name="' . $itemName . '"><i class="fa fa-plus"></i> Tambah Harga</button>';
            }

            return '<span class="text-muted">-</span>';
        });

        $rawColumns = ['name', 'action'];
        if ($contextType === 'product_variant') {
            $rawColumns[] = 'moq';
        } else {
            $rawColumns[] = 'price';
        }

        return $dataTable->rawColumns($rawColumns)->make(true);
    }

    public function show(string $contextType, int $contextId)
    {
        abort_unless(auth()->user()->can('view raw prices'), 403);

        $modelClass = $this->contextMap[$contextType] ?? null;
        if (!$modelClass) {
            abort(404);
        }

        if ($contextType === 'product_variant') {
            $item = ProductVariant::with(['product.brand', 'uom'])->findOrFail($contextId);
        } elseif ($contextType === 'packaging_type') {
            $item = PackagingType::with(['supplier', 'product.brand', 'uom'])->findOrFail($contextId);
        } else {
            $item = IngredientsTechnical::with('supplier')->findOrFail($contextId);
        }

        $prices = Price::where('context_type', $modelClass)
            ->where('context_id', $contextId)
            ->orderByDesc('status')
            ->orderBy('start_qty')
            ->get();
        $currentPrice = $prices->where('status', 'active')->sortByDesc('id')->first();

        $itemName = $this->getItemName($item, $contextType);

        $tabMap = [
            'product_variant'      => 'produk-jadi',
            'packaging_type'       => 'bahan-pengemas',
            'ingredients_technical'=> 'bahan-baku',
        ];

        return view('pages.admin.finance.prices.show', [
            'page'        => $contextType === 'product_variant' ? 'Harga Produk' : 'Detail Harga',
            'item'        => $item,
            'prices'      => $prices,
            'itemName'    => $itemName,
            'contextType' => $contextType,
            'contextId'   => $contextId,
            'tabSlug'     => $tabMap[$contextType] ?? 'produk-jadi',
            'contextLabels' => $this->contextLabels,
            'usesMoq'     => $contextType === 'product_variant',
            'supplierName' => $item->supplier?->full_name ?? '-',
            'currentPrice' => $currentPrice,
        ]);
    }

    public function store(Request $request, string $contextType, int $contextId)
    {
        abort_unless(auth()->user()->can('create raw prices'), 403);

        $modelClass = $this->contextMap[$contextType] ?? null;
        if (!$modelClass) {
            return response()->json(['message' => 'Kategori tidak valid.'], 422);
        }

        $modelClass::findOrFail($contextId);

        $rules = [
            'price'     => 'required|numeric|min:0',
            'currency_code' => $contextType === 'product_variant'
                ? ['nullable', 'string', 'regex:/^[A-Za-z]{3}$/']
                : ['required', Rule::in(array_column($this->getActiveCurrencyOptions(), 'code'))],
        ];
        if ($contextType === 'product_variant') {
            $rules['start_qty'] = 'required|numeric|min:0';
            $rules['end_qty'] = 'required|numeric|min:0|gte:start_qty';
        }
        $validated = $request->validate($rules);

        $priceData = [
            'context_type' => $modelClass,
            'context_id'   => $contextId,
            'start_qty'    => $contextType === 'product_variant' ? $validated['start_qty'] : 0,
            'end_qty'      => $contextType === 'product_variant' ? $validated['end_qty'] : 0,
            'price'        => $validated['price'],
            'currency_code' => $contextType === 'product_variant'
                ? strtoupper($request->input('currency_code', 'IDR') ?: 'IDR')
                : $validated['currency_code'],
            'status'       => 'active',
            'created_by'   => Auth::id(),
        ];

        if ($contextType === 'product_variant') {
            Price::create($priceData);
        } else {
            DB::transaction(function () use ($modelClass, $contextId, $priceData) {
                Price::where('context_type', $modelClass)
                    ->where('context_id', $contextId)
                    ->where('status', 'active')
                    ->update(['status' => 'non_active', 'updated_by' => Auth::id()]);
                Price::create($priceData);
            });
        }

        return response()->json(['redirect' => route('prices.show', [$contextType, $contextId])]);
    }

    public function update(Request $request, string $contextType, int $contextId, Price $price)
    {
        abort_unless(auth()->user()->can('edit raw prices'), 403);

        $modelClass = $this->contextMap[$contextType] ?? null;
        abort_unless($modelClass && $price->context_type === $modelClass && (int) $price->context_id === $contextId, 404);

        $rules = [
            'price'     => 'required|numeric|min:0',
            'currency_code' => $contextType === 'product_variant'
                ? ['nullable', 'string', 'regex:/^[A-Za-z]{3}$/']
                : ['required', Rule::in(array_values(array_unique(array_merge(
                    array_column($this->getActiveCurrencyOptions(), 'code'),
                    [$price->currency_code]
                ))))],
        ];
        if ($contextType === 'product_variant') {
            $rules['start_qty'] = 'required|numeric|min:0';
            $rules['end_qty'] = 'required|numeric|min:0|gte:start_qty';
        }
        $validated = $request->validate($rules);

        $priceData = [
            'context_type' => $price->context_type,
            'context_id'   => $price->context_id,
            'start_qty'    => $contextType === 'product_variant' ? $validated['start_qty'] : 0,
            'end_qty'      => $contextType === 'product_variant' ? $validated['end_qty'] : 0,
            'price'        => $validated['price'],
            'currency_code' => $contextType === 'product_variant'
                ? strtoupper($request->input('currency_code', $price->currency_code ?: 'IDR') ?: 'IDR')
                : $validated['currency_code'],
            'status'       => 'active',
            'parent_id'    => $price->id,
            'created_by'   => Auth::id(),
        ];

        DB::transaction(function () use ($contextType, $price, $modelClass, $contextId, $priceData) {
            $price->update([
                'status'     => 'non_active',
                'updated_by' => Auth::id(),
            ]);

            if ($contextType !== 'product_variant') {
                Price::where('context_type', $modelClass)
                    ->where('context_id', $contextId)
                    ->where('status', 'active')
                    ->update(['status' => 'non_active', 'updated_by' => Auth::id()]);
            }

            Price::create($priceData);
        });

        return response()->json(['redirect' => route('prices.show', [$contextType, $contextId])]);
    }

    public function destroy(string $contextType, int $contextId, Price $price)
    {
        abort_unless(auth()->user()->can('delete raw prices'), 403);

        $price->update([
            'status'     => 'non_active',
            'updated_by' => Auth::id(),
        ]);

        return response()->json(['message' => 'MOQ berhasil dihapus.']);
    }

    public function getContextOptions(Request $request)
    {
        $contextType = $request->input('context_type');
        $modelClass = $this->contextMap[$contextType] ?? null;

        if (!$modelClass) {
            return response()->json([]);
        }

        if ($contextType === 'product_variant') {
            $query = ProductVariant::with(['product.brand', 'uom']);

            if ($request->filled('q')) {
                $search = $request->q;
                $query->whereHas('product', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhereHas('brand', function ($bq) use ($search) {
                          $bq->where('brand_name', 'like', "%{$search}%");
                      });
                });
            }

            $results = $query->limit(50)->get()->map(function ($item) {
                return ['id' => $item->getKey(), 'text' => $this->getProductVariantName($item)];
            });

            return response()->json($results);
        }

        $query = $modelClass::query();

        $nameField = match($contextType) {
            'packaging_type' => 'package_name',
            'ingredients_technical' => 'ingredient_name',
            default => null,
        };

        if ($nameField) {
            $query->select('id', $nameField);
        }

        if ($request->filled('q') && $nameField) {
            $query->where($nameField, 'like', "%{$request->q}%");
        }

        $results = $query->limit(50)->get()->map(function ($item) use ($nameField) {
            $label = $nameField ? ($item->{$nameField} ?? $item->getKey()) : $item->getKey();
            return ['id' => $item->getKey(), 'text' => $label];
        });

        return response()->json($results);
    }

    private function getItemName($item, string $contextType): string
    {
        return match($contextType) {
            'product_variant' => $this->getProductVariantName($item),
            'packaging_type' => $item->full_name ?? $item->package_name ?? '-',
            'ingredients_technical' => $item->ingredient_name ?? '-',
            default => '-',
        };
    }

    private function getProductVariantName(ProductVariant $item): string
    {
        $brandName = $item->product->brand->brand_name ?? '';
        $productName = $item->product->name ?? '';
        $netto = $item->formatted_netto;
        $uomSymbol = $item->uom->symbol ?? '';
        return trim("{$brandName} {$productName} {$netto} {$uomSymbol}") ?: '-';
    }

    private function formatPrice($price): string
    {
        return rtrim(rtrim(number_format((float) $price, 3, ',', '.'), '0'), ',');
    }

    /**
     * Kolom template & export per kategori harga. Kolom ID diisi saat export;
     * saat import boleh dikosongkan (item dicari dari kolom lain).
     */
    private function priceColumns(string $contextType): array
    {
        return match ($contextType) {
            'product_variant' => ['ID', 'Brand', 'Produk', 'Netto', 'UOM', 'Start Qty', 'End Qty', 'Harga', 'Mata Uang'],
            'packaging_type' => ['ID', 'Nama Kemasan', 'Brand', 'Produk', 'Netto', 'UOM', 'Supplier', 'Start Qty', 'End Qty', 'Harga', 'Mata Uang'],
            'ingredients_technical' => ['ID', 'Kode Bahan', 'Nama Bahan', 'Supplier', 'Start Qty', 'End Qty', 'Harga', 'Mata Uang'],
            default => [],
        };
    }

    private function priceSheetTitle(string $contextType): string
    {
        return match ($contextType) {
            'product_variant' => 'Produk Jadi',
            'packaging_type' => 'Bahan Pengemas',
            default => 'Bahan Baku',
        };
    }

    /**
     * Semua item master dalam kategori, termasuk yang belum punya harga (kolom harga dibiarkan kosong).
     * Kolom sama dengan template sehingga bisa di-import lagi.
     */
    private function priceExportRows(string $contextType): array
    {
        $modelClass = $this->contextMap[$contextType];
        $pricesByItem = Price::where('context_type', $modelClass)
            ->where('status', 'active')
            ->orderBy('start_qty')
            ->get()
            ->groupBy('context_id');

        $rows = [];
        $emit = function (array $prefix, $list) use (&$rows) {
            if (! $list || $list->isEmpty()) {
                $rows[] = array_merge($prefix, ['', '', '', '']);
                return;
            }
            foreach ($list as $p) {
                $rows[] = array_merge($prefix, [(float) $p->start_qty, (float) $p->end_qty, (float) $p->price, $p->currency_code ?: 'IDR']);
            }
        };

        if ($contextType === 'product_variant') {
            foreach (ProductVariant::with(['product.brand', 'uom'])->get() as $item) {
                $emit([$item->id, $item->product?->brand?->brand_name ?? '', $item->product?->name ?? '', (float) $item->netto, $item->uom?->name ?? ''], $pricesByItem->get($item->id));
            }
        } elseif ($contextType === 'packaging_type') {
            foreach (PackagingType::with(['product.brand', 'uom', 'supplier'])->get() as $item) {
                $emit([$item->id, $item->package_name ?? '', $item->product?->brand?->brand_name ?? '', $item->product?->name ?? '', (float) $item->netto, $item->uom?->name ?? '', $item->supplier?->full_name ?? ''], $pricesByItem->get($item->id));
            }
        } else {
            foreach (IngredientsTechnical::with('supplier')->get() as $item) {
                $emit([$item->id, $item->ingredient_code ?? '', $item->ingredient_name ?? '', $item->supplier?->full_name ?? ''], $pricesByItem->get($item->id));
            }
        }

        return $rows;
    }

    public function template(string $contextType)
    {
        abort_unless(auth()->user()->can('view raw prices'), 403);
        abort_unless(isset($this->contextMap[$contextType]), 404);

        $spreadsheet = $this->buildPriceWorkbook([$contextType => []]);

        return $this->sendPriceWorkbook($spreadsheet, 'Template_' . str_replace(' ', '_', $this->priceSheetTitle($contextType)));
    }

    public function export(Request $request)
    {
        abort_unless(auth()->user()->can('view raw prices'), 403);

        $selected = array_values(array_intersect(
            (array) $request->input('categories', []),
            array_keys($this->contextMap)
        ));

        if (! $selected) {
            return back()->with('error', 'Pilih minimal satu kategori untuk di-export.');
        }

        $data = [];
        foreach ($selected as $contextType) {
            $data[$contextType] = $this->priceExportRows($contextType);
        }

        $spreadsheet = $this->buildPriceWorkbook($data);

        return $this->sendPriceWorkbook($spreadsheet, 'Export_Harga');
    }

    /** Satu sheet per kategori, kolom sama dengan template. */
    private function buildPriceWorkbook(array $dataByContext): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $first = true;

        foreach ($dataByContext as $contextType => $rows) {
            $columns = $this->priceColumns($contextType);
            $ws = $first ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $first = false;

            $ws->setTitle($this->priceSheetTitle($contextType));
            $ws->fromArray($columns, null, 'A1');
            if ($rows) {
                $ws->fromArray($rows, null, 'A2', true);
            }

            $lastCol = Coordinate::stringFromColumnIndex(count($columns));
            $ws->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
            for ($c = 1; $c <= count($columns); $c++) {
                $ws->getColumnDimensionByColumn($c)->setAutoSize(true);
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function sendPriceWorkbook(Spreadsheet $spreadsheet, string $baseName)
    {
        $filename = $baseName . '_' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function parsePriceNumber($raw): ?float
    {
        if ($raw === null || $raw === '') return null;
        if (is_numeric($raw)) return (float) $raw;
        $clean = str_replace(['.', ' '], '', (string) $raw);
        $clean = str_replace(',', '.', $clean);
        return is_numeric($clean) ? (float) $clean : null;
    }

    /** Cari item master dari baris import. ID diutamakan; bila kosong, pakai kolom nama/kode. */
    private function resolvePriceItem(string $contextType, callable $get)
    {
        $id = (int) $get('ID');

        if ($contextType === 'product_variant') {
            if ($id) return ProductVariant::find($id) ?: 'ID tidak ditemukan';
            $brandName = $get('Brand');
            $productName = $get('Produk');
            $netto = $this->parsePriceNumber($get('Netto'));
            $uomName = $get('UOM');
            if ($productName === '' || $netto === null || $netto <= 0 || $uomName === '') return 'Produk / Netto / UOM wajib diisi (atau isi ID)';
            $brand = $brandName !== '' ? Brand::where('brand_name', 'like', "%{$brandName}%")->first() : null;
            $product = Product::when($brand, fn ($q) => $q->where('brand_id', $brand->id))->where('name', 'like', "%{$productName}%")->first();
            if (! $product) return "Produk '{$productName}' tidak ditemukan";
            $uom = Uom::where('name', 'like', "%{$uomName}%")->orWhere('symbol', 'like', "%{$uomName}%")->first();
            if (! $uom) return "UOM '{$uomName}' tidak ditemukan";
            return ProductVariant::where('product_id', $product->id)->whereRaw('ABS(netto - ?) < 0.001', [$netto])->where('uom_id', $uom->id)->first()
                ?: "Variant netto {$netto} {$uomName} tidak ditemukan untuk '{$productName}'";
        }

        if ($contextType === 'packaging_type') {
            if ($id) return PackagingType::find($id) ?: 'ID tidak ditemukan';
            $name = $get('Nama Kemasan');
            if ($name === '') return 'Nama Kemasan wajib diisi (atau isi ID)';
            $query = PackagingType::where('package_name', $name);
            $productName = $get('Produk');
            if ($productName !== '') {
                $brandName = $get('Brand');
                $brand = $brandName !== '' ? Brand::where('brand_name', 'like', "%{$brandName}%")->first() : null;
                $productIds = Product::when($brand, fn ($q) => $q->where('brand_id', $brand->id))->where('name', 'like', "%{$productName}%")->pluck('id');
                $query->whereIn('product_id', $productIds);
            }
            $netto = $this->parsePriceNumber($get('Netto'));
            if ($netto !== null) $query->whereRaw('ABS(netto - ?) < 0.001', [$netto]);
            $matches = $query->get();
            if ($matches->count() === 1) return $matches->first();
            return $matches->isEmpty() ? "Kemasan '{$name}' tidak ditemukan" : "Kemasan '{$name}' ganda ({$matches->count()} data), isi kolom ID";
        }

        if ($id) return IngredientsTechnical::find($id) ?: 'ID tidak ditemukan';
        $code = $get('Kode Bahan');
        if ($code !== '') {
            return IngredientsTechnical::where('ingredient_code', $code)->first() ?: "Kode bahan '{$code}' tidak ditemukan";
        }
        $name = $get('Nama Bahan');
        if ($name === '') return 'Kode Bahan atau Nama Bahan wajib diisi (atau isi ID)';
        $matches = IngredientsTechnical::where('ingredient_name', $name)->get();
        if ($matches->count() === 1) return $matches->first();
        return $matches->isEmpty() ? "Bahan '{$name}' tidak ditemukan" : "Bahan '{$name}' ganda, isi kolom Kode Bahan";
    }

    public function importExcel(Request $request)
    {
        abort_unless(auth()->user()->can('create raw prices'), 403);

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'context_type' => ['required', Rule::in(array_keys($this->contextMap))],
        ]);

        $contextType = $request->input('context_type');
        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if (count($rows) < 2) {
            return back()->with('error', 'File kosong atau tidak ada data.');
        }

        $header = array_map(fn ($h) => trim((string) $h), $rows[0]);
        $index = [];
        foreach ($this->priceColumns($contextType) as $col) {
            $i = array_search($col, $header, true);
            if ($i === false) {
                return back()->with('error', "Kolom '{$col}' tidak ditemukan. Unduh template " . $this->priceSheetTitle($contextType) . ' terbaru.');
            }
            $index[$col] = $i;
        }

        $validCurrencies = collect($this->getActiveCurrencyOptions())->pluck('code')->all();
        $userId = Auth::id();
        $total = 0;
        $imported = 0;
        $updated = 0;
        $errors = [];

        foreach (array_slice($rows, 1) as $idx => $row) {
            $rowNo = $idx + 2;
            if (collect($row)->every(fn ($v) => trim((string) $v) === '')) {
                continue;
            }
            $total++;

            $get = function (string $col) use ($row, $index) {
                return isset($index[$col]) ? trim((string) ($row[$index[$col]] ?? '')) : '';
            };

            // Item tanpa harga (hasil export) dilewati, bukan dianggap error.
            if ($get('Start Qty') === '' && $get('End Qty') === '' && $get('Harga') === '') {
                $total--;
                continue;
            }

            // Start / End kosong dianggap 0 (harga dasar).
            $start = $this->parsePriceNumber($get('Start Qty')) ?? 0.0;
            $end = $this->parsePriceNumber($get('End Qty')) ?? 0.0;
            $price = $this->parsePriceNumber($get('Harga'));
            $currency = strtoupper($get('Mata Uang')) ?: 'IDR';

            if ($start === null || $start < 0 || $end === null || $end < $start) {
                $errors[] = "Baris {$rowNo}: Start Qty / End Qty tidak valid (End Qty harus >= Start Qty).";
                continue;
            }
            if ($price === null || $price < 0) {
                $errors[] = "Baris {$rowNo}: Harga tidak valid.";
                continue;
            }
            if (! in_array($currency, $validCurrencies, true)) {
                $errors[] = "Baris {$rowNo}: Mata Uang '{$currency}' tidak ada di master Currency.";
                continue;
            }

            $item = $this->resolvePriceItem($contextType, $get);
            if (! $item instanceof \Illuminate\Database\Eloquent\Model) {
                $errors[] = "Baris {$rowNo}: {$item}.";
                continue;
            }

            try {
                DB::transaction(function () use ($contextType, $item, $start, $end, $price, $currency, $userId, &$imported, &$updated) {
                    $modelClass = $this->contextMap[$contextType];
                    $existing = Price::where('context_type', $modelClass)
                        ->where('context_id', $item->getKey())
                        ->where('start_qty', $start)
                        ->where('end_qty', $end)
                        ->where('status', 'active')
                        ->first();

                    if ($existing) {
                        $existing->update(['price' => $price, 'currency_code' => $currency, 'updated_by' => $userId]);
                        $updated++;
                    } else {
                        Price::create([
                            'context_type' => $modelClass,
                            'context_id' => $item->getKey(),
                            'start_qty' => $start,
                            'end_qty' => $end,
                            'price' => $price,
                            'currency_code' => $currency,
                            'status' => 'active',
                            'created_by' => $userId,
                        ]);
                        $imported++;
                    }
                });
            } catch (\Throwable $e) {
                $errors[] = "Baris {$rowNo}: gagal disimpan.";
            }
        }

        $message = "Import {$this->priceSheetTitle($contextType)} selesai: {$imported} baru, {$updated} diperbarui, " . count($errors) . " ditolak dari {$total} baris.";
        $redirect = back();

        if ($errors) {
            return $redirect->with('success', $message)->with('error', implode(' ', array_slice($errors, 0, 15)) . (count($errors) > 15 ? ' ...' : ''));
        }

        return $redirect->with('success', $message);
    }
}
