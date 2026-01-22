<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\User;

class DebugPermissions extends Command
{
    protected $signature = 'permission:debug';
    protected $description = 'Debug permission system and show current state';

    public function handle()
    {
        $this->info('=== PERMISSION SYSTEM DEBUG ===');
        $this->newLine();
        
        // Check permissions
        $this->info('📋 PERMISSIONS:');
        $permissions = Permission::all();
        $this->table(
            ['ID', 'Name', 'Tabel', 'Guard', 'Created'],
            $permissions->map(function($p) {
                return [
                    $p->id,
                    $p->name,
                    $p->tabel ?? '-',
                    $p->guard_name,
                    $p->created_at->format('Y-m-d H:i')
                ];
            })
        );
        
        $this->newLine();
        
        // Check roles
        $this->info('👥 ROLES:');
        $roles = Role::with('permissions')->get();
        foreach ($roles as $role) {
            $this->line("Role: {$role->name} (ID: {$role->id})");
            $this->line("Permissions: " . $role->permissions->pluck('name')->join(', '));
            $this->newLine();
        }
        
        // Check users with roles
        $this->info('👤 USERS WITH ADMIN ROLES:');
        $users = User::whereHas('roles', function($query) {
            $query->whereIn('id', [1, 2]);
        })->with('roles', 'permissions')->get();
        
        foreach ($users as $user) {
            $this->line("User: {$user->name} (ID: {$user->id})");
            $this->line("Roles: " . $user->roles->pluck('name')->join(', '));
            $this->line("Direct Permissions: " . $user->permissions->pluck('name')->join(', '));
            $this->line("All Permissions: " . $user->getAllPermissions()->pluck('name')->join(', '));
            $this->newLine();
        }
        
        // Check for duplicates
        $this->info('🔍 CHECKING FOR DUPLICATES:');
        $duplicates = Permission::select('name', 'guard_name')
            ->groupBy('name', 'guard_name')
            ->havingRaw('COUNT(*) > 1')
            ->get();
            
        if ($duplicates->count() > 0) {
            $this->error('Found duplicate permissions:');
            foreach ($duplicates as $dup) {
                $this->line("- {$dup->name} ({$dup->guard_name})");
            }
        } else {
            $this->info('✓ No duplicate permissions found');
        }
        
        return 0;
    }
}