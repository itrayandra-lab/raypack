<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Employee;
use Illuminate\Http\Request;
use function Illuminate\Log\log;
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
            $query = User::with('roles')->select(['id', 'name', 'email', 'is_active', 'created_at']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('is_active', fn ($row) => $row->is_active ? 'Aktif' : 'Tidak Aktif')
                ->editColumn('created_at', fn ($row) => $row->created_at->translatedFormat('d F Y H:i'))
                ->addColumn('role', fn ($row) => $row->roles->pluck('name')->first() ?? '-')
                ->addColumn('employee', function ($row) {
                    $employee = $row->employee;
                    if (!$employee) {
                        return '<span class="text-muted">—</span>';
                    }
                    return '<span class="label label-info">' . $employee->name . '</span>';
                })
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('edit users')
                        ? '<button class="btn btn-xs btn-primary edit-user" data-id="'.$row->id.'" data-name="'.$row->name.'" data-email="'.$row->email.'" data-is_active="'.$row->is_active.'" data-role="'.$row->roles->pluck('name')->first().'"><i class="fa fa-edit"></i></button>'
                        : '';

                    $connectBtn = auth()->user()->hasPermissionTo('edit users')
                        ? '<button class="btn btn-xs btn-warning connect-employee" data-id="'.$row->id.'" data-employee-id="'.$row->employee?->id.'">
                                <i class="fa fa-link"></i>
                        </button>'
                        : '';

                    $disconnectBtn = ($row->employee && auth()->user()->hasPermissionTo('edit users'))
                        ? '<button class="btn btn-xs btn-danger disconnect-employee" data-id="'.$row->id.'" title="Putuskan dari '.$row->employee->name.'">
                                <i class="fa fa-unlink"></i>
                        </button>'
                        : '';

                    $deleteButton = auth()->user()->hasPermissionTo('delete users')
                        ? '<form action="'.route('users.destroy', $row->id).'" method="POST" class="delete-form d-inline">
                                '.csrf_field().method_field('DELETE').'
                                <button type="submit" class="btn btn-xs btn-danger delete-user"><i class="fa fa-trash"></i></button>
                        </form>'
                        : '';

                    return '<div class="action-buttons">'.$editButton.' '.$connectBtn.' '.$disconnectBtn.' '.$deleteButton.'</div>';
                })
                ->rawColumns(['action', 'employee', 'role', 'is_active', 'created_at'])
                ->setRowClass(function ($row) {
                    return $row->is_active ? '' : 'table-danger';
                })
                ->make(true);
        }

        $roles = Role::all()->pluck('name');
        return view('pages.admin.master_data.users.index', compact('roles'))->with('page', 'Users');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:3|confirmed',
            'is_active' => 'required|boolean',
            'role' => 'required|exists:roles,name',
        ]);

        $userData = $request->only(['name', 'email', 'is_active']);
        $userData['password'] = Hash::make($request->password);
        
        $user = User::create($userData);
        $user->assignRole($request->input('role'));

        return response()->json([
            'success' => true,
            'message' => 'User berhasil dibuat dengan role ' . ucfirst($request->input('role'))
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = User::find($id);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:3|confirmed',
            'is_active' => 'required|boolean',
            'role' => 'required|exists:roles,name',
        ]);

        $userData = $request->only(['name', 'email', 'is_active']);
        
        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $user->update($userData);
        $user->syncRoles([$request->input('role')]);

        return response()->json([
            'success' => true,
            'message' => 'User berhasil diperbarui'
        ]);
    }

    public function destroy(User $user)
    {
        $user->delete();
        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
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
            'password' => 'nullable|string|min:3|confirmed',
        ]);

        $userData = $request->only(['name']);
        
        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $user->update($userData);

        return redirect()->back()->with('success', 'Akun berhasil diperbarui');
    }

    public function connectEmployee(Request $request, $id)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id'
        ]);

        $user = User::findOrFail($id);
        $employee = Employee::findOrFail($request->employee_id);

        if ($employee->user_id && $employee->user_id != $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Employee ini sudah terhubung dengan user lain.'
            ], 400);
        }

        Employee::where('user_id', $user->id)->update(['user_id' => null]);

        $employee->update(['user_id' => $user->id]);

        return response()->json([
            'success' => true,
            'message' => 'Employee berhasil dihubungkan.'
        ]);
    }

    public function disconnectEmployee($id)
    {
        $user = User::findOrFail($id);
        Employee::where('user_id', $user->id)->update(['user_id' => null]);

        return response()->json([
            'success' => true,
            'message' => 'Koneksi employee berhasil dihapus.'
        ]);
    }
}