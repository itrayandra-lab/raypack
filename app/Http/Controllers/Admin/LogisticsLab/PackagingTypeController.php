<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\PackagingType;
use App\Models\PackagingMaster;
use App\Models\Material;
use App\Models\Supplier;
use App\Services\PackagingTypeImportService;
use Illuminate\Http\Request;
use App\Models\Uom;
use Yajra\DataTables\Facades\DataTables;

class PackagingTypeController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $packagingTypes = PackagingType::with(['materialRelation', 'uom', 'product', 'supplier', 'product.brand'])->withTrashed()->get();
            
            return DataTables::of($packagingTypes)
                ->addIndexColumn()
                ->addColumn('full_name', function($row) {
                    return \App\Models\PackagingType::formatDisplayName($row);
                })
                ->addColumn('material_name', function($row) {
                    // Prioritas: relasi materialRelation, fallback ke kolom material (string)
                    if ($row->materialRelation) {
                        return $row->materialRelation->name;
                    }
                    // Fallback ke kolom material yang berisi string
                    return $row->material ?: '-';
                })
                ->addColumn('product_name', function($row) {
                    if (!$row->product) return '-';
                    $name = $row->product->name;
                    if ($row->product->brand) {
                        $name = $row->product->brand->brand_name . ' — ' . $name;
                    }
                    return $name;
                })
                ->addColumn('item', function($row) {
                    return $row->item ?: '-';
                })
                ->addColumn('supplier_name', function($row) {
                    return $row->supplier ? $row->supplier->supplier_name : '-';
                })
                ->addColumn('status', function($row) {
                    if ($row->trashed()) {
                        return '<span class="label label-default">Diarsipkan</span>';
                    }
                    return $row->is_active
                        ? '<span class="label label-success">Aktif</span>'
                        : '<span class="label label-warning">Non Aktif</span>';
                })
                ->addColumn('uom_name', function($row) {
                    return $row->uom ? $row->uom->name : '-';
                })
                ->addColumn('capacity_display', function($row) {
                    if ($row->netto && $row->uom) {
                        // Remove .00 from display
                        $netto = $row->netto;
                        if (floor($netto) == $netto) {
                            $netto = (int)$netto;
                        }
                        return $netto . ' ' . $row->uom->symbol;
                    }
                    return '-';
                })
                ->addColumn('type_badge', function($row) {
                    $badges = [
                        'Primary' => 'primary',
                        'Primary Master' => 'info',
                        'Secondary' => 'success',
                        'Secondary Master' => 'warning',
                        'Tertiary' => 'default',
                        'Packaging Features' => 'danger',
                    ];
                    $badge = $badges[$row->type] ?? 'default';
                    $canEdit = auth()->user()->can('edit packaging types');
                    if ($canEdit) {
                        return '<a href="javascript:void(0)" class="editable-type" data-id="'.$row->id.'" data-type="'.e($row->type).'"><span class="badge badge-'.$badge.'">'.$row->type.'</span></a>';
                    }
                    return '<span class="badge badge-'.$badge.'">'.$row->type.'</span>';
                })
                ->addColumn('image_thumb', function($row) {
                    if ($row->image) {
                        return '<img src="'.asset('storage/'.$row->image).'" style="width:50px;height:50px;object-fit:cover;border-radius:4px;border:1px solid #eee">';
                    }
                    return '<span class="text-muted">—</span>';
                })
                ->addColumn('action', function($row) {
                    $actions = '';

                    if (auth()->user()->can('edit packaging types')) {
                        if (!$row->trashed()) {
                            $actions .= '
                                <a href="'.route('packaging-types.edit', $row->id).'" class="btn btn-warning btn-xs" style="margin-right:2px">
                                    <i class="fa fa-edit"></i>
                                </a>';
                        }
                    }

                    if (auth()->user()->can('delete packaging types')) {
                        if ($row->trashed()) {
                            $actions .= '
                                <form action="'.route('packaging-types.restore', $row->id).'" method="POST" style="display: inline;" class="restore-form">
                                    '.csrf_field().'
                                    <button type="submit" class="btn btn-default btn-xs">
                                        <i class="fa fa-undo"></i>
                                    </button>
                                </form>';
                        } else {
                            $actions .= '
                                <a href="'.route('packaging-types.toggle-active', $row->id).'" class="btn btn-'.($row->is_active ? 'warning' : 'success').' btn-xs" style="margin-right:2px">
                                    <i class="fa fa-'.($row->is_active ? 'times' : 'check').'"></i>
                                </a>
                                <form action="'.route('packaging-types.destroy', $row->id).'" method="POST" style="display: inline;" class="delete-form">
                                    '.csrf_field().'
                                    '.method_field('DELETE').'
                                    <button type="submit" class="btn btn-danger btn-xs">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </form>';
                        }
                    }

                    if (empty($actions)) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }

                    return $actions;
                })
                ->rawColumns(['type_badge', 'image_thumb', 'status', 'action'])
                ->make(true);
        }

        $page = 'Kemasan';
        return view('pages.admin.logistics_lab.packaging_type.index', compact('page'));
    }

    public function create()
    {
        if (!auth()->user()->can('create packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $page = 'Tambah Kemasan';
        $materials = Material::orderBy('name')->get();
        $uoms = Uom::orderBy('name')->get();
        $products = \App\Models\Product::with('brand:id,brand_name')->orderBy('name')->get();
        $suppliers = Supplier::whereIn('supplier_type_id', [47, 49])->orderBy('supplier_name')->get();
        $packagingMasters = PackagingMaster::orderBy('name')->get();
        
        return view('pages.admin.logistics_lab.packaging_type.create', compact('page', 'materials', 'uoms', 'products', 'suppliers', 'packagingMasters'));
    }

    public function edit(PackagingType $packagingType)
    {
        if (!auth()->user()->can('edit packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $page = 'Edit Kemasan';
        $materials = Material::orderBy('name')->get();
        $uoms = Uom::orderBy('name')->get();
        $products = \App\Models\Product::with('brand:id,brand_name')->orderBy('name')->get();
        $suppliers = Supplier::whereIn('supplier_type_id', [47, 49])->orderBy('supplier_name')->get();
        $packagingMasters = PackagingMaster::orderBy('name')->get();
        
        return view('pages.admin.logistics_lab.packaging_type.edit', compact('page', 'packagingType', 'materials', 'uoms', 'products', 'suppliers', 'packagingMasters'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'package_name' => 'required|string|max:255',
            'material_id' => 'nullable|exists:m_material,id',
            'product_id' => 'nullable|exists:m_products,id',
            'item' => 'nullable|string|max:1000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'supplier_id' => 'nullable|exists:m_supplier,id',
            'netto' => 'nullable|numeric|min:0',
            'uom_id' => 'nullable|exists:m_uom,id',
            'type' => 'required|in:Primary,Secondary,Tertiary,Packaging Features,Primary Master,Secondary Master'
        ]);

        $data = $request->except('image');
        
        // Set material name if material_id is provided, otherwise set to null
        if ($request->material_id) {
            $material = Material::find($request->material_id);
            if ($material) {
                $data['material'] = $material->name;
            }
        } else {
            $data['material'] = null;
        }

        // Handle image upload
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('packaging_images', 'public');
        }

        // Auto-create packaging master if not exists
        if ($request->package_name) {
            PackagingMaster::firstOrCreate(
                ['name' => $request->package_name],
                ['name' => $request->package_name]
            );
        }

        PackagingType::create($data);

        return redirect()->route('packaging-types.index')->with('success', 'Kemasan berhasil ditambahkan');
    }

    public function update(Request $request, PackagingType $packagingType)
    {
        if (!auth()->user()->can('edit packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'package_name' => 'required|string|max:255',
            'material_id' => 'nullable|exists:m_material,id',
            'product_id' => 'nullable|exists:m_products,id',
            'item' => 'nullable|string|max:1000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'supplier_id' => 'nullable|exists:m_supplier,id',
            'netto' => 'nullable|numeric|min:0',
            'uom_id' => 'nullable|exists:m_uom,id',
            'type' => 'required|in:Primary,Secondary,Tertiary,Packaging Features,Primary Master,Secondary Master'
        ]);

        $data = $request->except('image');
        
        // Set material name if material_id is provided, otherwise set to null
        if ($request->material_id) {
            $material = Material::find($request->material_id);
            if ($material) {
                $data['material'] = $material->name;
            }
        } else {
            $data['material'] = null;
        }

        // Handle image upload
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($packagingType->image && \Illuminate\Support\Facades\Storage::disk('public')->exists($packagingType->image)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($packagingType->image);
            }
            $data['image'] = $request->file('image')->store('packaging_images', 'public');
        }

        // Auto-create packaging master if not exists
        if ($request->package_name) {
            PackagingMaster::firstOrCreate(
                ['name' => $request->package_name],
                ['name' => $request->package_name]
            );
        }

        $packagingType->update($data);

        return redirect()->route('packaging-types.index')->with('success', 'Kemasan berhasil diperbarui');
    }

    public function toggleActive($id)
    {
        if (!auth()->user()->can('delete packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $packagingType = PackagingType::withTrashed()->findOrFail($id);
        $packagingType->is_active = !$packagingType->is_active;
        $packagingType->save();

        $status = $packagingType->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->route('packaging-types.index')->with('success', "Kemasan berhasil $status");
    }

    public function updateType(Request $request, $id)
    {
        if (!auth()->user()->can('edit packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'type' => 'required|in:Primary,Secondary,Tertiary,Packaging Features,Primary Master,Secondary Master'
        ]);

        $packagingType = PackagingType::withTrashed()->findOrFail($id);
        $packagingType->type = $request->type;
        $packagingType->save();

        $badges = [
            'Primary' => 'primary',
            'Primary Master' => 'info',
            'Secondary' => 'success',
            'Secondary Master' => 'warning',
            'Tertiary' => 'default',
            'Packaging Features' => 'danger',
        ];
        $badge = $badges[$request->type] ?? 'default';

        return response()->json([
            'success' => true,
            'message' => 'Tipe kemasan berhasil diubah',
            'type' => $request->type,
            'badge' => $badge,
        ]);
    }

    public function destroy(PackagingType $packagingType)
    {
        if (!auth()->user()->can('delete packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $packagingType->is_active = false;
        $packagingType->delete();

        return redirect()->route('packaging-types.index')->with('success', 'Kemasan berhasil diarsipkan');
    }

    public function restore($id)
    {
        if (!auth()->user()->can('delete packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $packagingType = PackagingType::withTrashed()->findOrFail($id);
        $packagingType->is_active = true;
        $packagingType->restore();

        return redirect()->route('packaging-types.index')->with('success', 'Kemasan berhasil dipulihkan');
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
            'Tipe: Wajib diisi, pilih Primary Master atau Secondary Master dari dropdown',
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
