<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class NotificationSeeder extends Seeder
{
    public function run()
    {
        $firstUserId = DB::table('users')->first()->id ?? null;
        $firstDivisionId = DB::table('m_division')->first()->id ?? null;

        $notifications = [
            [
                'title' => 'Request Edit Purchase Order',
                'message' => 'Mengajukan permintaan edit untuk Purchase Order #003/PO-FG/LCA-AFIF/II/2026',
                'type' => 'warning',
                'redirect_url' => '/portal/purchase-orders/internal/3',
                'from_user_id' => $firstUserId,
                'to_user_id' => null,
                'to_division_id' => null,
                'created_at' => Carbon::now()->subMinutes(2),
                'updated_at' => Carbon::now()->subMinutes(2),
            ],
            [
                'title' => 'Purchase Order Approved',
                'message' => 'Purchase Order #002/PO-FG/LCA-AFIF/II/2026 telah disetujui',
                'type' => 'success',
                'redirect_url' => '/portal/purchase-orders/internal/2',
                'from_user_id' => null,
                'to_user_id' => null,
                'to_division_id' => null,
                'created_at' => Carbon::now()->subMinutes(15),
                'updated_at' => Carbon::now()->subMinutes(15),
            ],
            [
                'title' => 'New Sample Request',
                'message' => 'Sample request baru untuk produk AFIF Suscream With Nicinamide Spf 25++',
                'type' => 'info',
                'redirect_url' => '/portal/marketing/sample-requests',
                'from_user_id' => $firstUserId,
                'to_user_id' => null,
                'to_division_id' => $firstDivisionId,
                'created_at' => Carbon::now()->subHour(1),
                'updated_at' => Carbon::now()->subHour(1),
            ],
            [
                'title' => 'Urgent: Low Stock Alert',
                'message' => 'Stok bahan baku Niacinamide hampir habis, segera lakukan pemesanan',
                'type' => 'danger',
                'redirect_url' => '/portal/ingredients-technical',
                'from_user_id' => null,
                'to_user_id' => null,
                'to_division_id' => null,
                'created_at' => Carbon::now()->subHours(2),
                'updated_at' => Carbon::now()->subHours(2),
            ],
            [
                'title' => 'Delivery Note Sent',
                'message' => 'Delivery Note #DN-2026-001 telah dikirim ke customer',
                'type' => 'primary',
                'redirect_url' => '/portal/delivery-note',
                'from_user_id' => $firstUserId,
                'to_user_id' => null,
                'to_division_id' => null,
                'created_at' => Carbon::now()->subHours(3),
                'updated_at' => Carbon::now()->subHours(3),
            ],
            [
                'title' => 'Formula Completed',
                'message' => 'Formula baru untuk produk Face Serum telah selesai dan siap untuk trial',
                'type' => 'success',
                'redirect_url' => '/portal/formulas',
                'from_user_id' => $firstUserId,
                'to_user_id' => null,
                'to_division_id' => null,
                'created_at' => Carbon::now()->subHours(5),
                'updated_at' => Carbon::now()->subHours(5),
            ],
            [
                'title' => 'Invoice Pending Approval',
                'message' => 'Invoice #INV-2026-045 menunggu approval dari manager',
                'type' => 'warning',
                'redirect_url' => '/portal/purchase-orders/internal',
                'from_user_id' => $firstUserId,
                'to_user_id' => null,
                'to_division_id' => null,
                'created_at' => Carbon::now()->subDay(1),
                'updated_at' => Carbon::now()->subDay(1),
            ],
            [
                'title' => 'Production Started',
                'message' => 'Produksi batch #BATCH-2026-012 telah dimulai',
                'type' => 'info',
                'redirect_url' => '/portal/home',
                'from_user_id' => null,
                'to_user_id' => null,
                'to_division_id' => null,
                'created_at' => Carbon::now()->subDay(1)->subHours(3),
                'updated_at' => Carbon::now()->subDay(1)->subHours(3),
            ],
            [
                'title' => 'Sample Feedback Received',
                'message' => 'Customer memberikan feedback positif untuk sample produk Sunscreen SPF 50',
                'type' => 'success',
                'redirect_url' => '/portal/delivery-note/feedback/list',
                'from_user_id' => $firstUserId,
                'to_user_id' => null,
                'to_division_id' => null,
                'created_at' => Carbon::now()->subDays(2),
                'updated_at' => Carbon::now()->subDays(2),
            ],
            [
                'title' => 'New Employee Added',
                'message' => 'Karyawan baru telah ditambahkan ke sistem: John Doe - Marketing Division',
                'type' => 'primary',
                'redirect_url' => '/portal/employees',
                'from_user_id' => null,
                'to_user_id' => null,
                'to_division_id' => null,
                'created_at' => Carbon::now()->subDays(3),
                'updated_at' => Carbon::now()->subDays(3),
            ],
            [
                'title' => 'System Maintenance',
                'message' => 'Sistem akan menjalani maintenance pada tanggal 20 Februari 2026 pukul 22:00 WIB',
                'type' => 'warning',
                'redirect_url' => null,
                'from_user_id' => null,
                'to_user_id' => null,
                'to_division_id' => null,
                'created_at' => Carbon::now()->subDays(4),
                'updated_at' => Carbon::now()->subDays(4),
            ],
            [
                'title' => 'BPOM Submission',
                'message' => 'Dokumen BPOM untuk produk baru telah disubmit dan menunggu approval',
                'type' => 'info',
                'redirect_url' => '/portal/marketing/bpom',
                'from_user_id' => $firstUserId,
                'to_user_id' => null,
                'to_division_id' => null,
                'created_at' => Carbon::now()->subDays(5),
                'updated_at' => Carbon::now()->subDays(5),
            ],
        ];

        DB::table('notifications')->insert($notifications);

        $this->command->info('Notification seeder completed successfully!');
        $this->command->info('Total notifications created: ' . count($notifications));
    }
}
