<?php

namespace App\Http\Controllers\Admin\Halal;

use App\Http\Controllers\Controller;
use App\Models\IngredientHalalHistory;
use App\Models\IngredientsTechnical;
use App\Models\Product;
use App\Models\ProductHistory;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class HalalController extends Controller
{
    public function index()
    {
        if (!auth()->user()->can('view halal')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $page = 'Halal Produk & BB';
        return view('pages.admin.halal.index', compact('page'));
    }

    public function productDoc(Product $product)
    {
        if (!auth()->user()->can('view halal')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $product->load('brand');

        $page = 'Doc Halal Produk';
        return view('pages.admin.halal.product-doc', compact('product', 'page'));
    }

    public function updateProductDoc(Request $request, Product $product)
    {
        $request->validate([
            'no_halal'              => 'nullable|string|max:100',
            'no_halal_start_date'   => 'nullable|date_format:Y-m-d',
            'no_halal_end_date'     => 'nullable|date_format:Y-m-d',
            'no_halal_attachment'   => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'notes'                 => 'nullable|string',
        ]);

        $messages = [];

        // 1) m_products - field nomor (hanya jika berubah)
        $fieldUpdates = [];
        if ($request->no_halal && (!$product->no_halal || $product->no_halal != $request->no_halal)) {
            $fieldUpdates['no_halal'] = $request->no_halal;
        }

        // 2) t_purchase_order_items - sinkron no_halal ke semua item PO terkait produk
        PurchaseOrderItem::where('product_id', $product->id)
            ->orWhere('formula_id', $product->formulation_id)
            ->update(['no_halal' => $request->no_halal ?: null]);

        // 3) m_products - masa berlaku + lampiran
        $validity = $this->buildHalalValidity($request, $product);
        $allUpdates = array_merge($fieldUpdates, $validity['data']);

        if (!empty($allUpdates)) {
            $product->update($allUpdates);
            $messages[] = 'Data halal produk berhasil diupdate';
        }

        // 4) t_product_histories - snapshot field + row masa berlaku
        $this->recordProductHistory($product, $request, $fieldUpdates, $validity['history']);

        if (empty($messages)) {
            $messages[] = 'Tidak ada data halal yang berubah';
        }

        return response()->json([
            'success' => true,
            'message' => implode('<br>', $messages)
        ]);
    }

    private function buildHalalValidity(Request $request, Product $product): array
    {
        $start        = $request->input('no_halal_start_date');
        $end          = $request->input('no_halal_end_date');
        $entry        = [
            'type'        => 'halal',
            'start_date'  => $start ?: null,
            'end_date'    => $end ?: null,
            'attachments' => null,
            'number'      => $request->input('no_halal'),
        ];
        $data         = [];
        $history      = [];

        if ($start) {
            $oldVal = $product->halal_start_date ? $product->halal_start_date->format('Y-m-d') : null;
            if ($oldVal !== $start) {
                $data['halal_start_date'] = $start;
            }
        }

        if ($end) {
            $oldVal = $product->halal_end_date ? $product->halal_end_date->format('Y-m-d') : null;
            if ($oldVal !== $end) {
                $data['halal_end_date'] = $end;
            }
        }

        if ($request->hasFile('no_halal_attachment')) {
            $file = $request->file('no_halal_attachment');
            $path = $file->store('products/validity/halal', 'public');
            $data['halal_attachment'] = $path;
            $entry['attachments'] = [[
                'name' => $file->getClientOriginalName(),
                'path' => $path,
                'url'  => asset('storage/' . $path),
            ]];
        }

        if (!empty($data['halal_start_date']) || !empty($data['halal_end_date']) || $entry['attachments']) {
            $history[] = $entry;
        }

        return ['data' => $data, 'history' => $history];
    }

    private function recordProductHistory(Product $product, Request $request, array $fieldUpdates, array $validityHistory): void
    {
        if (!empty($fieldUpdates)) {
            ProductHistory::create([
                'product_id'     => $product->id,
                'formulation_id' => $product->formulation_id,
                'no_bpom'        => $product->no_bpom,
                'no_halal'       => $product->no_halal,
                'no_kemenkes'    => $product->no_kemenkes,
                'status'         => $product->status,
                'pendaftar_bpom' => $product->pendaftar_bpom,
                'name'           => $product->name,
                'changed_by'     => Auth::id(),
                'notes'          => $request->notes,
            ]);
        }

        foreach ($validityHistory as $entry) {
            ProductHistory::create([
                'product_id'     => $product->id,
                'type'           => 'halal',
                'formulation_id' => $product->formulation_id,
                'no_halal'       => $entry['number'],
                'no_kemenkes'    => null,
                'status'         => $product->status,
                'name'           => $product->name,
                'changed_by'     => Auth::id(),
                'start_date'     => $entry['start_date'],
                'end_date'       => $entry['end_date'],
                'attachments'    => $entry['attachments'],
                'notes'          => 'Update masa berlaku No. HALAL (' . ($entry['number'] ?: '-') . ')'
                    . ($request->notes ? ' - ' . $request->notes : ''),
            ]);
        }
    }

    public function ingredientDoc(IngredientsTechnical $ingredient)
    {
        if (!auth()->user()->can('view halal')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $ingredient->load('ingredientMaster', 'supplier');

        $halalHistories = $ingredient->halalHistories()
            ->with('changedBy')
            ->orderByDesc('version')
            ->get();

        $page = 'Doc Halal Bahan Baku';
        return view('pages.admin.halal.ingredient-doc', compact('ingredient', 'halalHistories', 'page'));
    }

    public function updateIngredientDoc(Request $request, IngredientsTechnical $ingredient)
    {
        if (!auth()->user()->can('view halal')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $request->validate([
            'halal_status'                   => 'required|in:Belum,Halal',
            'halal_certification_body'       => 'nullable|string|max:255',
            'halal_certificate_number'       => 'nullable|string|max:255',
            'halal_certificate_start_date'   => 'nullable|date_format:Y-m-d',
            'halal_certificate_expired_date' => 'nullable|date_format:Y-m-d|after_or_equal:halal_certificate_start_date',
            'halal_certificate_file'         => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'notes'                          => 'nullable|string',
        ]);

        $oldHalal    = $ingredient->only($this->halalFields());
        $data        = $request->only($this->halalFields());
        $messages    = [];

        if ($request->hasFile('halal_certificate_file')) {
            $data['halal_certificate_file_path'] = $request->file('halal_certificate_file')
                ->store('ingredients/halal_certificates', 'public');
        }

        $halalChanged = false;
        foreach ($this->halalFields() as $field) {
            if ((string) ($oldHalal[$field] ?? '') !== (string) ($data[$field] ?? '')) {
                $halalChanged = true;
                break;
            }
        }

        if ($halalChanged) {
            $ingredient->update($data);
            $this->recordIngredientHalalHistory($ingredient, $ingredient->only($this->halalFields()), 'updated');
            $messages[] = 'Data halal bahan baku berhasil diupdate';
        }

        if (!empty($request->notes)) {
            $this->recordIngredientHalalHistory($ingredient, $ingredient->only($this->halalFields()), 'note');
            $messages[] = 'Catatan halal bahan baku berhasil disimpan';
        }

        if (empty($messages)) {
            $messages[] = 'Tidak ada data halal yang berubah';
        }

        return response()->json([
            'success' => true,
            'message' => implode('<br>', $messages)
        ]);
    }

    private function halalFields(): array
    {
        return [
            'halal_status',
            'halal_certification_body',
            'halal_certificate_number',
            'halal_certificate_file_path',
            'halal_certificate_start_date',
            'halal_certificate_expired_date',
        ];
    }

    private function recordIngredientHalalHistory(IngredientsTechnical $ingredient, array $snapshot, string $action): void
    {
        $nextVersion = (int) IngredientHalalHistory::where('ingredient_technical_id', $ingredient->id)->max('version') + 1;

        IngredientHalalHistory::create(array_merge($snapshot, [
            'ingredient_technical_id' => $ingredient->id,
            'version'                 => $nextVersion,
            'action'                  => $action,
            'changed_by'              => auth()->id(),
        ]));
    }

    public function dataProducts(Request $request)
    {
        if (!$request->ajax()) {
            abort(403);
        }

        $products = Product::with(['brand', 'formulation.bpomProducts'])
            ->select('m_products.*')
            ->orderByDesc('id');

        if ($request->status === 'sudah') {
            $products->whereNotNull('no_halal')->where('no_halal', '!=', '');
        } elseif ($request->status === 'belum') {
            $products->where(function ($q) {
                $q->whereNull('no_halal')->orWhere('no_halal', '');
            });
        }

        return DataTables::of($products)
            ->addIndexColumn()
            ->addColumn('product', function ($row) {
                $displayName = $row->name;
                if (!$displayName) {
                    $bpomProduct = $row->formulation?->bpomProducts->first();
                    $displayName = $bpomProduct?->product_name;
                }
                $brand = $row->brand?->brand_name;
                if ($brand) {
                    $brand = e($brand) . ($row->brand->brand_code ? ' (' . e($row->brand->brand_code) . ')' : '');
                    return '<strong>' . e($displayName ?? '-') . '</strong><br><small class="text-muted"><i class="fa fa-tags"></i> ' . $brand . '</small>';
                }
                return '<strong>' . e($displayName ?? '-') . '</strong>';
            })
            ->addColumn('no_halal', function ($row) {
                return $row->no_halal ? '<strong>' . e($row->no_halal) . '</strong>' : '-';
            })
            ->addColumn('status_halal', function ($row) {
                if (!empty($row->no_halal)) {
                    return '<span class="label label-success">Sudah</span>';
                }
                return '<span class="label label-danger">Belum</span>';
            })
            ->addColumn('masa_berlaku', function ($row) {
                $start = optional($row->halal_start_date)->format('d/m/Y');
                $end = optional($row->halal_end_date)->format('d/m/Y');
                if (!$start && !$end) {
                    return '-';
                }
                return ($start ?? '-') . ' s/d ' . ($end ?? '-');
            })
            ->addColumn('file', function ($row) {
                if (!$row->halal_attachment) {
                    return '-';
                }
                return '<a href="' . asset('storage/' . $row->halal_attachment) . '" target="_blank" class="btn btn-xs btn-primary"><i class="fa fa-paperclip"></i> Lihat</a>';
            })
            ->addColumn('action', function ($row) {
                $canUpdate = auth()->user()->can('update halal produk');
                $url = route('halal.product-doc', $row->id) . '?sb=produk';
                if (!$canUpdate) {
                    return '<a href="' . $url . '" class="btn btn-xs btn-default"><i class="fa fa-eye"></i> Lihat Doc</a>';
                }
                if (empty($row->no_halal)) {
                    return '<a href="' . $url . '" class="btn btn-xs btn-warning"><i class="fa fa-edit"></i> Lengkapi Doc</a>';
                }
                return '<a href="' . $url . '" class="btn btn-xs btn-primary"><i class="fa fa-refresh"></i> Update Doc</a>';
            })
            ->rawColumns(['product', 'no_halal', 'status_halal', 'file', 'action'])
            ->make(true);
    }

    public function dataIngredients(Request $request)
    {
        if (!$request->ajax()) {
            abort(403);
        }

        $ingredients = IngredientsTechnical::with('ingredientMaster.functions')
            ->select('m_ingredients_technical.*')
            ->orderBy('ingredient_name');

        if ($request->status === 'sudah') {
            $ingredients->where('halal_status', 'Halal');
        } elseif ($request->status === 'belum') {
            $ingredients->where('halal_status', '!=', 'Halal');
        }

        return DataTables::of($ingredients)
            ->addIndexColumn()
            ->addColumn('ingredient', function ($row) {
                $funcs = $row->ingredientMaster?->functions->pluck('function_name')->unique();
                $html = '<strong>' . e($row->ingredient_name) . '</strong>';
                if ($funcs && $funcs->isNotEmpty()) {
                    $html .= '<br><small class="text-muted"><i class="fa fa-flask"></i> ' . e($funcs->implode(', ')) . '</small>';
                }
                return $html;
            })
            ->addColumn('status_halal', function ($row) {
                if ($row->halal_status === 'Halal') {
                    return '<span class="label label-success">Sudah</span>';
                }
                return '<span class="label label-danger">Belum</span>';
            })
            ->addColumn('no_halal', function ($row) {
                return $row->halal_certificate_number ? '<strong>' . e($row->halal_certificate_number) . '</strong>' : '-';
            })
            ->addColumn('masa_berlaku', function ($row) {
                $start = optional($row->halal_certificate_start_date)->format('d/m/Y');
                $end = optional($row->halal_certificate_expired_date)->format('d/m/Y');
                if (!$start && !$end) {
                    return '-';
                }
                return ($start ?? '-') . ' s/d ' . ($end ?? '-');
            })
            ->addColumn('file', function ($row) {
                if (!$row->halal_certificate_file_path) {
                    return '-';
                }
                return '<a href="' . asset('storage/' . $row->halal_certificate_file_path) . '" target="_blank" class="btn btn-xs btn-primary"><i class="fa fa-paperclip"></i> Lihat</a>';
            })
            ->addColumn('action', function ($row) {
                $canUpdate = auth()->user()->can('update halal bahan baku');
                $url = route('halal.ingredient-doc', $row->id) . '?sb=bb';
                if (!$canUpdate) {
                    return '<a href="' . $url . '" class="btn btn-xs btn-default"><i class="fa fa-eye"></i> Lihat Doc</a>';
                }
                if ($row->halal_status !== 'Halal' || empty($row->halal_certificate_number)) {
                    return '<a href="' . $url . '" class="btn btn-xs btn-warning"><i class="fa fa-edit"></i> Lengkapi Doc</a>';
                }
                return '<a href="' . $url . '" class="btn btn-xs btn-primary"><i class="fa fa-refresh"></i> Update Doc</a>';
            })
            ->filterColumn('ingredient', function ($query, $keyword) {
                $query->where('ingredient_name', 'like', "%{$keyword}%")
                    ->orWhereHas('ingredientMaster.functions', function ($q) use ($keyword) {
                        $q->where('function_name', 'like', "%{$keyword}%");
                    });
            })
            ->filterColumn('no_halal', function ($query, $keyword) {
                $query->where('halal_certificate_number', 'like', "%{$keyword}%");
            })
            ->rawColumns(['ingredient', 'status_halal', 'no_halal', 'file', 'action'])
            ->make(true);
    }

    public function dataFormulasi(Request $request)
    {
        if (!$request->ajax()) {
            abort(403);
        }

        $products = Product::with(['brand', 'formulation.details.ingredientMaster.technicalIngredients'])
            ->select('m_products.*')
            ->orderByDesc('id');

        if ($request->status === 'sudah') {
            $products->whereHas('formulation.details.ingredientMaster.technicalIngredients', function ($q) {
                $q->whereNull('halal_status')->orWhere('halal_status', '!=', 'Halal');
            }, '=', 0);
        } elseif ($request->status === 'belum') {
            $products->whereHas('formulation.details.ingredientMaster.technicalIngredients', function ($q) {
                $q->whereNull('halal_status')->orWhere('halal_status', '!=', 'Halal');
            });
        }

        return DataTables::of($products)
            ->addIndexColumn()
            ->addColumn('product', function ($row) {
                $displayName = $row->name;
                if (!$displayName) {
                    $bpomProduct = $row->formulation?->bpomProducts->first();
                    $displayName = $bpomProduct?->product_name;
                }
                $brand = $row->brand?->brand_name;
                if ($brand) {
                    $brand = e($brand) . ($row->brand->brand_code ? ' (' . e($row->brand->brand_code) . ')' : '');
                    return '<strong>' . e($displayName ?? '-') . '</strong><br><small class="text-muted"><i class="fa fa-tags"></i> ' . $brand . '</small>';
                }
                return '<strong>' . e($displayName ?? '-') . '</strong>';
            })
            ->addColumn('formula_no', function ($row) {
                return $row->formulation?->formula_no ? '<strong>' . e($row->formulation->formula_no) . '</strong>' : '-';
            })
            ->addColumn('total_bahan', function ($row) {
                return $row->formulation?->details->count() ?? 0;
            })
            ->addColumn('status_halal', function ($row) {
                $details = $row->formulation?->details ?? collect();
                if ($details->isEmpty()) {
                    return '<span class="label label-default">Tanpa Formula</span>';
                }
                $notHalal = 0;
                foreach ($details as $d) {
                    if (!$this->ingredientIsHalal($d)) {
                        $notHalal++;
                    }
                }
                if ($notHalal === 0) {
                    return '<span class="label label-success">Semua Halal</span>';
                }
                return '<span class="label label-danger">' . $notHalal . ' Bahan Belum Halal</span>';
            })
            ->addColumn('action', function ($row) {
                $url = route('halal.formulasi-detail', $row->id);
                return '<a href="javascript:void(0)" class="btn btn-xs btn-primary btn-formulasi-detail" data-url="' . $url . '"><i class="fa fa-eye"></i> Detail Komposisi</a>';
            })
            ->rawColumns(['product', 'status_halal', 'action'])
            ->make(true);
    }

    public function formulasiDetail(Product $product)
    {
        $product->load(['brand', 'formulation.details.ingredientMaster.technicalIngredients.supplier', 'formulation.details.supplier', 'formulation.details.ingredientFunction']);

        $composition = collect($product->formulation?->details ?? [])->map(function ($d) {
            $technical = $this->resolveTechnical($d);
            return [
                'name'           => $d->ingredientMaster?->name ?? 'Ingredient #' . $d->ingredient_master_id,
                'percentage'     => $d->percentage,
                'function'       => $d->ingredientFunction?->function_name,
                'supplier'       => $technical?->supplier?->full_name ?? $d->supplier?->full_name,
                'cert_number'    => $technical?->halal_certificate_number,
                'is_halal'       => $technical ? $technical->halal_status === 'Halal' : null,
            ];
        });

        $allHalal  = $composition->isNotEmpty() && $composition->every(fn($c) => $c['is_halal'] === true);
        $anyBelum  = $composition->contains(fn($c) => $c['is_halal'] !== true);

        return response()->json([
            'success'     => true,
            'product'     => $product->name ?: ($product->formulation?->bpomProducts->first()?->product_name),
            'brand'       => $product->brand?->brand_name ?? '-',
            'formula_no'  => $product->formulation?->formula_no ?? '-',
            'all_halal'   => $allHalal,
            'any_belum'   => $anyBelum,
            'composition' => $composition->values(),
        ]);
    }

    private function resolveTechnical($detail)
    {
        $technicalIngredients = $detail->ingredientMaster?->technicalIngredients ?? collect();

        $withSupplier = $technicalIngredients->where('supplier_id', $detail->supplier_id);
        if ($withSupplier->isNotEmpty()) {
            return $withSupplier->first();
        }

        if ($technicalIngredients->isNotEmpty()) {
            return $technicalIngredients->first();
        }

        return null;
    }

    private function ingredientIsHalal($detail): bool
    {
        $technical = $this->resolveTechnical($detail);
        return $technical && $technical->halal_status === 'Halal';
    }
}