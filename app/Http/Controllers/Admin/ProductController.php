<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brand;
use App\Models\Brands;
use App\Models\Product;
use App\Models\Formulation;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\ProductNetWeight;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Product::with(['brand', 'formulation', 'netWeights'])
                ->select(['id', 'name', 'brand_id', 'formulation_id', 'notification_number'])
                ->orderBy('id', 'desc');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('brand', fn($row) => $row->brand?->name ?? '-')
                ->addColumn('formulation', fn($row) => $row->formulation?->code ?? '-')
                ->addColumn('net_weights', function ($row) {
                    if ($row->netWeights->isEmpty()) {
                        return '-';
                    }
                    
                    $listItems = $row->netWeights->map(function($nw) {
                        $display_weight = (float)$nw->net_weight;
                        if ($display_weight == (int)$display_weight) {
                            $display_weight = (int)$display_weight;
                        }
                        return "<li> {$display_weight} {$nw->unit}</li>";
                    })->implode('');

                    return "<ul class='list-unstyled' style='margin-bottom: 0; padding-left: 0;'>{$listItems}</ul>";
                })
                ->addColumn('notification_number', function($row) {
                    if ($row->notification_number) {
                        return $row->notification_number;
                    }
                    $editUrl = route('product.edit', $row->id);
                    return '<a href="'.$editUrl.'" class="btn btn-xs btn-warning" title="Lengkapi No. Notifikasi">Lengkapi NA</a>';
                })
                ->addColumn('action', function ($row) {
                    $editUrl = route('product.edit', $row->id);
                    $deleteUrl = route('product.destroy', $row->id);

                    $editBtn = auth()->user()->hasPermissionTo('edit product')
                        ? '<a href="'.$editUrl.'" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i></a>'
                        : '';

                    $deleteBtn = auth()->user()->hasPermissionTo('delete product')
                        ? '<form action="'.$deleteUrl.'" method="POST" class="d-inline delete-form">
                                '.csrf_field().method_field('DELETE').'
                                <button type="submit" class="btn btn-xs btn-danger">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>'
                        : '';

                    return '<div class="action-buttons text-center">'.$editBtn.' '.$deleteBtn.'</div>';
                })
                ->rawColumns(['action', 'net_weights', 'notification_number'])
                ->make(true);
        }

        return view('pages.admin.marketing.product.index', [
            'page' => 'Produk'
        ]);
    }

    public function create()
    {
        return view('pages.admin.marketing.product.create', [
            'page' => 'Produk'
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'brand_id' => 'required',
            'rename_original_id' => 'nullable|numeric|exists:brands,id',
            'formulation_id' => 'required|exists:formulations,id',
            'notification_number' => 'nullable|string|max:50|unique:products,notification_number',
            'net_weights' => 'required|array|min:1',
            'net_weights.*.net_weight' => 'required|numeric|min:0.01',
            'net_weights.*.unit' => 'required|string|max:10',
        ]);

        $brandInput = $request->input('brand_id');
        $originalBrandId = $request->input('rename_original_id');
        $finalBrandId = null;

        if (!is_numeric($brandInput)) {
            $brandInput = Str::upper($brandInput);
        }

        DB::transaction(function () use ($request, $brandInput, $originalBrandId, &$finalBrandId) {
            
            if (!is_numeric($brandInput) && is_numeric($originalBrandId)) {
                
                $brand = Brands::find($originalBrandId);
                
                if ($brand && $brand->name !== $brandInput) {
                    $exists = Brands::where('name', $brandInput)->where('id', '!=', $originalBrandId)->exists();
                    if ($exists) {
                        throw new \Exception("Nama brand '{$brandInput}' sudah ada. Rename dibatalkan.");
                    }
                    $brand->name = $brandInput;
                    $brand->save();
                }
                $finalBrandId = $originalBrandId; 
            
            } elseif (!is_numeric($brandInput)) {
                
                $brand = Brands::firstOrCreate(
                    ['name' => $brandInput]
                );
                $finalBrandId = $brand->id;

            } else {
                $finalBrandId = $brandInput;
            }

            if (!$finalBrandId) {
                throw new \Exception("Gagal menentukan Brand ID.");
            }

            $product = Product::create([
                'name' => $request->name,
                'brand_id' => $finalBrandId,
                'formulation_id' => $request->formulation_id,
                'notification_number' => $request->notification_number,
            ]);

            foreach ($request->net_weights as $nw) {
                $product->netWeights()->create([
                    'net_weight' => $nw['net_weight'],
                    'unit' => Str::upper($nw['unit']),
                ]);
            }
        });

        if (session()->has('exception')) {
            return redirect()->back()
                ->withErrors(['brand_id' => session('exception')])
                ->withInput();
        }
        
        $message = $request->rename_original_id && !is_numeric($request->brand_id) 
            ? 'Produk berhasil disimpan DAN master brand telah di-rename.'
            : 'Produk berhasil ditambahkan.';

        return redirect()->route('product.index')
            ->with('success', $message);
    }

    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $product->load([
            'netWeights', 
            'brand', 
            'formulation.request.customer', 
            'formulation.request.brand'
        ]);

        return view('pages.admin.marketing.product.edit', [
            'page' => 'Produk',
            'product' => $product
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'brand_id' => 'required',
            'rename_original_id' => 'nullable|numeric|exists:brands,id',
            'formulation_id' => 'required|exists:formulations,id',
            'notification_number' => 'nullable|string|max:50|unique:products,notification_number,' . $id,
            'net_weights' => 'required|array|min:1',
            'net_weights.*.net_weight' => 'required|numeric|min:0.01',
            'net_weights.*.unit' => 'required|string|max:10',
        ]);

        $product = Product::findOrFail($id);

        $brandInput = $request->input('brand_id');
        $originalBrandId = $request->input('rename_original_id');
        $finalBrandId = null;

        if (!is_numeric($brandInput)) {
            $brandInput = Str::upper($brandInput);
        }

        DB::transaction(function () use ($request, $product, $brandInput, $originalBrandId, &$finalBrandId) {
            
            if (!is_numeric($brandInput) && is_numeric($originalBrandId)) {
                
                $brand = Brands::find($originalBrandId);
                
                if ($brand && $brand->name !== $brandInput) {
                    $exists = Brands::where('name', $brandInput)->where('id', '!=', $originalBrandId)->exists();
                    if ($exists) {
                        throw new \Exception("Nama brand '{$brandInput}' sudah ada. Rename dibatalkan.");
                    }
                    $brand->name = $brandInput;
                    $brand->save();
                }
                $finalBrandId = $originalBrandId; 
            
            } elseif (!is_numeric($brandInput)) {
                
                $brand = Brands::firstOrCreate(
                    ['name' => $brandInput]
                );
                $finalBrandId = $brand->id;

            } else {
                $finalBrandId = $brandInput;
            }

            if (!$finalBrandId) {
                throw new \Exception("Gagal menentukan Brand ID.");
            }

            $product->update([
                'name' => $request->name,
                'brand_id' => $finalBrandId,
                'formulation_id' => $request->formulation_id,
                'notification_number' => $request->notification_number,
            ]);

            $product->netWeights()->delete();

            foreach ($request->net_weights as $nw) {
                $product->netWeights()->create([
                    'net_weight' => $nw['net_weight'],
                    'unit' => Str::upper($nw['unit']),
                ]);
            }
        });

        if (session()->has('exception')) {
            return redirect()->back()
                ->withErrors(['brand_id' => session('exception')])
                ->withInput();
        }
        
        $message = $request->rename_original_id && !is_numeric($request->brand_id) 
            ? 'Produk berhasil disimpan DAN master brand telah di-rename.'
            : 'Produk berhasil diperbarui.';

        return redirect()->route('product.index')
            ->with('success', $message);
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->delete();
        return response()->json(['success' => true, 'message' => 'Produk dihapus.']);
    }

    public function getBrands(Request $request)
    {
        $term = $request->input('term', '');
        $brands = Brands::query()
            ->when($term, fn($q) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name'])
            ->map(fn($b) => [
                'id' => $b->id,
                'text' => $b->name
            ]);

        return response()->json($brands);
    }

    public function getFormulations(Request $request)
    {
        $term = $request->input('term', '');
        $page = $request->input('page', 1);
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $successFormulationIds = DB::table('delivery_note_details')
                                    ->where('sample_status', 'success')
                                    ->pluck('formulations_id')
                                    ->unique();

        $query = Formulation::query()
            ->whereIn('id', $successFormulationIds)
            ->when($term, fn($q) => $q->where('code', 'like', "%{$term}%"))
            ->with('request.customer', 'request.brand') 
            ->orderBy('code');
            
        $totalCount = $query->count();
        $formulations = $query->offset($offset)->limit($limit)->get();

        $results = $formulations->map(function($f) {
            $detail = [
                'product_name' => $f->request->product_name ?? 'N/A',
                'customer_name' => $f->request->customer->name ?? 'N/A',
                'brand_id' => $f->request->brand_id,
                'brand_name' => $f->request->brand->name ?? 'N/A',
                'formulation_type' => $f->formulation_type,
                'trial' => $f->trial
            ];
            
            return [
                'id' => $f->id,
                'text' => $f->code,
                'detail' => $detail
            ];
        });

        return response()->json([
            'results' => $results,
            'pagination' => [
                'more' => ($offset + $limit) < $totalCount
            ]
        ]);
    }
}