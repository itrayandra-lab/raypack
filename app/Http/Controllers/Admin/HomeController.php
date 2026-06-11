<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Events\NotificationBroadcast;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        $page = __('dashboard.title');
        $user = Auth::user();
        
        $divisionId = $user->employee ? $user->employee->division_id : null;
        
        $notifications = Notification::with(['fromUser', 'toUser', 'toDivision'])
            ->forUser($user->id, $divisionId)
            ->recent()
            ->limit(20)
            ->get();
        
        $unreadCount = $notifications->count();
        
        return view('pages.admin.home.index', compact('page', 'notifications', 'unreadCount'));
    }

    public function clearAllNotifications()
    {
        $userId = Auth::id();
        $count = Notification::markAllAsReadForUser($userId);
        
        return response()->json([
            'success' => true,
            'message' => "{$count} notifikasi telah ditandai sebagai sudah dibaca",
            'count' => $count
        ]);
    }

    public function deleteAllNotifications()
    {
        $user = Auth::user();
        $divisionId = $user->employee ? $user->employee->division_id : null;
        
        $count = Notification::forUser($user->id, $divisionId)->delete();
        
        return response()->json([
            'success' => true,
            'message' => "{$count} notifikasi telah dihapus secara permanen",
            'count' => $count
        ]);
    }

    public function loadMoreNotifications()
    {
        $user = Auth::user();
        $divisionId = $user->employee ? $user->employee->division_id : null;
        
        $offset = request('offset', 0);
        $limit = 10;
        
        $notifications = Notification::with(['fromUser', 'toUser', 'toDivision'])
            ->forUser($user->id, $divisionId)
            ->recent()
            ->skip($offset)
            ->take($limit)
            ->get();
        
        $totalCount = Notification::forUser($user->id, $divisionId)->count();
        $hasMore = ($offset + $limit) < $totalCount;
        
        $html = '';
        foreach ($notifications as $notification) {
            $html .= view('pages.admin.home.partials.notification-item', compact('notification'))->render();
        }
        
        return response()->json([
            'success' => true,
            'html' => $html,
            'hasMore' => $hasMore,
            'nextOffset' => $offset + $limit
        ]);
    }

    public function testBroadcast()
    {
        $user = Auth::user();

        $types = ['info', 'success', 'warning', 'danger', 'primary'];
        $randomType = $types[array_rand($types)];

        $titles = [
            'Pengecekan Bahan Baku',
            'Pengecekan Kemasan',
            'Produksi Selesai',
            'Update Jadwal Produksi',
            'Revisi Formula',
            'Persetujuan Prototipe',
            'Pengajuan Regulasi',
            'PO Baru Masuk',
            'Permintaan Revisi',
            'Notifikasi Sistem',
        ];

        $messages = [
            'Pengecekan bahan baku untuk PO PO-24001 sudah selesai, semua bahan tersedia.',
            'Pengecekan kemasan untuk PO PO-24005 membutuhkan revisi pada 3 item.',
            'Batch produksi B-001 berhasil diselesaikan dengan hasil 100% OK.',
            'Batch produksi B-002 gagal QC, diperlukan tindakan perbaikan segera.',
            'Jadwal produksi untuk PO PO-24002 telah diperbarui, silakan cek jadwal terbaru.',
            'Terdapat revisi formula untuk produk LCP, mohon segera dicek.',
            'Prototipe produk baru telah diajukan, menunggu persetujuan Anda.',
            'Pengajuan perizinan BPOM untuk produk baru sudah masuk.',
            'Purchase order PO-24010 baru saja masuk dan menunggu proses pengecekan.',
            'Stok bahan baku A-001 hampir habis, hanya tersisa 5% dari minimum stok.',
            'Permintaan revisi pada formula F-003 telah disetujui.',
            '3 notifikasi belum terbaca, silakan cek halaman notifikasi.',
            'Pengecekan akhir untuk PO PO-24003 sudah selesai dan siap produksi.',
            'Dokumen regulasi produk X-001 sudah diupload oleh tim R&D.',
            'Seluruh bahan untuk PO PO-24004 sudah lengkap, produksi dapat dimulai.',
        ];

        $title   = $titles[array_rand($titles)];
        $message = $messages[array_rand($messages)];

        $notification = Notification::create([
            'title'          => $title,
            'message'        => $message,
            'type'           => $randomType,
            'redirect_url'   => route('admin.dashboard'),
            'from_user_id'   => $user->id,
            'to_user_id'     => null,
            'to_division_id' => null,
        ]);

        broadcast(new NotificationBroadcast($notification));

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi realtime terkirim ke semua user!',
        ]);
    }
}
