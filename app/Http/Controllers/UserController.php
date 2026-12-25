<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public const ROLES = ['owner' => 'Owner', 'sales' => 'Sales', 'purchasing' => 'Purchasing', 'finance' => 'Finance'];

    public function index(Request $request)
    {
        $users = User::with('roles')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User]);
    }

    public function store(Request $request)
    {
        $this->save(new User, $request);

        return redirect()->route('users.index')->with('ok', 'Pengguna ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        // Owner tidak bisa mencabut perannya sendiri, supaya selalu ada yang bisa mengelola pengguna.
        if ($user->is($request->user()) && $request->input('role') !== 'owner') {
            return back()->with('error', 'Anda tidak bisa mengubah peran akun sendiri.');
        }
        if ($user->is($request->user()) && ! $request->boolean('is_active', true)) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }
        if ($this->isLastOwner($user) && ($request->input('role') !== 'owner' || ! $request->boolean('is_active', true))) {
            return back()->with('error', 'Harus ada minimal satu Owner yang aktif.');
        }
        $this->save($user, $request);

        return redirect()->route('users.index')->with('ok', 'Pengguna diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }
        if ($this->isLastOwner($user)) {
            return back()->with('error', 'Harus ada minimal satu Owner yang aktif.');
        }
        // Akun yang pernah membuat dokumen dipertahankan supaya jejaknya tidak hilang.
        if (ActivityLog::where('user_id', $user->id)->exists() || Quotation::where('created_by', $user->id)->exists()
            || Invoice::where('verified_by', $user->id)->exists()) {
            return back()->with('error', 'Pengguna ini punya riwayat pekerjaan. Nonaktifkan saja akunnya.');
        }
        $user->delete();

        return redirect()->route('users.index')->with('ok', 'Pengguna dihapus.');
    }

    private function isLastOwner(User $user): bool
    {
        return $user->hasRole('owner') && ! User::role('owner')->where('is_active', true)->whereKeyNot($user->id)->exists();
    }

    private function save(User $user, Request $request): void
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email,'.$user->id,
            'role' => 'required|in:'.implode(',', array_keys(self::ROLES)),
            'sales_code' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:30',
            'password' => [$user->exists ? 'nullable' : 'required', Password::min(8)],
        ], [], ['role' => 'peran', 'sales_code' => 'Sales ID', 'phone' => 'nomor telepon']);

        DB::transaction(function () use ($user, $data, $request) {
            $role = $data['role'];
            unset($data['role']);
            if (empty($data['password'])) {
                unset($data['password']);
            }
            $oldRole = $user->exists ? (string) $user->getRoleNames()->first() : '';
            $user->fill($data + ['is_active' => $request->boolean('is_active', true)])->save();
            Role::findOrCreate($role, 'web');
            $user->syncRoles([$role]);
            if ($oldRole !== '') {
                $user->logChange('peran', $oldRole, $role);
            }
        });
    }
}
