<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class NotificationEventPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::firstOrCreate(
            ['name' => 'manage notification events', 'guard_name' => 'web'],
            ['tabel' => 'notifications']
        );

        Role::whereIn('name', ['Super Admin', 'super admin', 'IT Raycorp', 'Admin', 'admin'])->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permission));

        if ($this->command) {
            $this->command->info('Notification event permission is ready.');
        }
    }
}
