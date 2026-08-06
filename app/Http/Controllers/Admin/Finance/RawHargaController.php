<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Price;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PackagingType;
use App\Models\IngredientsTechnical;
use App\Models\Uom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        abort_unless(auth()->user()->can('view raw hargas'), 403);

        $activeTab = $request->input('tab', 'produk-jadi');

        return view('pages.admin.finance.prices.index', [
            'page'       => 'Raw Harga',
            'activeTab'  => $activeTab,
            'contextMap' => $this->contextMap,
            'contextLabels' => $this->contextLabels,
        ]);
    }

    public function getData(Request $request)
    {
        abort_unless(auth()->user()->can('view raw hargas'), 403);

        $contextType = $request->input('type');
        $modelClass = $this->contextMap[$contextType] ?? null;

        if (!$modelClass) {
            return DataTables::of(collect())->make(true);
        }

        if ($contextType === 'product_variant') {
            $query = ProductVariant::with(['product.brand', 'uom']);
        } elseif ($contextType === 'packaging_type') {
            $query = PackagingType::query();
        } elseif ($contextType === 'ingredients_technical') {
            $query = IngredientsTechnical::query();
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

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('name', function ($item) use ($contextType) {
                return $this->getItemName($item, $contextType);
            })
            ->addColumn('moq', function ($item) use ($contextTypeClass) {
                $prices = Price::where('context_type', $contextTypeClass)
                    ->where('context_id', $item->getKey())
                    ->whereNull('parent_id')
                    ->where('status', 'active')
                    ->orderBy('start_qty')
                    ->get();

                if ($prices->isEmpty()) {
                    return '<span class="text-muted">Belum ada MOQ</span>';
                }

                return $prices->map(function ($moq) {
                    $start = number_format($moq->start_qty, 0, ',', '.');
                    $end = number_format($moq->end_qty, 0, ',', '.');
                    $price = number_format($moq->price, 0, ',', '.');
                    return '<span class="label label-info" style="font-size:11px; margin:1px;">' . $start . ' - ' . $end . ' @ Rp ' . $price . '</span>';
                })->implode(' ');
            })
            ->addColumn('action', function ($item) use ($contextType) {
                $url = route('prices.show', [$contextType, $item->getKey()]);
                return '<a href="' . $url . '" class="btn btn-primary btn-sm"><i class="fa fa-eye"></i> Detail</a>';
            })
            ->rawColumns(['name', 'moq', 'action'])
            ->make(true);
    }

    public function show(string $contextType, int $contextId)
    {
        abort_unless(auth()->user()->can('view raw hargas'), 403);

        $modelClass = $this->contextMap[$contextType] ?? null;
        if (!$modelClass) {
            abort(404);
        }

        if ($contextType === 'product_variant') {
            $item = ProductVariant::with(['product.brand', 'uom'])->findOrFail($contextId);
        } else {
            $item = $modelClass::findOrFail($contextId);
        }

        $prices = Price::where('context_type', $modelClass)
            ->where('context_id', $contextId)
            ->whereNull('parent_id')
            ->orderByDesc('status')
            ->orderBy('start_qty')
            ->get();

        $itemName = $this->getItemName($item, $contextType);

        $tabMap = [
            'product_variant'      => 'produk-jadi',
            'packaging_type'       => 'bahan-pengemas',
            'ingredients_technical'=> 'bahan-baku',
        ];

        return view('pages.admin.finance.prices.show', [
            'page'        => 'Detail Harga',
            'item'        => $item,
            'prices'      => $prices,
            'itemName'    => $itemName,
            'contextType' => $contextType,
            'contextId'   => $contextId,
            'tabSlug'     => $tabMap[$contextType] ?? 'produk-jadi',
            'contextLabels' => $this->contextLabels,
        ]);
    }

    public function store(Request $request, string $contextType, int $contextId)
    {
        abort_unless(auth()->user()->can('create raw hargas'), 403);

        $modelClass = $this->contextMap[$contextType] ?? null;
        if (!$modelClass) {
            return response()->json(['message' => 'Kategori tidak valid.'], 422);
        }

        $request->validate([
            'start_qty' => 'required|numeric|min:0',
            'end_qty'   => 'required|numeric|min:0|gte:start_qty',
            'price'     => 'required|numeric|min:0',
        ]);

        Price::create([
            'context_type' => $modelClass,
            'context_id'   => $contextId,
            'start_qty'    => $request->start_qty,
            'end_qty'      => $request->end_qty,
            'price'        => $request->price,
            'status'       => 'active',
            'created_by'   => Auth::id(),
        ]);

        return response()->json(['redirect' => route('prices.show', [$contextType, $contextId])]);
    }

    public function update(Request $request, string $contextType, int $contextId, Price $price)
    {
        abort_unless(auth()->user()->can('edit raw hargas'), 403);

        $request->validate([
            'start_qty' => 'required|numeric|min:0',
            'end_qty'   => 'required|numeric|min:0|gte:start_qty',
            'price'     => 'required|numeric|min:0',
        ]);

        $price->update([
            'status'     => 'non_active',
            'updated_by' => Auth::id(),
        ]);

        Price::create([
            'context_type' => $price->context_type,
            'context_id'   => $price->context_id,
            'start_qty'    => $request->start_qty,
            'end_qty'      => $request->end_qty,
            'price'        => $request->price,
            'status'       => 'active',
            'parent_id'    => $price->id,
            'created_by'   => Auth::id(),
        ]);

        return response()->json(['redirect' => route('prices.show', [$contextType, $contextId])]);
    }

    public function destroy(string $contextType, int $contextId, Price $price)
    {
        abort_unless(auth()->user()->can('delete raw hargas'), 403);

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
            'packaging_type' => $item->package_name ?? '-',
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

    public function importExcel(Request $request)
    {
        abort_unless(auth()->user()->can('create raw hargas'), 403);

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
                ->whereNull('parent_id')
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
