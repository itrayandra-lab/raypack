<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\IngredientsTechnical;
use App\Models\IngredientMaster;
use App\Models\IngredientFunction;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class IngredientsTechnicalController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $ingredients = IngredientsTechnical::with(['ingredientMaster.functions', 'supplier']);
            
            return DataTables::of($ingredients)
                ->addIndexColumn()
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
                ->filterColumn('country_manufacturer', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('producer_country', 'like', "%{$keyword}%")
                          ->orWhere('manufacturer', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('ingredient_code', function($row) {
                    return $row->ingredient_code;
                })
                ->addColumn('master_supplier', function($row) {
                    $masterName = $row->ingredientMaster ? $row->ingredientMaster->name : '-';
                    $supplierName = $row->supplier ? $row->supplier->getFullNameAttribute() : '-';
                    return '<div style="line-height: 1.4;">
                                <strong>' . $masterName . '</strong><br>
                                <small class="text-muted"><i class="fa fa-truck"></i> ' . $supplierName . '</small>
                            </div>';
                })
                ->addColumn('function_names', function($row) {
                    return $row->ingredientMaster && $row->ingredientMaster->functions ? 
                           $row->ingredientMaster->functions->pluck('function_name')->implode(', ') : '-';
                })
                ->addColumn('country_manufacturer', function($row) {
                    // Get country full name from code
                    $countryCode = $row->producer_country;
                    $countryName = '-';
                    if ($countryCode) {
                        $countries = \App\Models\IngredientsTechnical::getAsianCountries();
                        $countryName = $countries[$countryCode] ?? $countryCode;
                    }
                    
                    $manufacturer = $row->manufacturer ?: '-';
                    
                    if ($countryName === '-' && $manufacturer === '-') {
                        return '-';
                    }
                    
                    return '<div style="line-height: 1.4;">
                                <span><i class="fa fa-globe"></i> ' . $countryName . '</span><br>
                                <small class="text-muted"><i class="fa fa-industry"></i> ' . $manufacturer . '</small>
                            </div>';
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
                ->rawColumns(['master_supplier', 'country_manufacturer', 'halal_status', 'type_stock', 'status', 'action'])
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
            'supplier_id' => 'required|exists:m_supplier,id',
            'appearance' => 'nullable|string|max:255',
            'odor' => 'nullable|string|max:255',
            'ph_range' => 'nullable|string|max:255',
            'shelf_life_months' => 'nullable|integer|min:1',
            'halal_status' => 'required|in:Belum,Halal',
            'halal_certification_body' => 'nullable|string|max:255',
            'halal_certificate_number' => 'nullable|string|max:255',
            'producer_country' => 'nullable|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'technical_note' => 'nullable|string',
            'type_stock' => 'nullable|in:gudang,sample',
            'status' => 'nullable|string|max:50',
            'is_unlimited' => 'nullable|boolean',
            'msds_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'coa_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'specification_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240'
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

        IngredientsTechnical::create($data);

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
        $ingredientsTechnical->load(['ingredientMaster.functions', 'supplier']);
        $page = 'Detail Bahan Teknis';
        return view('pages.admin.logistics_lab.ingredients_technical.show', compact('ingredientsTechnical', 'page'));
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
            'supplier_id' => 'required|exists:m_supplier,id',
            'appearance' => 'nullable|string|max:255',
            'odor' => 'nullable|string|max:255',
            'ph_range' => 'nullable|string|max:255',
            'shelf_life_months' => 'nullable|integer|min:1',
            'halal_status' => 'required|in:Belum,Halal',
            'halal_certification_body' => 'nullable|string|max:255',
            'halal_certificate_number' => 'nullable|string|max:255',
            'producer_country' => 'nullable|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'technical_note' => 'nullable|string',
            'type_stock' => 'nullable|in:gudang,sample',
            'status' => 'nullable|string|max:50',
            'is_unlimited' => 'nullable|boolean',
            'msds_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'coa_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'specification_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240'
        ]);

        $data = $request->except(['msds_file', 'coa_file', 'specification_file']);
        $data['is_unlimited'] = $request->boolean('is_unlimited');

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

        $ingredientsTechnical->update($data);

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

    public function destroy(IngredientsTechnical $ingredientsTechnical)
    {
        if (!auth()->user()->can('delete ingredients technical')) {
            abort(403, 'Unauthorized action.');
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

        $ingredientsTechnical->delete();

        return response()->json(['message' => 'Bahan teknis berhasil dihapus']);
    }
}
