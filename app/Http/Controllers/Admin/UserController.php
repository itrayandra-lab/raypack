<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = User::with(['roles', 'employee'])->select(['id', 'name', 'email', 'is_active', 'employee_id', 'created_at']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('is_active', fn ($row) => $row->is_active ? 'Aktif' : 'Tidak Aktif')
                ->editColumn('created_at', fn ($row) => $row->created_at->translatedFormat('d F Y H:i'))
                ->addColumn('role', fn ($row) => $row->roles->pluck('name')->first() ?? '-')
                ->addColumn('employee', function ($row) {
                    if ($row->employee) {
                        return '<span class="label label-info">' . $row->employee->name . ' (' . $row->employee->employee_id . ')</span>';
                    }
                    return '<span class="text-muted">—</span>';
                })
                ->addColumn('action', function ($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit users')) {
                        $actions .= '<a href="'.route('users.edit', $row->id).'" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i></a>';
                    }
                    
                    if (auth()->user()->can('delete users')) {
                        $actions .= '<form action="'.route('users.destroy', $row->id).'" method="POST" class="delete-form d-inline">
                                '.csrf_field().method_field('DELETE').'
                                <button type="submit" class="btn btn-xs btn-danger delete-user"><i class="fa fa-trash"></i></button>
                        </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit users') && !auth()->user()->can('delete users')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->rawColumns(['action', 'employee', 'role', 'is_active', 'created_at'])
                ->setRowClass(function ($row) {
                    return $row->is_active ? '' : 'table-danger';
                })
                ->make(true);
        }

        return view('pages.admin.master_data.users.index')->with('page', 'Pengguna');
    }

    public function create()
    {
        if (!auth()->user()->can('create users')) {
            return redirect()->route('users.index')->with('error', 'Anda tidak memiliki izin untuk menambah pengguna');
        }

        $roles = Role::all()->pluck('name');
        $employees = \App\Models\Employee::whereDoesntHave('user')->get();
        return view('pages.admin.master_data.users.create', compact('roles', 'employees'))->with('page', 'Tambah Pengguna');
    }

    public function edit(User $user)
    {
        if (!auth()->user()->can('edit users')) {
            return redirect()->route('users.index')->with('error', 'Anda tidak memiliki izin untuk mengedit pengguna');
        }

        $roles = Role::all()->pluck('name');
        $employees = \App\Models\Employee::whereDoesntHave('user')
            ->orWhere('id', $user->employee_id)
            ->get();
        return view('pages.admin.master_data.users.edit', compact('user', 'roles', 'employees'))->with('page', 'Edit Pengguna');
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create users')) {
            return redirect()->route('users.index')->with('error', 'Anda tidak memiliki izin untuk menambah pengguna');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:3|confirmed',
            'is_active' => 'required|boolean',
            'role' => 'required|exists:roles,name',
            'employee_id' => 'nullable|exists:m_employee,id|unique:users,employee_id'
        ]);

        $userData = $request->only(['name', 'email', 'is_active', 'employee_id']);
        $userData['password'] = Hash::make($request->password);
        
        $user = User::create($userData);
        $user->assignRole($request->input('role'));

        return redirect()->route('users.index')->with('success', 'User berhasil dibuat dengan role ' . ucfirst($request->input('role')));
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->can('edit users')) {
            return redirect()->route('users.index')->with('error', 'Anda tidak memiliki izin untuk mengedit pengguna');
        }

        $user = User::find($id);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:3|confirmed',
            'is_active' => 'required|boolean',
            'role' => 'required|exists:roles,name',
            'employee_id' => 'nullable|exists:m_employee,id|unique:users,employee_id,' . $user->id
        ]);

        $userData = $request->only(['name', 'email', 'is_active', 'employee_id']);
        
        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $user->update($userData);
        $user->syncRoles([$request->input('role')]);

        return redirect()->route('users.index')->with('success', 'User berhasil diperbarui');
    }

    public function destroy(User $user)
    {
        if (!auth()->user()->can('delete users')) {
            return redirect()->route('users.index')->with('error', 'Anda tidak memiliki izin untuk menghapus pengguna');
        }

        $user->delete();
        return redirect()->route('users.index')->with('success', 'User berhasil dihapus');
    }

    public function profil()
    {
        $user = Auth::user();
        return view('pages.admin.profil.index', compact('user'))->with('page', 'Akun Pribadi');
    }

    public function profilUpdate(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:3|confirmed',
        ]);

        $userData = $request->only(['name', 'email']);
        
        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $user->update($userData);

        return redirect()->back()->with('success', 'Akun berhasil diperbarui');
    }

    public function getEmployeeData($id)
    {
        $employee = \App\Models\Employee::find($id);
        if ($employee) {
            return response()->json([
                'name' => $employee->name,
                'email' => $employee->email
            ]);
        }
        return response()->json(['error' => 'Employee not found'], 404);
    }
}