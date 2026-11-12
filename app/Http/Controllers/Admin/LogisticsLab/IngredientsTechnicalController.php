<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\IngredientsTechnical;
use App\Models\IngredientBreakdown;
use App\Models\IngredientMaster;
use App\Models\IngredientFunction;
use App\Models\IngredientHalalHistory;
use App\Models\Stock;
use App\Models\Supplier;
use App\Fpdf\CoaImagePrintFpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class IngredientsTechnicalController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $ingredients = IngredientsTechnical::with(['ingredientMaster.functions', 'ingredientMaster.inciMaps', 'supplier'])
                ->withCount('breakdowns');
            
            return DataTables::of($ingredients)
                ->addIndexColumn()
                ->filterColumn('inci_names', function($query, $keyword) {
                    $query->whereHas('ingredientMaster.inciMaps', function($q) use ($keyword) {
                        $q->where('inci_name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('master_supplier', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->whereHas('ingredientMaster', function($subQ) use ($keyword) {
                            $subQ->where('name', 'like', "%{$keyword}%");
                        })->orWhereHas('supplier', function($subQ) use ($keyword) {
                            $subQ->where('supplier_name', 'like', "%{$keyword}%")
                                 ->orWhere('prefix', 'like', "%{$keyword}%");
                        });
                    });
                })
                ->filterColumn('function_names', function($query, $keyword) {
                    $query->whereHas('ingredientMaster.functions', function($q) use ($keyword) {
                        $q->where('function_name', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('inci_names', function($row) {
                    $names = $row->ingredientMaster && $row->ingredientMaster->inciMaps
                        ? $row->ingredientMaster->inciMaps->unique('inci_name')
                        : collect();

                    if ($names->isEmpty()) {
                        return '-';
                    }

                    $list = '<table class="func-names-table" style="font-size:12px;width:100%;">';
                    foreach ($names as $inci) {
                        $pct = $inci->percentage_breakdown;
                        $pctLabel = is_null($pct) ? '' : ' ' . rtrim(rtrim(number_format((float)$pct, 12, '.', ''), '0'), '.') . '%';
                        $list .= '<tr><td class="func-name-cell" style="white-space:nowrap;">';
                        $list .= '<span class="func-name">' . e($inci->inci_name) . '</span><span class="func-pct">' . $pctLabel . '</span>';
                        $list .= '<a href="javascript:void(0)" class="copy-func" data-func="' . e($inci->inci_name) . '" title="Salin nama INCI">';
                        $list .= '<i class="fa fa-copy"></i>';
                        $list .= '</a>';
                        $list .= '</td></tr>';
                    }
                    $list .= '</table>';
                    return $list;
                })
                ->addColumn('master_supplier', function($row) {
                    $masterName = $row->ingredientMaster ? $row->ingredientMaster->name : '-';
                    $supplierName = $row->supplier ? $row->supplier->getFullNameAttribute() : '-';
                    $antaraBadge = ($row->breakdowns_count ?? 0) > 0
                        ? ' <span class="badge" style="background:#6f42c1;color:#fff;"><i class="fa fa-flask"></i> Antara</span>'
                        : '';
                    $code = $row->ingredient_code ? '<small class="text-muted"><i class="fa fa-barcode"></i> ' . e($row->ingredient_code) . '</small><br>' : '';
                    return '<div style="line-height: 1.4;">
                                <strong>' . $masterName . '</strong>' . $antaraBadge . '<br>
                                ' . $code . '
                                <small class="text-muted"><i class="fa fa-truck"></i> ' . $supplierName . '</small>
                            </div>';
                })
                ->addColumn('function_names', function($row) {
                    return $row->ingredientMaster && $row->ingredientMaster->functions ? 
                           $row->ingredientMaster->functions->pluck('function_name')->implode(', ') : '-';
                })
                ->addColumn('halal_status', function($row) {
                    return $row->halal_status == 'Halal' ? '<span class="badge badge-success">Halal</span>' : '<span class="badge badge-warning">Belum</span>';
                })
                ->addColumn('type_stock', function($row) {
                    $typeStock = '';
                    if ($row->type_stock == 'gudang') {
                        $typeStock = '<span class="badge badge-primary">Gudang</span>';
                    } elseif ($row->type_stock == 'sample') {
                        $typeStock = '<span class="badge badge-info">Sample</span>';
                    } else {
                        $typeStock = '<span class="badge badge-default">-</span>';
                    }
                    
                    $unlimited = '';
                    if ($row->is_unlimited) {
                        $unlimited = '<br><small class="text-muted"><i class="fa fa-infinity"></i> Unlimited</small>';
                    }
                    
                    return '<div style="line-height: 1.4;">' . $typeStock . $unlimited . '</div>';
                })
                ->addColumn('status', function($row) {
                    if (!$row->status) return '<span class="badge badge-default">-</span>';
                    $label = $row->status;
                    $badge = 'badge-default';
                    if ($row->status == 'Available') { $label = 'Tersedia'; $badge = 'badge-success'; }
                    elseif ($row->status == 'Depleted') { $label = 'Habis'; $badge = 'badge-warning'; }
                    elseif ($row->status == 'Discontinued') { $label = 'Tidak Dipakai'; $badge = 'badge-danger'; }
                    return '<span class="badge ' . $badge . '">' . $label . '</span>';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';
                    
                    // View action - always available
                    $actions .= '<li><a href="'.route('ingredients-technical.show', $row->id).'"><i class="fa fa-eye"></i> Lihat Detail</a></li>';

                    // Bahan antara / breakdown management
                    if (auth()->user()->can('edit ingredients technical')) {
                        $antaraLabel = ($row->breakdowns_count ?? 0) > 0 ? 'Kelola Breakdown' : 'Jadikan Bahan Antara';
                        $actions .= '<li><a href="'.route('ingredients-technical.breakdown', $row->id).'"><i class="fa fa-sitemap" style="color:#6f42c1;"></i> '.$antaraLabel.'</a></li>';
                    }
                                        
                    // Edit action
                    if (auth()->user()->can('edit ingredients technical')) {
                        $actions .= '<li><a href="'.route('ingredients-technical.edit', $row->id).'"><i class="fa fa-edit"></i> Edit</a></li>';
                    }
                    
                    // Delete action
                    if (auth()->user()->can('delete ingredients technical')) {
                        $actions .= '<li class="divider"></li>';
                        $actions .= '<li><a href="#" class="delete-ingredient text-danger" data-id="'.$row->id.'"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }
                    
                    $actions .= '</ul></div>';
                    
                    return $actions;
                })
                ->rawColumns(['inci_names', 'master_supplier', 'halal_status', 'type_stock', 'status', 'action'])
                ->make(true);
        }

        $page = 'Bahan Teknis';
        return view('pages.admin.logistics_lab.ingredients_technical.index', compact('page'));
    }

    public function create()
    {
        if (!auth()->user()->can('create ingredients technical')) {
            abort(403, 'Unauthorized action.');
        }

        $ingredientMasters = IngredientMaster::all();
        $suppliers = Supplier::all();
        $page = 'Bahan Teknis';
        return view('pages.admin.logistics_lab.ingredients_technical.create', compact('page', 'ingredientMasters', 'suppliers'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create ingredients technical')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'ingredient_master_id' => 'required|exists:m_ingredient_master,id',
            'ingredient_name' => 'required|string|max:255',
            'noi' => 'nullable|string|max:255',
            'supplier_id' => 'required|exists:m_supplier,id',
            'appearance' => 'nullable|string|max:255',
            'odor' => 'nullable|string|max:255',
            'ph_range' => 'nullable|string|max:255',
            'shelf_life_months' => 'nullable|integer|min:1',
            'halal_status' => 'required|in:Belum,Halal',
            'halal_certification_body' => 'nullable|string|max:255',
            'halal_certificate_number' => 'nullable|string|max:255',
            'halal_certificate_start_date' => 'nullable|date',
            'halal_certificate_expired_date' => 'nullable|date|after_or_equal:halal_certificate_start_date',
            'producer_country' => 'nullable|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'technical_note' => 'nullable|string',
            'type_stock' => 'nullable|in:gudang,sample',
            'status' => 'nullable|string|max:50',
            'is_unlimited' => 'nullable|boolean',
            'msds_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'coa_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'specification_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'halal_certificate_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'has_breakdown' => 'nullable|boolean',
            'breakdown' => 'nullable|array',
            'breakdown.*.child_ingredient_id' => 'required_with:breakdown|exists:m_ingredients_technical,id',
            'breakdown.*.percentage' => 'required_with:breakdown|numeric|min:0|max:100',
        ]);

        $data = $request->except(['msds_file', 'coa_file', 'specification_file']);
        $data['is_unlimited'] = $request->boolean('is_unlimited');

        // Generate ingredient_code otomatis: BB + YYMM + no urut 3 digit
        $prefix = 'BB' . now()->format('ym');
        $lastCode = IngredientsTechnical::where('ingredient_code', 'like', $prefix . '%')
            ->get('ingredient_code')
            ->map(fn($r) => (int) substr($r->ingredient_code, strlen($prefix)))
            ->max() ?? 0;
        $data['ingredient_code'] = $prefix . str_pad($lastCode + 1, 3, '0', STR_PAD_LEFT);

        if ($request->hasFile('msds_file')) {
            $data['msds_file_path'] = $request->file('msds_file')->store('ingredients/msds', 'public');
        }

        if ($request->hasFile('coa_file')) {
            $data['coa_sample_path'] = $request->file('coa_file')->store('ingredients/coa', 'public');
        }

        if ($request->hasFile('specification_file')) {
            $data['specification_file_path'] = $request->file('specification_file')->store('ingredients/specifications', 'public');
        }

        if ($request->hasFile('halal_certificate_file')) {
            $data['halal_certificate_file_path'] = $request->file('halal_certificate_file')->store('ingredients/halal_certificates', 'public');
        }

        $ingredient = IngredientsTechnical::create($data);
        $this->syncBreakdown($request, $ingredient);

        $this->recordHalalHistory($ingredient, $ingredient->only($this->halalFields()), 'created');

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Bahan teknis berhasil ditambahkan',
                'redirect' => route('ingredients-technical.index')
            ]);
        }

        return redirect()->route('ingredients-technical.index')
            ->with('success', 'Bahan teknis berhasil ditambahkan');
    }

    public function show(IngredientsTechnical $ingredientsTechnical)
    {
        $ingredientsTechnical->load(['ingredientMaster.functions', 'supplier', 'breakdowns.childIngredient.supplier']);
        $page = 'Detail Bahan Teknis';

        $stockData = Stock::where('item_type', 'IngredientsTechnical')
            ->where('item_id', $ingredientsTechnical->id)
            ->where('status_qc', 'Release')
            ->selectRaw('SUM(qty_available) as total_available, SUM(qty_total) as total_qty, SUM(qty_reserved) as total_reserved')
            ->first();
        $stockInfo = [
            'total_available' => $stockData ? (float) $stockData->total_available : 0,
            'total_qty'       => $stockData ? (float) $stockData->total_qty : 0,
            'total_reserved'  => $stockData ? (float) $stockData->total_reserved : 0,
        ];

        $halalHistories = $ingredientsTechnical->halalHistories()
            ->with('changedBy')
            ->orderByDesc('version')
            ->get();

        return view('pages.admin.logistics_lab.ingredients_technical.show', compact('ingredientsTechnical', 'page', 'stockInfo', 'halalHistories'));
    }

    public function edit(IngredientsTechnical $ingredientsTechnical)
    {
        if (!auth()->user()->can('edit ingredients technical')) {
            abort(403, 'Unauthorized action.');
        }

        $ingredientMasters = IngredientMaster::all();
        $suppliers = Supplier::all();
        $page = 'Bahan Teknis';
        $ingredient = $ingredientsTechnical;
        $ingredient->load('breakdowns.childIngredient.supplier');
        return view('pages.admin.logistics_lab.ingredients_technical.edit', compact('page', 'ingredientMasters', 'suppliers', 'ingredient'));
    }

    public function update(Request $request, IngredientsTechnical $ingredientsTechnical)
    {
        if (!auth()->user()->can('edit ingredients technical')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'ingredient_master_id' => 'required|exists:m_ingredient_master,id',
            'ingredient_name' => 'required|string|max:255',
            'noi' => 'nullable|string|max:255',
            'supplier_id' => 'required|exists:m_supplier,id',
            'appearance' => 'nullable|string|max:255',
            'odor' => 'nullable|string|max:255',
            'ph_range' => 'nullable|string|max:255',
            'shelf_life_months' => 'nullable|integer|min:1',
            'halal_status' => 'required|in:Belum,Halal',
            'halal_certification_body' => 'nullable|string|max:255',
            'halal_certificate_number' => 'nullable|string|max:255',
            'halal_certificate_start_date' => 'nullable|date',
            'halal_certificate_expired_date' => 'nullable|date|after_or_equal:halal_certificate_start_date',
            'producer_country' => 'nullable|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'technical_note' => 'nullable|string',
            'type_stock' => 'nullable|in:gudang,sample',
            'status' => 'nullable|string|max:50',
            'is_unlimited' => 'nullable|boolean',
            'msds_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'coa_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'specification_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'halal_certificate_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'has_breakdown' => 'nullable|boolean',
            'breakdown' => 'nullable|array',
            'breakdown.*.child_ingredient_id' => 'required_with:breakdown|exists:m_ingredients_technical,id',
            'breakdown.*.percentage' => 'required_with:breakdown|numeric|min:0|max:100',
        ]);

        $data = $request->except(['msds_file', 'coa_file', 'specification_file']);
        $data['is_unlimited'] = $request->boolean('is_unlimited');

        $oldHalal = $ingredientsTechnical->only($this->halalFields());

        if ($request->hasFile('msds_file')) {
            if ($ingredientsTechnical->msds_file_path) {
                Storage::disk('public')->delete($ingredientsTechnical->msds_file_path);
            }
            $data['msds_file_path'] = $request->file('msds_file')->store('ingredients/msds', 'public');
        }

        if ($request->hasFile('coa_file')) {
            if ($ingredientsTechnical->coa_sample_path) {
                Storage::disk('public')->delete($ingredientsTechnical->coa_sample_path);
            }
            $data['coa_sample_path'] = $request->file('coa_file')->store('ingredients/coa', 'public');
        }

        if ($request->hasFile('specification_file')) {
            if ($ingredientsTechnical->specification_file_path) {
                Storage::disk('public')->delete($ingredientsTechnical->specification_file_path);
            }
            $data['specification_file_path'] = $request->file('specification_file')->store('ingredients/specifications', 'public');
        }

        if ($request->hasFile('halal_certificate_file')) {
            $data['halal_certificate_file_path'] = $request->file('halal_certificate_file')->store('ingredients/halal_certificates', 'public');
        }

        $ingredientsTechnical->update($data);

        $newHalal = $ingredientsTechnical->only($this->halalFields());
        $halalChanged = false;
        foreach ($this->halalFields() as $field) {
            if ((string) ($oldHalal[$field] ?? '') !== (string) ($newHalal[$field] ?? '')) {
                $halalChanged = true;
                break;
            }
        }

        if ($halalChanged) {
            $this->recordHalalHistory($ingredientsTechnical, $newHalal, 'updated');
        }

        $this->syncBreakdown($request, $ingredientsTechnical);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Bahan teknis berhasil diperbarui',
                'redirect' => route('ingredients-technical.index')
            ]);
        }

        return redirect()->route('ingredients-technical.index')
            ->with('success', 'Bahan teknis berhasil diperbarui');
    }

    public function searchIngredients(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $exclude = (int) $request->get('exclude', 0);

        $query = IngredientsTechnical::query()->with('supplier:id,prefix,supplier_name');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('ingredient_name', 'like', "%{$q}%")
                    ->orWhere('ingredient_code', 'like', "%{$q}%");
            });
        }

        if ($exclude > 0) {
            $query->where('id', '!=', $exclude);
        }

        $items = $query->orderBy('ingredient_name')->limit(20)->get();

        return response()->json([
            'results' => $items->map(fn($i) => [
                'id' => $i->id,
                'text' => ($i->ingredient_code ? $i->ingredient_code . ' — ' : '') . $i->ingredient_name . ($i->supplier?->full_name ? ' — ' . $i->supplier->full_name : ''),
                'supplier_id' => $i->supplier_id,
                'supplier_name' => $i->supplier?->full_name,
            ]),
        ]);
    }

    public function getCoaFiles(Request $request, IngredientsTechnical $ingredientsTechnical)
    {
        $perPage = min(100, max(1, (int) $request->get('per_page', 50)));
        $page = max(1, (int) $request->get('page', 1));

        $stocks = Stock::where('item_type', 'IngredientsTechnical')
            ->where('item_id', $ingredientsTechnical->id)
            ->whereHas('coa', fn($q) => $q->whereNotNull('file_path'))
            ->with(['coa', 'warehouse', 'uom'])
            ->orderBy('date_in', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        $data = collect($stocks->items())->map(fn($stock) => [
            'stock_id'          => $stock->id,
            'batch_number'      => $stock->batch_number,
            'date_in'           => optional($stock->date_in)->format('d/m/Y'),
            'expiry_date'       => optional($stock->expiry_date)->format('d/m/Y'),
            'coa_expired_date'  => optional($stock->coa->expired_date)->format('d/m/Y'),
            'status_qc'         => $stock->status_qc,
            'qty_available'     => (float) $stock->qty_available,
            'uom_symbol'        => optional($stock->uom)->symbol ?? '',
            'warehouse'         => optional($stock->warehouse)->wh_name ?? '-',
            'file_url'          => $stock->coa->file_path ? asset('storage/' . $stock->coa->file_path) : null,
            'file_name'         => $stock->coa->file_path ? basename($stock->coa->file_path) : null,
        ])->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'total'        => $stocks->total(),
                'per_page'     => $stocks->perPage(),
                'current_page' => $stocks->currentPage(),
                'last_page'    => $stocks->lastPage(),
                'has_more'     => $stocks->hasMorePages(),
            ],
        ]);
    }

    public function downloadCoa(Request $request, IngredientsTechnical $ingredientsTechnical)
    {
        $stockId = (int) $request->get('stock_id');
        $action = $request->get('action', 'download');

        $stock = Stock::where('item_type', 'IngredientsTechnical')
            ->where('item_id', $ingredientsTechnical->id)
            ->where('id', $stockId)
            ->with('coa')
            ->firstOrFail();

        if (!$stock->coa || !$stock->coa->file_path) {
            abort(404, 'File COA tidak ditemukan.');
        }

        $filePath = storage_path('app/public/' . $stock->coa->file_path);
        if (!is_file($filePath)) {
            abort(404, 'File COA tidak ditemukan di storage.');
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $fileName = basename($stock->coa->file_path);

        if ($action === 'pdf' && in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $fpdf = new CoaImagePrintFpdf($filePath, pathinfo($fileName, PATHINFO_FILENAME));
            $pdfContent = $fpdf->build();

            return response($pdfContent)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $fpdf->getFilename() . '"');
        }

        $mime = match ($ext) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };

        // Foto lama yang masih membawa EXIF Orientation: kirim versi yang sudah lurus.
        if (in_array($ext, ['jpg', 'jpeg'])) {
            $straight = \App\Helpers\FileHelper::normalizeJpegPath($filePath);
            if ($straight) {
                return response()->download($straight, $fileName, [
                    'Content-Type' => $mime,
                ])->deleteFileAfterSend(true);
            }
        }

        return response()->download($filePath, $fileName, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    public function breakdown($id)
    {
        if (!auth()->user()->can('view ingredients technical')) {
            abort(403, 'Unauthorized action.');
        }

        $ingredient = IngredientsTechnical::with(['ingredientMaster', 'supplier', 'breakdowns.childIngredient.supplier'])
            ->findOrFail($id);

        $existingRows = $ingredient->breakdowns->map(fn($b) => [
            'id' => $b->child_ingredient_id,
            'text' => ($b->childIngredient->ingredient_code ? $b->childIngredient->ingredient_code . ' - ' : '') . $b->childIngredient->ingredient_name,
            'percentage' => (float) $b->percentage,
            'supplier_name' => optional($b->childIngredient->supplier)->full_name,
        ])->values()->all();

        $parentStockQuery = Stock::where('item_type', 'IngredientsTechnical')
            ->where('item_id', $id)
            ->where('status_qc', 'Release')
            ->with(['warehouse', 'uom']);

        $parentStockInfo = [
            'total_available' => (float) $parentStockQuery->clone()->sum('qty_available'),
            'total_qty'       => (float) $parentStockQuery->clone()->sum('qty_total'),
        ];
        $parentStockBatches = $parentStockQuery->clone()
            ->select('id', 'batch_number', 'qty_total', 'qty_available', 'qty_reserved', 'status_qc', 'warehouse_id', 'uom_id', 'date_in', 'expiry_date')
            ->orderBy('date_in')
            ->get();

        $page = 'Bahan Antara';
        return view('pages.admin.logistics_lab.ingredients_technical.breakdown', compact('page', 'ingredient', 'existingRows', 'parentStockInfo', 'parentStockBatches'));
    }

    public function storeBreakdown(Request $request, $id)
    {
        if (!auth()->user()->can('edit ingredients technical')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'has_breakdown' => 'required|boolean',
            'breakdown' => 'nullable|array',
            'breakdown.*.child_ingredient_id' => 'required_with:breakdown|exists:m_ingredients_technical,id',
            'breakdown.*.percentage' => 'required_with:breakdown|numeric|min:0|max:100',
        ]);

        $ingredient = IngredientsTechnical::findOrFail($id);

        try {
            $this->syncBreakdown($request, $ingredient);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        }

        $ingredient->load('breakdowns.childIngredient.supplier');
        $total = $ingredient->breakdowns->sum(fn($b) => (float) $b->percentage);

        return response()->json([
            'success' => true,
            'message' => $ingredient->breakdowns->isNotEmpty()
                ? 'Breakdown bahan antara berhasil disimpan'
                : 'Status bahan antara dinonaktifkan, breakdown dikosongkan',
            'count' => $ingredient->breakdowns->count(),
            'total' => round($total, 3),
        ]);
    }

    protected function syncBreakdown(Request $request, IngredientsTechnical $ingredient): void
    {
        if (!$request->boolean('has_breakdown')) {
            $ingredient->breakdowns()->delete();
            return;
        }

        $rows = collect($request->input('breakdown', []))
            ->filter(fn($r) => is_array($r) && !empty($r['child_ingredient_id']))
            ->values();

        if ($rows->isEmpty()) {
            throw ValidationException::withMessages([
                'breakdown' => ['Bahan antara minimal harus punya 1 komponen breakdown.'],
            ]);
        }

        $selfRef = $rows->first(fn($r) => (int) $r['child_ingredient_id'] === $ingredient->id);
        if ($selfRef) {
            throw ValidationException::withMessages([
                'breakdown' => ['Bahan antara tidak bisa menjadi komponen dirinya sendiri.'],
            ]);
        }

        if ($rows->pluck('child_ingredient_id')->unique()->count() !== $rows->count()) {
            throw ValidationException::withMessages([
                'breakdown' => ['Komponen breakdown tidak boleh duplikat.'],
            ]);
        }

        $total = $rows->sum(fn($r) => (float) $r['percentage']);
        if (abs($total - 100) > 0.001) {
            throw ValidationException::withMessages([
                'breakdown' => ['Total persentase breakdown harus tepat 100% (saat ini: ' . rtrim(rtrim(number_format($total, 3, '.', ''), '0'), '.') . '%).'],
            ]);
        }

        $payload = $rows->map(fn($r) => [
            'parent_ingredient_id' => $ingredient->id,
            'child_ingredient_id' => (int) $r['child_ingredient_id'],
            'percentage' => (float) $r['percentage'],
        ])->all();

        $ingredient->breakdowns()->delete();
        $ingredient->breakdowns()->createMany($payload);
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

    private function recordHalalHistory(IngredientsTechnical $ingredient, array $snapshot, string $action): void
    {
        $nextVersion = (int) IngredientHalalHistory::where('ingredient_technical_id', $ingredient->id)->max('version') + 1;

        IngredientHalalHistory::create(array_merge($snapshot, [
            'ingredient_technical_id' => $ingredient->id,
            'version' => $nextVersion,
            'action' => $action,
            'changed_by' => auth()->id(),
        ]));
    }

    public function destroy(IngredientsTechnical $ingredientsTechnical)
    {
        if (!auth()->user()->can('delete ingredients technical')) {
            abort(403, 'Unauthorized action.');
        }

        $usages = $ingredientsTechnical->usageList();
        if (!empty($usages)) {
            return response()->json([
                'success' => false,
                'message' => 'Bahan teknis tidak dapat dihapus karena masih digunakan di data lain.',
                'usages'  => $usages,
            ], 422);
        }

        if ($ingredientsTechnical->msds_file_path) {
            Storage::disk('public')->delete($ingredientsTechnical->msds_file_path);
        }

        if ($ingredientsTechnical->coa_sample_path) {
            Storage::disk('public')->delete($ingredientsTechnical->coa_sample_path);
        }

        if ($ingredientsTechnical->specification_file_path) {
            Storage::disk('public')->delete($ingredientsTechnical->specification_file_path);
        }

        if ($ingredientsTechnical->halal_certificate_file_path) {
            Storage::disk('public')->delete($ingredientsTechnical->halal_certificate_file_path);
        }

        $ingredientsTechnical->delete();

        return response()->json(['message' => 'Bahan teknis berhasil dihapus']);
    }
}
