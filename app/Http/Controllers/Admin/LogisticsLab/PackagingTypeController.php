<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\PackagingType;
use App\Models\Material;
use App\Services\PackagingTypeImportService;
use Illuminate\Http\Request;
use App\Models\Uom;
use Yajra\DataTables\Facades\DataTables;

class PackagingTypeController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $packagingTypes = PackagingType::all();
            
            return DataTables::of($packagingTypes)
                ->addIndexColumn()
                ->addColumn('material_name', function($row) {
                    try {
                        if ($row->material_id) {
                            $material = Material::find($row->material_id);
                            return $material ? $material->name : 'Material not found';
                        }
                        return $row->material ?: '-';
                    } catch (\Exception $e) {
                        return $row->material ?: '-';
                    }
                })
                ->addColumn('capacity_display', function($row) {
                    try {
                        if ($row->capacity_value && $row->uom_id) {
                            $uom = Uom::find($row->uom_id);
                            return $row->capacity_value . ' ' . ($uom ? $uom->symbol : '');
                        }
                        return $row->capacity ?: '-';
                    } catch (\Exception $e) {
                        return $row->capacity ?: '-';
                    }
                })
                ->addColumn('type_badge', function($row) {
                    $badge = $row->type == 'Primary' ? 'primary' : 'success';
                    return '<span class="badge badge-'.$badge.'">'.$row->type.'</span>';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit packaging types')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-packaging" 
                                data-id="'.$row->id.'" 
                                data-package_name="'.$row->package_name.'" 
                                data-material_id="'.($row->material_id ?? '').'" 
                                data-capacity="'.($row->capacity ?? '').'" 
                                data-capacity_value="'.($row->capacity_value ?? '').'" 
                                data-uom_id="'.($row->uom_id ?? '').'" 
                                data-type="'.$row->type.'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete packaging types')) {
                        $actions .= '
                            <form action="'.route('packaging-types.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-packaging">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit packaging types') && !auth()->user()->can('delete packaging types')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->rawColumns(['type_badge', 'action'])
                ->make(true);
        }

        $page = 'Master Kemasan';
        $materials = Material::orderBy('name')->get();
        $uoms = Uom::orderBy('name')->get();
        return view('pages.admin.logistics_lab.packaging_type.index', compact('page', 'materials', 'uoms'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'package_name' => 'required|string|max:255',
            'material_id' => 'required|exists:m_material,id',
            'capacity' => 'nullable|string|max:255',
            'capacity_value' => 'nullable|numeric|min:0',
            'uom_id' => 'nullable|exists:m_uom,id',
            'type' => 'required|in:Primary,Secondary,Packaging Features'
        ]);

        $material = Material::find($request->material_id);

        $data = $request->all();
        $data['material'] = $material->name;

        PackagingType::create($data);

        return response()->json(['message' => 'Master kemasan berhasil ditambahkan']);
    }

    public function update(Request $request, PackagingType $packagingType)
    {
        if (!auth()->user()->can('edit packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'package_name' => 'required|string|max:255',
            'material_id' => 'required|exists:m_material,id',
            'capacity' => 'nullable|string|max:255',
            'capacity_value' => 'nullable|numeric|min:0',
            'uom_id' => 'nullable|exists:m_uom,id',
            'type' => 'required|in:Primary,Secondary,Packaging Features'
        ]);

        $packagingType->update($request->all());

        return response()->json(['message' => 'Master kemasan berhasil diperbarui']);
    }

    public function destroy(PackagingType $packagingType)
    {
        if (!auth()->user()->can('delete packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $packagingType->delete();

        return response()->json(['message' => 'Master kemasan berhasil dihapus']);
    }

    public function getImportInstructions()
    {
        $instructions = [
            'Download template Excel terlebih dahulu',
            'Isi data sesuai format yang tersedia di template',
            'Nama Kemasan: Wajib diisi, nama lengkap kemasan produk',
            'Material: Wajib diisi, pilih dari dropdown material yang tersedia',
            'Nilai Kapasitas: Opsional, nilai numerik kapasitas (contoh: 30, 50)',
            'Satuan: Opsional, pilih dari dropdown satuan yang tersedia',
            'Kapasitas Lama: Opsional, format lama untuk kompatibilitas',
            'Tipe: Wajib diisi, pilih Primary atau Secondary dari dropdown',
            'Hapus data contoh sebelum mengisi data sebenarnya',
            'Pastikan Material dan Satuan sudah terdaftar di sistem',
            'Format file: .xlsx atau .xls, maksimal 10MB'
        ];

        return response()->json(['instructions' => $instructions]);
    }

    public function downloadTemplate()
    {
        if (!auth()->user()->can('create packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $service = new PackagingTypeImportService();
        return $service->downloadTemplate();
    }

    public function import(Request $request)
    {
        if (!auth()->user()->can('create packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls|max:10240'
        ]);

        try {
            $service = new PackagingTypeImportService();
            $result = $service->import($request->file('import_file'));

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'success_count' => $result['success_count'],
                    'error_count' => $result['error_count']
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                    'errors' => $result['errors'],
                    'success_count' => $result['success_count'],
                    'error_count' => $result['error_count']
                ], 422);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses file: ' . $e->getMessage()
            ], 500);
        }
    }
}