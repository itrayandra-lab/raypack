<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('is_active')->default(true));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $all = collect(config('access.groups'))->collapse();
        $all->keys()->each(fn ($name) => Permission::findOrCreate($name, 'web'));
        Role::findOrCreate('owner', 'web');
        foreach (array_keys(config('access.roles')) as $role) {
            Role::findOrCreate($role, 'web')->givePermissionTo($all->filter(fn ($p) => in_array($role, $p['roles'], true))->keys()->all());
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_active'));
    }
};
