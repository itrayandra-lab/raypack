<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\CostingParameter;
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
use PhpOffice\PhpSpreadsheet\IOFactory;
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

    private function getActiveCurrencyOptions(): array
    {
        return CostingParameter::query()
            ->where('parameter_type', 'exchange_rate')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (CostingParameter $parameter) {
                return [
                    'code' => $parameter->code,
                    'label' => $parameter->name,
                ];
            })
            ->filter()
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

    public function importExcel(Request $request)
    {
        abort_unless(auth()->user()->can('create raw prices'), 403);

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $file = $request->file('file');
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        if (count($rows) < 2) {
            return back()->with('error', 'File kosong atau tidak ada data.');
        }

        $userId = Auth::id();
        $imported = 0;
        $totalRows = count($rows) - 1; // minus header
        $rejectedNonFG = 0;
        $rejectedIncomplete = 0;
        $rejectedBrand = 0;
        $rejectedProduct = 0;
        $rejectedUom = 0;
        $rejectedVariant = 0;
        $rejectedDuplicate = 0;
        $errors = [];

        foreach ($rows as $idx => $row) {
            if ($idx === 0) continue;

            $category = trim($row[6] ?? '');
            if ($category !== 'Finish Good' && $category !== 'FG') {
                $rejectedNonFG++;
                continue;
            }

            $productName = trim($row[2] ?? '');
            $brandName = trim($row[5] ?? '');
            $netto = (float) ($row[8] ?? 0);
            $uomName = trim($row[9] ?? '');
            $price = (float) ($row[11] ?? 0);

            if (!$productName || $netto <= 0 || $price <= 0) {
                $rejectedIncomplete++;
                $errors[] = "Baris " . ($idx + 1) . ": Data tidak lengkap (produk='{$productName}', netto={$netto}, price={$price}).";
                continue;
            }

            $brand = Brand::where('brand_name', 'like', "%{$brandName}%")->first();
            if (!$brand) {
                $rejectedBrand++;
                $errors[] = "Baris " . ($idx + 1) . ": Brand '{$brandName}' tidak ditemukan.";
                continue;
            }

            $product = Product::where('brand_id', $brand->id)
                ->where('name', 'like', "%{$productName}%")
                ->first();
            if (!$product) {
                $rejectedProduct++;
                $errors[] = "Baris " . ($idx + 1) . ": Produk '{$productName}' tidak ditemukan untuk brand '{$brandName}'.";
                continue;
            }

            $uom = Uom::where('name', 'like', "%{$uomName}%")
                ->orWhere('symbol', 'like', "%{$uomName}%")
                ->first();
            if (!$uom) {
                $rejectedUom++;
                $errors[] = "Baris " . ($idx + 1) . ": UOM '{$uomName}' tidak ditemukan.";
                continue;
            }

            $variant = ProductVariant::where('product_id', $product->id)
                ->whereRaw('ABS(netto - ?) < 0.001', [$netto])
                ->where('uom_id', $uom->id)
                ->first();
            if (!$variant) {
                $rejectedVariant++;
                $errors[] = "Baris " . ($idx + 1) . ": Variant netto {$netto} {$uomName} tidak ditemukan untuk produk '{$productName}'.";
                continue;
            }

            $exists = Price::where('context_type', ProductVariant::class)
                ->where('context_id', $variant->id)
                ->where('start_qty', 0)
                ->where('end_qty', 0)
                ->where('status', 'active')
                ->exists();

            if ($exists) {
                $rejectedDuplicate++;
                $errors[] = "Baris " . ($idx + 1) . ": Sudah ada harga untuk '{$brandName} {$productName} {$netto} {$uomName}'.";
                continue;
            }

            Price::create([
                'context_type' => ProductVariant::class,
                'context_id'   => $variant->id,
                'start_qty'    => 0,
                'end_qty'      => 0,
                'price'        => $price,
                'status'       => 'active',
                'created_by'   => $userId,
            ]);

            $imported++;
        }

        $rejected = $totalRows - $imported;

        $report = [
            'total'          => $totalRows,
            'imported'       => $imported,
            'rejected'       => $rejected,
            'rejectedNonFG'  => $rejectedNonFG,
            'rejectedIncomplete' => $rejectedIncomplete,
            'rejectedBrand'  => $rejectedBrand,
            'rejectedProduct'=> $rejectedProduct,
            'rejectedUom'    => $rejectedUom,
            'rejectedVariant'=> $rejectedVariant,
            'rejectedDuplicate' => $rejectedDuplicate,
            'errors'         => $errors,
        ];

        return back()->with('import_report', $report);
    }
}
