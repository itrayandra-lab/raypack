<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Permission;
use App\Services\PermissionImportService;
use App\Models\CustomAi;
use Yajra\DataTables\Facades\DataTables;

class RolePermissionController extends Controller
{
    public function indexRoles(Request $request)
    {
        if ($request->ajax()) {
            $query = Role::select(['id', 'name', 'created_at'])->orderBy('updated_at', 'desc');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('manage roles')
                        ? '<a href="' . route('roles.edit', $row->id) . '" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i></a>'
                        : '';
                    $aiButton = auth()->user()->hasPermissionTo('manage roles')
                        ? '<a href="' . route('roles.ai', $row->id) . '" class="btn btn-xs btn-info" title="Akses AI"><i class="fa fa-magic"></i></a>'
                        : '';
                    $deleteButton = auth()->user()->hasPermissionTo('manage roles')
                        ? '<form action="' . route('roles.destroy', $row->id) . '" method="POST" class="delete-form d-inline">' .
                            csrf_field() .
                            method_field('DELETE') .
                            '<button type="submit" class="btn btn-xs btn-danger delete-user"><i class="fa fa-trash"></i></button>' .
                        '</form>'
                        : '';
                    return '<div class="action-buttons">' . $editButton . ' ' . $aiButton . ' ' . $deleteButton . '</div>';
                })
                ->editColumn('created_at', fn ($row) => $row->created_at->translatedFormat('d F Y H:i'))
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.master_data.roles.index')->with('page', 'Roles');
    }

    public function indexPermissions(Request $request)
    {
        if ($request->ajax()) {
            $query = Permission::select(['id', 'name', 'tabel', 'created_at'])->orderBy('updated_at', 'desc');

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('tabel', fn ($row) => $row->tabel ?? '-')
                ->editColumn('created_at', fn ($row) => $row->created_at->translatedFormat('d F Y H:i'))
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('manage permissions')
                        ? '<button class="btn btn-xs btn-primary edit-permission" data-id="' . $row->id . '" data-name="' . $row->name . '" data-tabel="' . $row->tabel . '"><i class="fa fa-edit"></i></button>'
                        : '';
                    $deleteButton = auth()->user()->hasPermissionTo('manage permissions')
                        ? '<form action="' . route('permissions.destroy', $row->id) . '" method="POST" class="delete-form d-inline">' .
                            csrf_field() .
                            method_field('DELETE') .
                            '<button type="submit" class="btn btn-xs btn-danger delete-permission"><i class="fa fa-trash"></i></button>' .
                          '</form>'
                        : '';
                    return '<div class="action-buttons">' . $editButton . ' ' . $deleteButton . '</div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.master_data.permissions.index')->with('page', 'Permissions');
    }

    public function createRole()
    {
        $permissions = Permission::all();
        return view('pages.admin.master_data.roles.create', compact('permissions'))->with('page', 'Roles');
    }

    public function storeRole(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
            'permissions' => 'array',
        ], [
            'name.required' => 'Nama role wajib diisi.',
            'name.unique' => 'Nama role sudah ada, gunakan nama lain.',
        ]);

        $role = Role::create(['name' => $request->name]);
        $role->syncPermissions($request->permissions);

        return redirect()->back()->with('success', 'Role berhasil dibuat dengan permission yang dipilih.');
    }

    public function editRole(Role $role)
    {
        $permissions = Permission::all();
        return view('pages.admin.master_data.roles.edit', compact('role', 'permissions'))->with('page', 'Roles');
    }

    public function updateRole(Request $request, Role $role)
    {
        $request->validate([
            'name' => 'required|unique:roles,name,' . $role->id,
            'permissions' => 'array',
        ], [
            'name.required' => 'Nama role wajib diisi.',
            'name.unique' => 'Nama role sudah ada, gunakan nama lain.',
        ]);

        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->permissions ?? []); 

        return redirect()->back()->with('success', 'Role berhasil diperbarui.');
    }

    public function destroyRole(Role $role)
    {
        $role->delete();

        return response()->json([
            'success' => true,
            'message' => 'Role berhasil dihapus'
        ]);
    }

    public function storePermission(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:permissions,name',
            'tabel' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Nama permission wajib diisi.',
            'name.unique' => 'Nama permission sudah ada, gunakan nama lain.',
            'tabel.max' => 'Nama tabel tidak boleh lebih dari 255 karakter.',
        ]);

        Permission::create([
            'name' => $request->name,
            'tabel' => $request->tabel,
            'guard_name' => 'web',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Permission berhasil dibuat.'
        ]);
    }

    public function updatePermission(Request $request, Permission $permission)
    {
        $request->validate([
            'name' => 'required|unique:permissions,name,' . $permission->id,
            'tabel' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Nama permission wajib diisi.',
            'name.unique' => 'Nama permission sudah ada, gunakan nama lain.',
            'tabel.max' => 'Nama tabel tidak boleh lebih dari 255 karakter.',
        ]);

        $permission->update([
            'name' => $request->name,
            'tabel' => $request->tabel,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Permission berhasil diperbarui.'
        ]);
    }

    public function destroyPermission(Permission $permission)
    {
        $permission->delete();

        return response()->json([
            'success' => true,
            'message' => 'Permission berhasil dihapus.'
        ]);
    }

    public function getImportInstructions()
    {
        $instructions = [
            'Download template Excel terlebih dahulu',
            'Template sudah berisi semua permissions dari referensi sistem',
            'Nama Permission: Wajib diisi, harus unik (contoh: view users, create companies)',
            'Tabel/Prefix: Opsional, untuk mengelompokkan permissions',
            'Guard Name: Wajib diisi, pilih web atau api (biasanya web)',
            'Anda dapat menambah, edit, atau hapus permissions sesuai kebutuhan',
            'Gunakan format yang konsisten untuk nama permission',
            'Hapus permissions yang tidak diperlukan dari template',
            'Format file: .xlsx atau .xls, maksimal 10MB'
        ];

        return response()->json(['instructions' => $instructions]);
    }

    public function downloadTemplate()
    {
        $service = new PermissionImportService();
        return $service->downloadTemplate();
    }

    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls|max:10240'
        ]);

        try {
            $service = new PermissionImportService();
            $result = $service->import($request->file('import_file'));

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'summary' => $result['summary'],
                    'errors' => $result['errors']
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                    'summary' => $result['summary'],
                    'errors' => $result['errors']
                ], 422);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses file: ' . $e->getMessage()
            ], 500);
        }
    }

    public function export()
    {
        $exporter = new \App\Exports\PermissionsExport();
        return $exporter->export();
    }

    public function editAi(Role $role)
    {
        $allAi = CustomAi::where('is_active', true)->orderBy('modul')->get();
        $assignedIds = \App\Models\AccessAi::where('role_id', $role->id)->pluck('custom_ai_id')->toArray();
        return view('pages.admin.master_data.roles.ai', compact('role', 'allAi', 'assignedIds'))->with('page', 'Roles');
    }

    public function updateAi(Request $request, Role $role)
    {
        $aiIds = $request->input('ai_ids', []);

        \App\Models\AccessAi::where('role_id', $role->id)->delete();

        foreach ($aiIds as $aiId) {
            \App\Models\AccessAi::create([
                'role_id'      => $role->id,
                'custom_ai_id' => $aiId,
            ]);
        }

        return redirect()->route('roles.ai', $role->id)->with('success', 'Akses AI berhasil disimpan.');
    }
}