<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Permission;
use Yajra\DataTables\Facades\DataTables;

class RolePermissionController extends Controller
{
    # Menampilkan daftar role
    public function indexRoles(Request $request)
    {
        if ($request->ajax()) {
            $query = Role::select(['id', 'name', 'created_at'])->orderBy('id', 'desc');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('manage roles')
                        ? '<a href="' . route('roles.edit', $row->id) . '" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i></a>'
                        : '';
                    $deleteButton = auth()->user()->hasPermissionTo('manage roles')
                        ? '<form action="' . route('roles.destroy', $row->id) . '" method="POST" class="delete-form d-inline">' .
                            csrf_field() .
                            method_field('DELETE') .
                            '<button type="submit" class="btn btn-xs btn-danger delete-user"><i class="fa fa-trash"></i></button>' .
                        '</form>'
                        : '';
                    return '<div class="action-buttons">' . $editButton . ' ' . $deleteButton . '</div>';
                })
                ->editColumn('created_at', fn ($row) => $row->created_at->translatedFormat('d F Y H:i'))
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.roles.index')->with('page', 'Roles');
    }

    # Menampilkan daftar permission
    public function indexPermissions(Request $request)
    {
        if ($request->ajax()) {
            $query = Permission::select(['id', 'name', 'tabel', 'created_at'])->orderBy('id', 'desc');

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

        return view('pages.admin.permissions.index')->with('page', 'Permissions');
    }

    # Menampilkan form untuk membuat role baru
    public function createRole()
    {
        $permissions = Permission::all();
        return view('pages.admin.roles.create', compact('permissions'))->with('page', 'Roles');
    }

    # Menyimpan role baru ke database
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

        return redirect()->route('roles.index')->with('success', 'Role berhasil dibuat dengan permission yang dipilih.');
    }

    # Menampilkan form untuk mengedit role
    public function editRole(Role $role)
    {
        $permissions = Permission::all();
        return view('pages.admin.roles.edit', compact('role', 'permissions'))->with('page', 'Roles');
    }

    # Memperbarui data role di database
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

        return redirect()->route('roles.index')->with('success', 'Role berhasil diperbarui.');
    }

    # Menghapus role dari database
    public function destroyRole(Role $role)
    {
        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Role berhasil dihapus.');
    }

    # Menampilkan form untuk membuat permission baru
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

    # Menampilkan form untuk mengedit permission
    public function editPermission(Permission $permission)
    {
        return view('pages.admin.permissions.edit', compact('permission'))->with('page', 'Permissions');
    }

    # Memperbarui data permission di database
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

    # Menghapus permission dari database
    public function destroyPermission(Permission $permission)
    {
        $permission->delete();

        return response()->json([
            'success' => true,
            'message' => 'Permission berhasil dihapus.'
        ]);
    }
}