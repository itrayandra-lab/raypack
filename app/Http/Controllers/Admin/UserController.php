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
                    $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';
                    
                    if (auth()->user()->can('edit users')) {
                        $actions .= '<li><a href="'.route('users.edit', $row->id).'"><i class="fa fa-edit text-warning"></i> Edit User</a></li>';
                        $actions .= '<li><a href="'.route('users.companies', $row->id).'"><i class="fa fa-building text-info"></i> Akses Company</a></li>';
                    }
                    
                    if (auth()->user()->can('delete users')) {
                        $actions .= '<li class="divider"></li>';
                        $actions .= '<li><a href="#" class="delete-user" data-id="'.$row->id.'"><i class="fa fa-trash text-danger"></i> Hapus</a></li>';
                    }
                    
                    $actions .= '</ul></div>';
                    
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
        $user = Auth::user()->load(['employee.division', 'employee.company', 'roles']);
        return view('pages.admin.profil.index', compact('user'))->with('page', __('profile.title'));
    }

    public function profilUpdate(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:3|confirmed',
            'phone' => 'nullable|string|max:20',
        ]);

        $userData = $request->only(['name', 'email']);
        
        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $user->update($userData);

        // Update phone di employee jika ada
        if ($user->employee && $request->has('phone')) {
            $user->employee->update([
                'phone' => $request->phone
            ]);
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Profil berhasil diperbarui'
            ]);
        }

        return redirect()->back()->with('success', 'Akun berhasil diperbarui');
    }

    public function updateAvatar(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->employee) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak memiliki data karyawan'
            ], 400);
        }

        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:10240',
        ]);

        try {
            // Delete old avatar if exists
            if ($user->employee->avatar) {
                \App\Helpers\FileHelper::deleteFile($user->employee->avatar);
            }
            
            // Upload new avatar using FileHelper
            $path = \App\Helpers\FileHelper::saveFile(
                $request->file('avatar'),
                'avatars',
                'avatar_' . $user->employee->employee_id
            );
            
            // Update employee avatar path
            $user->employee->update([
                'avatar' => 'storage/' . $path
            ]);

            // Reload employee to get fresh data
            $user->load('employee');

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Foto profil berhasil diperbarui',
                    'avatar_url' => getFile('storage/' . $path),
                    'saved_path' => 'storage/' . $path
                ]);
            }

            return redirect()->back()->with('success', 'Foto profil berhasil diperbarui');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function updateSignature(Request $request)
    {
        $user = Auth::user();

        if (!$user->employee) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak memiliki data karyawan'
            ], 400);
        }

        $request->validate([
            'signature' => 'required|image|mimes:jpeg,png,jpg|max:10240',
        ]);

        try {
            if ($user->employee->signature) {
                \App\Helpers\FileHelper::deleteFile($user->employee->signature);
            }

            $path = \App\Helpers\FileHelper::saveFile(
                $request->file('signature'),
                'signatures',
                'signature_' . $user->employee->employee_id
            );

            $user->employee->update([
                'signature' => 'storage/' . $path
            ]);

            $user->load('employee');

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tanda tangan berhasil diperbarui',
                    'signature_url' => getFile('storage/' . $path),
                    'saved_path' => 'storage/' . $path
                ]);
            }

            return redirect()->back()->with('success', 'Tanda tangan berhasil diperbarui');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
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

    public function manageCompanies(User $user)
    {
        if (!auth()->user()->can('edit users')) {
            return redirect()->route('users.index')->with('error', 'Anda tidak memiliki izin');
        }

        $companies = \App\Models\Company::all();
        $userCompanies = $user->companies()->get();
        $primaryCompany = $user->companies()->wherePivot('is_primary', true)->first();
        
        $employeeCompanyId = null;
        if ($user->employee && $user->employee->company_id) {
            $employeeCompanyId = $user->employee->company_id;
            
            if ($userCompanies->isEmpty() && $employeeCompanyId) {
                $user->companies()->attach($employeeCompanyId, ['is_primary' => true]);
                $userCompanies = $user->companies()->get();
                $primaryCompany = $user->companies()->wherePivot('is_primary', true)->first();
            }
        }
        
        $page = 'Akses Company - ' . $user->name;
        return view('pages.admin.master_data.users.companies', compact('user', 'companies', 'userCompanies', 'primaryCompany', 'employeeCompanyId', 'page'));
    }

    public function updateCompanies(Request $request, User $user)
    {
        if (!auth()->user()->can('edit users')) {
            return redirect()->route('users.index')->with('error', 'Anda tidak memiliki izin');
        }

        $request->validate([
            'companies' => 'required|array|min:1',
            'companies.*' => 'exists:m_company,id',
            'primary_company' => 'required|in:' . implode(',', $request->companies ?? [])
        ]);

        $user->companies()->detach();

        foreach ($request->companies as $companyId) {
            $user->companies()->attach($companyId, [
                'is_primary' => $companyId == $request->primary_company
            ]);
        }

        return redirect()->route('users.companies', $user->id)->with('success', 'Company berhasil diupdate');
    }

    public function switchCompany(Request $request)
    {
        $request->validate([
            'company_id' => 'required'
        ]);

        $user = auth()->user();
        $companyId = $request->company_id;

        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        if ($companyId !== 'all') {
            $request->validate([
                'company_id' => 'exists:m_company,id'
            ]);

            if (!$isExcludedRole) {
                $hasAccess = $user->companies()->where('m_company.id', $companyId)->exists();

                if (!$hasAccess) {
                    return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses ke company ini'], 403);
                }
            }
        } else {
            if ($isExcludedRole) {
                $userCompanies = \App\Models\Company::all();
            } else {
                $userCompanies = $user->companies()->get();
            }
            
            if ($userCompanies->count() <= 1) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses ke All Company'], 403);
            }
        }

        session(['active_company_id' => $companyId]);

        return response()->json(['success' => true, 'message' => 'Company berhasil diubah']);
    }

    public function search(Request $request)
    {
        $query = $request->q;
        $page = $request->page ?? 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $users = User::where('is_active', true)
            ->when($query, fn($q) => $q->where(function($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('email', 'like', "%{$query}%");
            }))
            ->orderBy('name')
            ->skip($offset)
            ->take($limit)
            ->get(['id', 'name', 'email']);

        $total = User::where('is_active', true)
            ->when($query, fn($q) => $q->where(function($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('email', 'like', "%{$query}%");
            }))
            ->count();

        return response()->json([
            'users' => $users,
            'has_more' => ($offset + $limit) < $total,
        ]);
    }
}