<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PurchasingPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // ── Purchase Request permissions ──────────────────────────────────
        $prPermissions = [
            // Akses halaman — PPIC hanya lihat milik sendiri
            ['name' => 'view purchase requests',     'tabel' => 't_purchase_request'],
            // Lihat SEMUA data dari semua user — khusus Purchasing
            ['name' => 'view all purchase requests', 'tabel' => 't_purchase_request'],
            ['name' => 'create purchase requests',   'tabel' => 't_purchase_request'],
            ['name' => 'edit purchase requests',     'tabel' => 't_purchase_request'],
            ['name' => 'delete purchase requests',   'tabel' => 't_purchase_request'],
            // Review/ubah status item (Approved, Partial, Rejected, Hold, Pending)
            ['name' => 'approve purchase requests',  'tabel' => 't_purchase_request'],
        ];

        // ── Procurement Order permissions ─────────────────────────────────
        $poPermissions = [
            ['name' => 'view procurement orders',   'tabel' => 't_procurement_order'],
            ['name' => 'create procurement orders', 'tabel' => 't_procurement_order'],
            ['name' => 'edit procurement orders',   'tabel' => 't_procurement_order'],
            ['name' => 'delete procurement orders', 'tabel' => 't_procurement_order'],
        ];

        $all = array_merge($prPermissions, $poPermissions);

        foreach ($all as $p) {
            Permission::firstOrCreate(['name' => $p['name'], 'guard_name' => 'web'], ['tabel' => $p['tabel']]);
            $this->command->info("Permission: {$p['name']}");
        }

        // ── Role: PPIC ────────────────────────────────────────────────────
        // Buat PR sendiri, lihat hanya milik sendiri
        $ppic = Role::firstOrCreate(['name' => 'ppic', 'guard_name' => 'web']);
        $ppic->givePermissionTo([
            'view purchase requests',
            'create purchase requests',
            'edit purchase requests',
            'delete purchase requests',
        ]);
        $this->command->info('Role ppic: permissions assigned.');

        // ── Role: Purchasing ──────────────────────────────────────────────
        // Lihat semua PR, review/ubah status, kelola procurement order
        $purchasing = Role::firstOrCreate(['name' => 'purchasing', 'guard_name' => 'web']);
        $purchasing->givePermissionTo([
            'view purchase requests',
            'view all purchase requests',
            'approve purchase requests',
            'view procurement orders',
            'create procurement orders',
            'edit procurement orders',
            'delete procurement orders',
        ]);
        $this->command->info('Role purchasing: permissions assigned.');

        $this->command->info('PurchasingPermissionSeeder selesai.');
    }
}
