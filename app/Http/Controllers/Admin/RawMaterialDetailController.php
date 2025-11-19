<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\FunctionMaterial;
use App\Models\RawMaterial;
use App\Models\RawMaterialDetail;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class RawMaterialDetailController extends Controller
{
    
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = RawMaterialDetail::with(['supplier', 'rawMaterial', 'functionMaterial'])->select('raw_material_details.*');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('supplier_name', fn ($row) => $row?->supplier?->prefix . ' ' . $row?->supplier?->name ?? '-')
                ->addColumn('raw_material_name', fn ($row) => $row?->rawMaterial?->name ?? '-')
                ->addColumn('function_name', fn ($row) => $row?->functionMaterial?->name ?? $row->function ?? '-')
                ->editColumn('code', function ($row) {
                    return '<a href="javascript:void(0)" class="text-primary detail-trigger" data-id="' . $row->id . '">' . $row->code . '</a>';
                })
                ->addColumn('action', function ($row) {
                    $editUrl = route('materialdetail.edit', $row->id);
                    $editButton = auth()->user()->can('edit materialdetail') ? '<a href="' . $editUrl . '" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i></a>' : '';
                    $deleteButton = auth()->user()->can('delete materialdetail') ? '<button class="btn btn-xs btn-danger delete-btn" data-id="' . $row->id . '"><i class="fa fa-trash"></i></button>' : '';
                    return '<div class="action-buttons">' . $editButton . ' ' . $deleteButton . '</div>';
                })
                ->rawColumns(['code', 'action'])
                ->make(true);
        }

        return view('pages.admin.materialdetail.index')->with('page', 'Detail Bahan Baku');
    }

    public function create()
    {
        return view('pages.admin.materialdetail.create')->with('page', 'Detail Bahan Baku');
    }

    public function store(Request $request)
    {
        $validated = $this->validateRequest($request);

        DB::beginTransaction();
        try {
            $materialDetail = RawMaterialDetail::create($validated);

            $this->uploadFiles($request, $materialDetail);

            DB::commit();
            
            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Detail Bahan Baku berhasil ditambahkan.']);
            }
            
            return redirect()->route('materialdetail.index')->with('success', 'Detail Bahan Baku berhasil ditambahkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Gagal menambahkan data: ' . $e->getMessage()], 422);
            }
            return redirect()->back()->with('error', 'Gagal menambahkan data: ' . $e->getMessage())->withInput();
        }
    }

    public function show(RawMaterialDetail $materialdetail)
    {
        $materialdetail->load(['supplier', 'rawMaterial', 'functionMaterial', 'files']);
        return response()->json($materialdetail);
    }


    public function edit(RawMaterialDetail $materialdetail)
    {
        $materialdetail->load(['supplier', 'rawMaterial', 'functionMaterial', 'files']);
        return view('pages.admin.materialdetail.edit', compact('materialdetail'))->with('page', 'Detail Bahan Baku');
    }

    public function update(Request $request, RawMaterialDetail $materialdetail)
    {
        $validated = $this->validateRequest($request, $materialdetail->id);
        
        DB::beginTransaction();
        try {
            $materialdetail->update($validated);

            $this->uploadFiles($request, $materialdetail);

            DB::commit();
            
            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Detail Bahan Baku berhasil diperbarui.']);
            }
            
            return redirect()->route('materialdetail.index')->with('success', 'Detail Bahan Baku berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Gagal memperbarui data: ' . $e->getMessage()], 422);
            }
            return redirect()->back()->with('error', 'Gagal memperbarui data: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(RawMaterialDetail $materialdetail)
    {
        try {
            DB::transaction(function () use ($materialdetail) {
                foreach ($materialdetail->files as $file) {
                    Storage::disk('public')->delete($file->file_path);
                    $file->delete();
                }
                $materialdetail->delete();
            });

            return response()->json(['success' => true, 'message' => 'Detail Bahan Baku berhasil dihapus.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal menghapus data.'], 500);
        }
    }

    private function validateRequest(Request $request, $id = null)
    {
        $rules = [
            'code' => 'required|string|unique:raw_material_details,code,' . $id,
            'supplier_id' => 'required|exists:suppliers,id',
            'type' => 'required|integer',
            'raw_material_id' => 'required|exists:raw_materials,id',
            'function_materials_id' => 'required|exists:function_materials,id',
            'is_halal' => 'required|boolean',
            'stock_type' => 'nullable|string',
            'stock_quantity' => 'nullable|integer',
            'manufacturer' => 'nullable|string|max:255',
            'manufacturer_country' => 'nullable|string|max:255',
            'dosage_form' => 'required|string|max:255',
            'halal_certified_by' => 'nullable|string|max:255',
            'halal_certificate_number' => 'nullable|string|max:255',
            'halal_certificate_expiry' => 'nullable|date',
            'file_msds' => 'nullable|file|mimes:pdf,doc,docx,jpg,png|max:2048',
            'file_halal' => 'nullable|file|mimes:pdf,doc,docx,jpg,png|max:2048',
            'other_files.*' => 'nullable|file|mimes:pdf,doc,docx,jpg,png,xls,xlsx|max:2048',
        ];

        return $request->validate($rules);
    }

    private function uploadFiles(Request $request, RawMaterialDetail $materialDetail)
    {
        $fileTypes = [
            'file_msds' => 'MSDS',
            'file_halal' => 'Sertifikat Halal',
            'file_spesifikasi' => 'Spesifikasi'
        ];

        foreach ($fileTypes as $inputName => $typeName) {
            if ($request->hasFile($inputName)) {
                $oldFile = $materialDetail->files()->where('type', $typeName)->first();
                if ($oldFile) {
                    Storage::disk('public')->delete($oldFile->file_path);
                    $oldFile->delete();
                }
                
                $file = $request->file($inputName);
                $path = $file->store('material_files', 'public');
                $materialDetail->files()->create([
                    'name' => $file->getClientOriginalName(),
                    'type' => $typeName,
                    'file_path' => $path,
                ]);
            }
        }
        
        if ($request->hasFile('other_files')) {
            foreach ($request->file('other_files') as $otherFile) {
                $path = $otherFile->store('material_files', 'public');
                $materialDetail->files()->create([
                    'name' => $otherFile->getClientOriginalName(),
                    'type' => 'Lainnya',
                    'file_path' => $path,
                ]);
            }
        }
    }

    public function searchSuppliers(Request $request)
    {
        $term = $request->input('term', '');

        $suppliers = Supplier::where(function ($query) use ($term) {
                $query->where('name', 'LIKE', '%' . $term . '%')
                    ->orWhere('code', 'LIKE', '%' . $term . '%')
                    ->orWhere('prefix', 'LIKE', '%' . $term . '%');
            })
            ->select('id', DB::raw("CONCAT(COALESCE(prefix, ''), ' ', name) as text"))
            ->limit(20)
            ->get();

        return response()->json(['results' => $suppliers]);
    }


    public function searchRawMaterials(Request $request)
    {
        $term = $request->input('term', '');
        $materials = RawMaterial::where('name', 'LIKE', '%' . $term . '%')
             ->select('id', 'name as text')
             ->limit(20)->get();
        return response()->json(['results' => $materials]);
    }

    public function getRawMaterialDetails(Request $request)
    {
        $id = $request->query('id');

        $material = RawMaterial::select('dosage_form', 'function_materials_id')
            ->with('functionMaterial:id,name')
            ->findOrFail($id);

        return response()->json([
            'dosage_form' => $material->dosage_form,
            'function_material' => [
                'id'   => $material->function_materials_id,
                'text' => $material->functionMaterial?->name
            ]
        ]);
    }

    public function searchFunctionMaterials(Request $request)
    {
        $term = $request->input('term', '');
        $functions = FunctionMaterial::where('name', 'LIKE', '%' . $term . '%')
            ->select('id', 'name as text')
            ->limit(20)->get();
        return response()->json(['results' => $functions]);
    }
}
