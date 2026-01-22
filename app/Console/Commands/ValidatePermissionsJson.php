<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ValidatePermissionsJson extends Command
{
    protected $signature = 'permission:validate-json';
    protected $description = 'Validate permissions_reference.json for duplicates and consistency';

    public function handle()
    {
        $this->info('🔍 Validating permissions_reference.json...');
        
        $jsonPath = base_path('permissions_reference.json');
        
        if (!File::exists($jsonPath)) {
            $this->error('❌ permissions_reference.json not found!');
            return 1;
        }

        try {
            $jsonContent = File::get($jsonPath);
            $data = json_decode($jsonContent, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error('❌ Invalid JSON format: ' . json_last_error_msg());
                return 1;
            }

            $allPermissions = [];
            $duplicates = [];
            $totalPermissions = 0;

            foreach ($data['permissions'] as $group) {
                foreach ($group['permissions'] as $permission) {
                    $totalPermissions++;
                    $permName = $permission['name'];
                    
                    if (isset($allPermissions[$permName])) {
                        if (!isset($duplicates[$permName])) {
                            $duplicates[$permName] = [
                                'first_occurrence' => $allPermissions[$permName],
                                'duplicates' => []
                            ];
                        }
                        $duplicates[$permName]['duplicates'][] = [
                            'group' => $group['group'],
                            'tabel' => $group['tabel']
                        ];
                    } else {
                        $allPermissions[$permName] = [
                            'group' => $group['group'],
                            'tabel' => $group['tabel']
                        ];
                    }
                }
            }

            if (empty($duplicates)) {
                $this->info('✅ No duplicates found!');
            } else {
                $this->error('❌ Duplicates found:');
                
                foreach ($duplicates as $permName => $info) {
                    $this->line("  Permission: '{$permName}'");
                    $this->line("    First: {$info['first_occurrence']['group']} ({$info['first_occurrence']['tabel']})");
                    foreach ($info['duplicates'] as $dup) {
                        $this->line("    Duplicate: {$dup['group']} ({$dup['tabel']})");
                    }
                }
            }

            $this->newLine();
            $this->info('📊 Summary:');
            $this->line("  Total permissions: {$totalPermissions}");
            $this->line("  Duplicate permissions: " . count($duplicates));
            $this->line("  Unique permissions: " . count($allPermissions));
            
            if (empty($duplicates)) {
                $this->info('✅ JSON validation passed!');
                return 0;
            } else {
                $this->error('❌ JSON validation failed due to duplicates!');
                return 1;
            }

        } catch (\Exception $e) {
            $this->error('❌ Error validating JSON: ' . $e->getMessage());
            return 1;
        }
    }
}