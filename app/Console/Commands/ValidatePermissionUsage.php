<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ValidatePermissionUsage extends Command
{
    protected $signature = 'permission:validate-usage';
    protected $description = 'Validate that all permissions used in routes and views exist in permissions_reference.json';

    public function handle()
    {
        $this->info('🔍 Validating permission usage in routes and views...');
        
        // Get permissions from JSON
        $jsonPermissions = $this->getPermissionsFromJson();
        
        if (empty($jsonPermissions)) {
            $this->error('❌ Could not load permissions from JSON!');
            return 1;
        }

        $this->info("📋 Found " . count($jsonPermissions) . " permissions in JSON");
        
        // Check routes
        $routePermissions = $this->extractPermissionsFromRoutes();
        $this->info("🛣️  Found " . count($routePermissions) . " permissions in routes");
        
        // Check sidebar
        $sidebarPermissions = $this->extractPermissionsFromSidebar();
        $this->info("📱 Found " . count($sidebarPermissions) . " permissions in sidebar");
        
        // Validate
        $allUsedPermissions = array_unique(array_merge($routePermissions, $sidebarPermissions));
        $missingPermissions = [];
        $unusedPermissions = [];
        
        foreach ($allUsedPermissions as $permission) {
            if (!in_array($permission, $jsonPermissions)) {
                $missingPermissions[] = $permission;
            }
        }
        
        foreach ($jsonPermissions as $permission) {
            if (!in_array($permission, $allUsedPermissions)) {
                $unusedPermissions[] = $permission;
            }
        }
        
        // Report results
        $this->newLine();
        
        if (empty($missingPermissions)) {
            $this->info('✅ All used permissions exist in JSON!');
        } else {
            $this->error('❌ Missing permissions in JSON:');
            foreach ($missingPermissions as $permission) {
                $this->line("  - {$permission}");
            }
        }
        
        if (!empty($unusedPermissions)) {
            $this->warn('⚠️  Unused permissions in JSON:');
            foreach ($unusedPermissions as $permission) {
                $this->line("  - {$permission}");
            }
        }
        
        $this->newLine();
        $this->info('📊 Summary:');
        $this->line("  JSON permissions: " . count($jsonPermissions));
        $this->line("  Used permissions: " . count($allUsedPermissions));
        $this->line("  Missing in JSON: " . count($missingPermissions));
        $this->line("  Unused in JSON: " . count($unusedPermissions));
        
        return empty($missingPermissions) ? 0 : 1;
    }

    private function getPermissionsFromJson()
    {
        $jsonPath = base_path('permissions_reference.json');
        
        if (!File::exists($jsonPath)) {
            return [];
        }

        $jsonContent = File::get($jsonPath);
        $data = json_decode($jsonContent, true);

        if (!isset($data['permissions'])) {
            return [];
        }

        $permissions = [];
        foreach ($data['permissions'] as $group) {
            if (isset($group['permissions'])) {
                foreach ($group['permissions'] as $permission) {
                    $permissions[] = $permission['name'];
                }
            }
        }

        return $permissions;
    }

    private function extractPermissionsFromRoutes()
    {
        $routesPath = base_path('routes/web.php');
        $content = File::get($routesPath);
        
        preg_match_all('/permission:([^\'"\]]+)/', $content, $matches);
        
        return array_unique($matches[1]);
    }

    private function extractPermissionsFromSidebar()
    {
        $sidebarPath = resource_path('views/widget/admin/sidebar.blade.php');
        $content = File::get($sidebarPath);
        
        preg_match_all('/@can\([\'"]([^\'"]+)[\'"]\)/', $content, $matches);
        
        return array_unique($matches[1]);
    }
}