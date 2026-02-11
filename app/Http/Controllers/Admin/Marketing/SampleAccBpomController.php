<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Http\Controllers\Controller;
use App\Models\SampleAccBpomRequest;
use App\Models\Formula;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class SampleAccBpomController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->can('view sample acc bpom')) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if ($request->ajax()) {
            $requests = SampleAccBpomRequest::with(['formula.sampleRequest.customer', 'creator', 'nettoDetails.uom'])
                ->select('t_sample_acc_bpom_request.*')
                ->orderBy('request_date', 'desc') 
                ->orderBy('created_at', 'desc'); 
            
            return DataTables::of($requests)
                ->addIndexColumn()
                ->addColumn('formatted_request_date', function($row) {
                    return $row->request_date ? \Carbon\Carbon::parse($row->request_date)->format('d/m/Y') : '-';
                })
                ->addColumn('formula_info', function($row) {
                    return '
                        <div>
                            <strong class="text-primary">' . ($row->formula->formula_no ?? '-') . '</strong><br>
                            <span class="text-muted">' . ($row->formula->product_name ?? '-') . '</span>
                        </div>
                    ';
                })
                ->addColumn('customer_info', function($row) {
                    return $row->formula->sampleRequest->customer->nama_customer ?? '-';
                })
                ->addColumn('bpom_info', function($row) {
                    return '
                        <div>
                            <strong>' . $row->bpom_brand_name . '</strong><br>
                            <span class="text-muted">' . $row->bpom_product_name . '</span><br>
                            <small>' . $row->formatted_netto . '</small><br>
                            <small class="text-info">' . $row->bpom_packaging_type . '</small>
                        </div>
                    ';
                })
                ->addColumn('status_info', function($row) {
                    return '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';
                    
                    // View action - always available
                    $actions .= '<li><a href="' . route('marketing.sample-acc-bpom.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    
                    // Edit action - only for pending or revision_needed status
                    if (($row->status_acc === 'pending' || $row->status_acc === 'revision_needed') && auth()->user()->can('edit sample acc bpom')) {
                        $actions .= '<li><a href="' . route('marketing.sample-acc-bpom.edit', $row->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    }
                    
                    $actions .= '</ul></div>';
                    
                    return $actions;
                })
                ->rawColumns(['formula_info', 'bpom_info', 'status_info', 'action'])
                ->make(true);
        }
        
        $page = 'ACC Sampel & BPOM';
        return view('pages.admin.marketing.sample_acc_bpom.index', compact('page'));
    }

    public function create()
    {
        if (!auth()->user()->can('create sample acc bpom')) {
            abort(403);
        }

        $page = 'Buat ACC Sampel & BPOM';
        return view('pages.admin.marketing.sample_acc_bpom.create', compact('page'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create sample acc bpom')) {
            return back()->with('error', 'Anda tidak memiliki izin untuk membuat ACC Sampel & BPOM.');
        }

        $request->validate([
            'request_date' => 'required|date',
            'formula_id' => 'required|exists:t_formula,id',
            'bpom_brand_name' => 'required|string|max:255',
            'bpom_product_name' => 'required|string|max:255',
            'netto_entries' => 'required|array|min:1',
            'netto_entries.*.value' => 'required|numeric|min:0',
            'netto_entries.*.uom_id' => 'required|exists:m_uom,id',
            'bpom_packaging_type' => 'required|string|max:255',
            'product_knowledge_file' => 'nullable|file|mimes:pdf|max:10240', 
            'additional_note' => 'nullable|string',
            'customer_id_for_brand' => 'required|exists:m_customer,id'
        ]);

        $data = $request->except(['netto_entries', 'selected_brand_id', 'customer_id_for_brand']);
        $data['created_by'] = auth()->id();

        // Handle brand creation if it's a new brand
        $brandName = $request->bpom_brand_name;
        if ($request->selected_brand_id) {
            // Existing brand selected
            $brand = \App\Models\Brand::find($request->selected_brand_id);
            if ($brand) {
                $data['bpom_brand_name'] = $brand->brand_name;
            }
        } else {
            // Check if brand exists for this customer
            $existingBrand = \App\Models\Brand::where('brand_name', $brandName)
                ->where('customer_id', $request->customer_id_for_brand)
                ->first();
            
            if (!$existingBrand) {
                // Create new brand with auto-generated code
                $brandCode = strtoupper(substr($brandName, 0, 3)) . '-' . str_pad(\App\Models\Brand::where('customer_id', $request->customer_id_for_brand)->count() + 1, 3, '0', STR_PAD_LEFT);
                
                \App\Models\Brand::create([
                    'brand_name' => $brandName,
                    'brand_code' => $brandCode,
                    'customer_id' => $request->customer_id_for_brand
                ]);
            }
            
            $data['bpom_brand_name'] = $brandName;
        }

        if ($request->hasFile('product_knowledge_file')) {
            $file = $request->file('product_knowledge_file');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('sample_acc_bpom/product_knowledge', $filename, 'public');
            $data['product_knowledge_file'] = $path;
        }

        // Create main record
        $accRequest = SampleAccBpomRequest::create($data);

        // Create netto details
        foreach ($request->netto_entries as $netto) {
            if (!empty($netto['value']) && !empty($netto['uom_id'])) {
                $accRequest->nettoDetails()->create([
                    'netto_value' => $netto['value'],
                    'netto_uom_id' => $netto['uom_id']
                ]);
            }
        }

        return redirect()->route('marketing.sample-acc-bpom.index')
            ->with('success', 'ACC Sampel & BPOM berhasil dibuat');
    }

    public function show($id)
    {
        if (!auth()->user()->can('view sample acc bpom')) {
            abort(403);
        }

        $accRequest = SampleAccBpomRequest::with(['formula.sampleRequest.customer', 'creator', 'nettoDetails.uom'])->findOrFail($id);
        
        $page = 'Detail ACC Sampel & BPOM';
        return view('pages.admin.marketing.sample_acc_bpom.show', compact('page', 'accRequest'));
    }

    public function edit($id)
    {
        if (!auth()->user()->can('edit sample acc bpom')) {
            abort(403);
        }

        $accRequest = SampleAccBpomRequest::with(['nettoDetails.uom'])->findOrFail($id);
        
        if (!in_array($accRequest->status_acc, ['pending', 'revision_needed'])) {
            return redirect()->route('marketing.sample-acc-bpom.index')
                ->with('error', 'Hanya request dengan status pending atau revision needed yang dapat diedit.');
        }
        
        $page = 'Edit ACC Sampel & BPOM';
        return view('pages.admin.marketing.sample_acc_bpom.edit', compact('page', 'accRequest'));
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->can('edit sample acc bpom')) {
            return back()->with('error', 'Anda tidak memiliki izin untuk mengedit ACC Sampel & BPOM.');
        }

        $accRequest = SampleAccBpomRequest::findOrFail($id);
        
        if (!in_array($accRequest->status_acc, ['pending', 'revision_needed'])) {
            return redirect()->route('marketing.sample-acc-bpom.index')
                ->with('error', 'Hanya request dengan status pending atau revision needed yang dapat diedit.');
        }

        $request->validate([
            'request_date' => 'required|date',
            'formula_id' => 'required|exists:t_formula,id',
            'bpom_brand_name' => 'required|string|max:255',
            'bpom_product_name' => 'required|string|max:255',
            'netto_entries' => 'required|array|min:1',
            'netto_entries.*.value' => 'required|numeric|min:0',
            'netto_entries.*.uom_id' => 'required|exists:m_uom,id',
            'bpom_packaging_type' => 'required|string|max:255',
            'product_knowledge_file' => 'nullable|file|mimes:pdf|max:10240',
            'additional_note' => 'nullable|string'
        ]);

        $data = $request->except('netto_entries');

        if ($request->hasFile('product_knowledge_file')) {
            if ($accRequest->product_knowledge_file) {
                Storage::disk('public')->delete($accRequest->product_knowledge_file);
            }
            
            $file = $request->file('product_knowledge_file');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('sample_acc_bpom/product_knowledge', $filename, 'public');
            $data['product_knowledge_file'] = $path;
        }

        // Update main record
        $accRequest->update($data);

        // Delete existing netto details and create new ones
        $accRequest->nettoDetails()->delete();
        
        foreach ($request->netto_entries as $netto) {
            if (!empty($netto['value']) && !empty($netto['uom_id'])) {
                $accRequest->nettoDetails()->create([
                    'netto_value' => $netto['value'],
                    'netto_uom_id' => $netto['uom_id']
                ]);
            }
        }

        return redirect()->route('marketing.sample-acc-bpom.index')
            ->with('success', 'ACC Sampel & BPOM berhasil diperbarui');
    }

    public function searchFormula(Request $request)
    {
        try {
            $search = $request->get('q', '');
            
            if (strlen($search) < 2) {
                return response()->json(['results' => []]);
            }
            
            $formulas = Formula::with(['sampleRequest.customer'])
                ->where(function($query) use ($search) {
                    $query->where('formula_no', 'like', "%{$search}%")
                          ->orWhere('product_name', 'like', "%{$search}%");
                })
                ->whereIn('status', ['release', 'approved'])
                ->limit(20)
                ->get();

            $results = [];
            foreach ($formulas as $formula) {
                $results[] = [
                    'id' => $formula->id,
                    'text' => $formula->formula_no . ' - ' . ($formula->product_name ?? 'No Name'),
                    'formula_no' => $formula->formula_no,
                    'product_name' => $formula->product_name ?? '',
                    'request_no' => $formula->sampleRequest->no_request ?? '-',
                    'customer_name' => $formula->sampleRequest->customer->nama_customer ?? '-',
                    'customer_id' => $formula->sampleRequest->customer->id ?? null,
                    'status' => $formula->status
                ];
            }
            
            return response()->json([
                'results' => $results,
                'total_count' => count($results)
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'results' => [],
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function searchBrands(Request $request)
    {
        try {
            $search = $request->get('q', '');
            $customerId = $request->get('customer_id');
            
            if (!$customerId) {
                return response()->json(['results' => []]);
            }
            
            $query = \App\Models\Brand::where('customer_id', $customerId);
            
            if ($search) {
                $query->where('brand_name', 'like', "%{$search}%");
            }
            
            $brands = $query->limit(20)->get();

            $results = [];
            foreach ($brands as $brand) {
                $results[] = [
                    'id' => $brand->id,
                    'text' => $brand->brand_name,
                    'brand_name' => $brand->brand_name,
                    'brand_code' => $brand->brand_code,
                    'customer_id' => $brand->customer_id
                ];
            }
            
            return response()->json([
                'results' => $results,
                'total_count' => count($results)
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'results' => [],
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function searchProductByFormula(Request $request)
    {
        try {
            $formulaId = $request->get('formula_id');
            
            if (!$formulaId) {
                return response()->json(['products' => []]);
            }
            
            $products = \App\Models\Product::with(['brand', 'variants.uom'])
                ->where('formulation_id', $formulaId)
                ->get();
            
            $productList = [];
            foreach ($products as $product) {
                $productList[] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'brand_name' => $product->brand->brand_name,
                    'brand_id' => $product->brand->id,
                    'variants' => $product->variants->map(function($variant) {
                        // Ambil nilai sebelum koma saja (contoh: 10,000 -> 10)
                        $nettoValue = $variant->netto;
                        if (strpos($nettoValue, ',') !== false) {
                            $nettoValue = explode(',', $nettoValue)[0];
                        }
                        
                        return [
                            'netto' => $nettoValue,
                            'uom_id' => $variant->uom_id,
                            'uom_name' => $variant->uom->name,
                            'uom_symbol' => $variant->uom->symbol
                        ];
                    })
                ];
            }
            
            return response()->json(['products' => $productList]);
            
        } catch (\Exception $e) {
            return response()->json([
                'products' => [],
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function storeBrand(Request $request)
    {
        try {
            $request->validate([
                'brand_name' => 'required|string|max:255',
                'brand_code' => 'required|string|max:255',
                'customer_id' => 'required|exists:m_customer,id'
            ]);

            $brand = \App\Models\Brand::create([
                'brand_name' => $request->brand_name,
                'brand_code' => $request->brand_code,
                'customer_id' => $request->customer_id
            ]);

            return response()->json([
                'success' => true,
                'brand' => [
                    'id' => $brand->id,
                    'brand_name' => $brand->brand_name,
                    'brand_code' => $brand->brand_code,
                    'customer_id' => $brand->customer_id
                ],
                'message' => 'Brand berhasil ditambahkan'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan brand: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateBrand(Request $request, $id)
    {
        try {
            $brand = \App\Models\Brand::findOrFail($id);
            
            $request->validate([
                'brand_name' => 'required|string|max:255',
                'brand_code' => 'required|string|max:255',
                'customer_id' => 'required|exists:m_customer,id'
            ]);

            $brand->update([
                'brand_name' => $request->brand_name,
                'brand_code' => $request->brand_code,
                'customer_id' => $request->customer_id
            ]);

            return response()->json([
                'success' => true,
                'brand' => [
                    'id' => $brand->id,
                    'brand_name' => $brand->brand_name,
                    'brand_code' => $brand->brand_code,
                    'customer_id' => $brand->customer_id
                ],
                'message' => 'Brand berhasil diperbarui'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui brand: ' . $e->getMessage()
            ], 500);
        }
    }
}