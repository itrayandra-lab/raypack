<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\ResourceMachine;
use App\Services\ResourceMachineImportService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ResourceMachineController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $machines = ResourceMachine::all();
            
            return DataTables::of($machines)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit resource machines')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-machine" 
                                data-id="'.$row->id.'" 
                                data-machine_name="'.$row->machine_name.'" 
                                data-code_mc="'.$row->code_mc.'" 
                                data-process_type="'.$row->process_type.'" 
                                data-max_cap_kg="'.$row->max_cap_kg.'" 
                                data-status="'.$row->status.'" 
                                data-description="'.($row->description ?? '').'" 
                                data-last_maintenance="'.($row->last_maintenance ? $row->last_maintenance->format('Y-m-d') : '').'" 
                                data-next_maintenance="'.($row->next_maintenance ? $row->next_maintenance->format('Y-m-d') : '').'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete resource machines')) {
                        $actions .= '
                            <form action="'.route('resource-machines.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-machine">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit resource machines') && !auth()->user()->can('delete resource machines')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->editColumn('status', function($row) {
                    $badges = [
                        'Active' => 'success',
                        'Maintenance' => 'warning',
                        'Inactive' => 'danger'
                    ];
                    $badge = $badges[$row->status] ?? 'secondary';
                    return '<span class="badge badge-'.$badge.'">'.$row->status.'</span>';
                })
                ->editColumn('maintenance_status', function($row) {
                    $status = $row->maintenance_status;
                    $badges = [
                        'Overdue' => 'danger',
                        'Due Soon' => 'warning',
                        'Normal' => 'success',
                        'No Schedule' => 'secondary'
                    ];
                    $badge = $badges[$status] ?? 'secondary';
                    return '<span class="badge badge-'.$badge.'">'.$status.'</span>';
                })
                ->rawColumns(['action', 'status', 'maintenance_status'])
                ->make(true);
        }

        $page = 'Mesin Produksi';
        return view('pages.admin.logistics_lab.resource_machine.index', compact('page'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create resource machines')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menambah data'], 403);
        }

        $request->validate([
            'machine_name' => 'required|string|max:255',
            'code_mc' => 'required|string|max:255|unique:m_resource_machine,code_mc',
            'process_type' => 'required|in:Mixing,Filling,Packaging,Heating,Cooling,Homogenizing',
            'max_cap_kg' => 'required|numeric|min:0',
            'status' => 'required|in:Active,Maintenance,Inactive',
            'description' => 'nullable|string',
            'last_maintenance' => 'nullable|date',
            'next_maintenance' => 'nullable|date|after:last_maintenance'
        ]);

        ResourceMachine::create($request->all());

        return response()->json(['message' => 'Mesin berhasil ditambahkan']);
    }

    public function update(Request $request, ResourceMachine $resourceMachine)
    {
        if (!auth()->user()->can('edit resource machines')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk mengubah data'], 403);
        }

        $request->validate([
            'machine_name' => 'required|string|max:255',
            'code_mc' => 'required|string|max:255|unique:m_resource_machine,code_mc,' . $resourceMachine->id,
            'process_type' => 'required|in:Mixing,Filling,Packaging,Heating,Cooling,Homogenizing',
            'max_cap_kg' => 'required|numeric|min:0',
            'status' => 'required|in:Active,Maintenance,Inactive',
            'description' => 'nullable|string',
            'last_maintenance' => 'nullable|date',
            'next_maintenance' => 'nullable|date|after:last_maintenance'
        ]);

        $resourceMachine->update($request->all());

        return response()->json(['message' => 'Mesin berhasil diperbarui']);
    }

    public function destroy(ResourceMachine $resourceMachine)
    {
        if (!auth()->user()->can('delete resource machines')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus data'], 403);
        }

        $resourceMachine->delete();

        return response()->json(['message' => 'Mesin berhasil dihapus']);
    }

    public function getImportInstructions()
    {
        $instructions = [
            'Download template Excel terlebih dahulu',
            'Isi data sesuai format yang tersedia di template',
            'Nama Mesin: Wajib diisi, nama lengkap mesin produksi',
            'Kode Mesin: Wajib diisi, kode unik (tidak boleh duplikat)',
            'Tipe Proses: Wajib diisi, pilih dari dropdown yang tersedia',
            'Kapasitas Max: Wajib diisi, kapasitas maksimal dalam kilogram',
            'Status: Wajib diisi, pilih Active/Maintenance/Inactive',
            'Deskripsi: Opsional, deskripsi detail mesin',
            'Maintenance Terakhir: Opsional, format tanggal YYYY-MM-DD',
            'Maintenance Berikutnya: Opsional, harus setelah maintenance terakhir',
            'Hapus data contoh sebelum mengisi data sebenarnya',
            'Format file: .xlsx atau .xls, maksimal 10MB'
        ];

        return response()->json(['instructions' => $instructions]);
    }

    public function downloadTemplate()
    {
        if (!auth()->user()->can('create resource machines')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk mengunduh template'], 403);
        }

        $service = new ResourceMachineImportService();
        return $service->downloadTemplate();
    }

    public function import(Request $request)
    {
        if (!auth()->user()->can('create resource machines')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk import data'], 403);
        }

        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls|max:10240'
        ]);

        try {
            $service = new ResourceMachineImportService();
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
