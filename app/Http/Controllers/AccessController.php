<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class AccessController extends Controller
{
    public function edit()
    {
        $roles = Role::with('permissions')->whereIn('name', array_keys(config('access.roles')))->get()->keyBy('name');
        $granted = $roles->map(fn ($r) => $r->permissions->pluck('name')->flip());

        return view('access.edit', compact('granted'));
    }

    public function update(Request $request)
    {
        $data = $request->validate(['access' => 'nullable|array', 'access.*' => 'array']);
        $all = collect(config('access.groups'))->collapse();

        DB::transaction(function () use ($data, $all, $request) {
            foreach (config('access.roles') as $name => $label) {
                $chosen = collect($data['access'][$name] ?? [])->intersect($all->keys());
                $chosen = $chosen->merge($chosen->flatMap(fn ($p) => $all[$p]['needs'] ?? []))->unique()->values();
                $role = Role::findOrCreate($name, 'web');
                $before = $role->permissions()->pluck('name')->sort()->values();
                if ($before->all() === $chosen->sort()->values()->all()) {
                    continue;
                }
                $role->syncPermissions($chosen->all());
                $names = fn ($list) => collect($list)->map(fn ($p) => $all[$p]['label'])->implode(', ') ?: '—';
                ActivityLog::create([
                    'user_id' => $request->user()->id, 'user_name' => $request->user()->name, 'action' => 'diubah',
                    'subject_type' => 'Role', 'subject_id' => $role->id, 'label' => $label,
                    'changes' => ['ditambah' => ['', $names($chosen->diff($before))], 'dicabut' => [$names($before->diff($chosen)), '']],
                ]);
            }
        });

        return redirect()->route('access.edit')->with('ok', 'Hak akses disimpan.');
    }
}
