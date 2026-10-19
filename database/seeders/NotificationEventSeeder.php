<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\NotificationEvent;
use Illuminate\Database\Seeder;

class NotificationEventSeeder extends Seeder
{
    public function run(): void
    {
        $events = [
            [
                'event_key' => 'po.created',
                'event_name' => 'PO Baru Dibuat',
                'module' => 'Purchase Order',
                'description' => 'Notifikasi saat Purchase Order baru dibuat dan menunggu konfirmasi Finance.',
                'source_division_id' => $this->divisionId('FIN'),
                'targets' => ['FIN'],
            ],
            [
                'event_key' => 'po.change_requested',
                'event_name' => 'Pengajuan Perubahan PO',
                'module' => 'Purchase Order',
                'description' => 'Notifikasi saat pengajuan perubahan Purchase Order diajukan.',
                'source_division_id' => $this->divisionId('FIN'),
                'targets' => ['FIN'],
            ],
            [
                'event_key' => 'po.confirmed.fg.production',
                'event_name' => 'PO Dikonfirmasi - Produksi',
                'module' => 'Purchase Order',
                'description' => 'Notifikasi PO kategori FG yang dikonfirmasi untuk divisi produksi.',
                'source_division_id' => $this->divisionId('FIN'),
                'targets' => ['PRD'],
            ],
            [
                'event_key' => 'po.confirmed.fg.admin',
                'event_name' => 'PO Dikonfirmasi - Administrasi',
                'module' => 'Purchase Order',
                'description' => 'Notifikasi PO kategori FG yang dikonfirmasi untuk divisi administrasi.',
                'source_division_id' => $this->divisionId('FIN'),
                'targets' => ['ADM'],
            ],
            [
                'event_key' => 'po.confirmed.registration',
                'event_name' => 'PO Dikonfirmasi - Registrasi',
                'module' => 'Purchase Order',
                'description' => 'Notifikasi PO kategori registrasi yang dikonfirmasi.',
                'source_division_id' => $this->divisionId('FIN'),
                'targets' => ['REG'],
            ],
            [
                'event_key' => 'po.formula_auto_verified',
                'event_name' => 'Verifikasi Formulasi Otomatis',
                'module' => 'Purchase Order',
                'description' => 'Notifikasi saat formulasi terverifikasi otomatis oleh sistem.',
                'source_division_id' => $this->divisionId('FIN'),
                'targets' => ['RND'],
            ],
            [
                'event_key' => 'po.processed.formula_verification',
                'event_name' => 'PO Diproses - Verifikasi Formulasi',
                'module' => 'Purchase Order',
                'description' => 'Notifikasi PO yang sedang diproses dan memerlukan verifikasi formulasi.',
                'source_division_id' => $this->divisionId('FIN'),
                'targets' => ['RND'],
            ],
            [
                'event_key' => 'po.cancelled.fg.production',
                'event_name' => 'PO Ditolak - Produksi',
                'module' => 'Purchase Order',
                'description' => 'Notifikasi PO kategori FG yang ditolak untuk divisi produksi.',
                'source_division_id' => $this->divisionId('FIN'),
                'targets' => ['PRD'],
            ],
            [
                'event_key' => 'po.cancelled.fg.admin',
                'event_name' => 'PO Ditolak - Administrasi',
                'module' => 'Purchase Order',
                'description' => 'Notifikasi PO kategori FG yang ditolak untuk divisi administrasi.',
                'source_division_id' => $this->divisionId('FIN'),
                'targets' => ['ADM'],
            ],
            [
                'event_key' => 'po.cancelled.registration',
                'event_name' => 'PO Ditolak - Registrasi',
                'module' => 'Purchase Order',
                'description' => 'Notifikasi PO kategori registrasi yang ditolak.',
                'source_division_id' => $this->divisionId('FIN'),
                'targets' => ['REG'],
            ],
            [
                'event_key' => 'pr.created.warehouse_check',
                'event_name' => 'Purchase Request Baru - Cek Gudang',
                'module' => 'Purchasing',
                'description' => 'Notifikasi Purchase Request baru yang perlu dicek gudang.',
                'source_division_id' => $this->divisionId('PUR'),
                'targets' => ['WHS'],
            ],
            [
                'event_key' => 'pr.created.purchasing_review',
                'event_name' => 'Purchase Request Baru - Review Purchasing',
                'module' => 'Purchasing',
                'description' => 'Notifikasi Purchase Request baru yang perlu direview purchasing.',
                'source_division_id' => $this->divisionId('PUR'),
                'targets' => ['PUR'],
            ],
            [
                'event_key' => 'ppic.material_check.booking',
                'event_name' => 'Booking Bahan Baku oleh PPIC',
                'module' => 'PPIC',
                'description' => 'Notifikasi booking bahan baku oleh PPIC.',
                'source_division_id' => $this->divisionId('PUR'),
                'targets' => ['PUR', 'BLS'],
            ],
            [
                'event_key' => 'ppic.material_check.booking_cancelled',
                'event_name' => 'Pembatalan Booking Bahan Baku',
                'module' => 'PPIC',
                'description' => 'Notifikasi pembatalan booking bahan baku oleh PPIC.',
                'source_division_id' => $this->divisionId('PUR'),
                'targets' => ['WHS'],
            ],
            [
                'event_key' => 'ppic.packaging_check.booking',
                'event_name' => 'Booking Bahan Pengemas oleh PPIC',
                'module' => 'PPIC',
                'description' => 'Notifikasi booking bahan pengemas oleh PPIC.',
                'source_division_id' => $this->divisionId('PUR'),
                'targets' => ['PUR', 'BLS'],
            ],
            [
                'event_key' => 'ppic.formula_revision.submitted',
                'event_name' => 'Pengajuan Revisi Formulasi dari PPIC',
                'module' => 'PPIC',
                'description' => 'Notifikasi pengajuan revisi formulasi dari PPIC.',
                'source_division_id' => $this->divisionId('RND'),
                'targets' => ['RND', 'PUR', 'PRD'],
            ],
            [
                'event_key' => 'ppic.formula_revision.completed',
                'event_name' => 'Revisi Formulasi Selesai',
                'module' => 'PPIC',
                'description' => 'Notifikasi revisi formulasi telah selesai.',
                'source_division_id' => $this->divisionId('RND'),
                'targets' => ['RND', 'PUR', 'PRD'],
            ],
            [
                'event_key' => 'warehouse.raw_material.stock_decrease',
                'event_name' => 'Penurunan Stok Bahan Baku',
                'module' => 'Warehouse',
                'description' => 'Notifikasi penurunan stok bahan baku oleh gudang.',
                'source_division_id' => $this->divisionId('WHS'),
                'targets' => ['PRD'],
            ],
            [
                'event_key' => 'warehouse.packaging.stock_decrease',
                'event_name' => 'Penurunan Stok Bahan Pengemas',
                'module' => 'Warehouse',
                'description' => 'Notifikasi penurunan stok bahan pengemas oleh gudang.',
                'source_division_id' => $this->divisionId('WHS'),
                'targets' => ['PRD'],
            ],
            [
                'event_key' => 'warehouse.receipt.qc',
                'event_name' => 'Stok Baru - Perlu QC',
                'module' => 'Warehouse',
                'description' => 'Notifikasi stok baru yang perlu dilakukan QC.',
                'source_division_id' => $this->divisionId('WHS'),
                'targets' => ['QC'],
            ],
            [
                'event_key' => 'warehouse.qc.result',
                'event_name' => 'Hasil QC',
                'module' => 'Warehouse',
                'description' => 'Notifikasi hasil QC untuk divisi produksi.',
                'source_division_id' => $this->divisionId('QC'),
                'targets' => ['PRD'],
            ],
            [
                'event_key' => 'rnd.formula.stock_reserve_adjusted.warehouse',
                'event_name' => 'Adjust Stock Reserve oleh RnD - Gudang',
                'module' => 'RnD',
                'description' => 'Notifikasi penyesuaian stock reserve oleh RnD untuk gudang.',
                'source_division_id' => $this->divisionId('RND'),
                'targets' => ['WHS'],
            ],
            [
                'event_key' => 'rnd.formula.stock_reserve_adjusted.production',
                'event_name' => 'Adjust Stock Reserve oleh RnD - Produksi',
                'module' => 'RnD',
                'description' => 'Notifikasi penyesuaian stock reserve oleh RnD untuk produksi.',
                'source_division_id' => $this->divisionId('RND'),
                'targets' => ['PRD'],
            ],
            [
                'event_key' => 'marketing.sample_request.new_rnd',
                'event_name' => 'Sample Request Baru untuk Review',
                'module' => 'Marketing',
                'description' => 'Notifikasi sample request baru untuk direview RnD.',
                'source_division_id' => $this->divisionId('MKT'),
                'targets' => ['RND'],
            ],
            [
                'event_key' => 'delivery_note.created.marketing',
                'event_name' => 'Surat Jalan Baru Terkirim',
                'module' => 'Delivery Note',
                'description' => 'Notifikasi surat jalan baru yang dikirim ke marketing.',
                'source_division_id' => $this->divisionId('MKT'),
                'targets' => ['MKT'],
            ],
        ];

        foreach ($events as $event) {
            $targets = $event['targets'];
            unset($event['targets']);

            $notificationEvent = NotificationEvent::firstOrCreate(
                ['event_key' => $event['event_key']],
                $event
            );

            if ($notificationEvent->wasRecentlyCreated) {
                $notificationEvent->divisions()->sync($this->divisionIds($targets));
            }
        }

        if ($this->command) {
            $this->command->info('Notification events seeded.');
        }
    }

    private function divisionId(string $code): ?int
    {
        return Division::where('code_div', $code)->value('id');
    }

    private function divisionIds(array $codes): array
    {
        return Division::whereIn('code_div', $codes)->pluck('id')->all();
    }
}
