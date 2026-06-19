<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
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

    public function notificationTest()
    {
        $user = Auth::user();
        $divisionId = $user->employee ? $user->employee->division_id : null;
        $page = 'Notification Test';
        return view('pages.admin.home.notification_test', compact('user', 'divisionId', 'page'));
    }

    public function testBroadcast(Request $request)
    {
        $user = Auth::user();

        $notification = Notification::create([
            'title'         => $request->title ?? 'Test Notifikasi',
            'message'       => $request->message ?? 'Ini adalah notifikasi uji coba real-time. Jika Anda melihat ini, Reverb berjalan dengan baik!',
            'type'          => $request->type ?? 'info',
            'redirect_url'  => $request->redirect_url ?? route('admin.dashboard'),
            'from_user_id'  => $user->id,
            'to_user_id'    => $request->to_user_id,
            'to_division_id'=> $request->to_division_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi berhasil dikirim!',
            'notification' => [
                'id'      => $notification->id,
                'title'   => $notification->title,
                'message' => $notification->message,
            ],
            'broadcast_channels' => [
                'user'     => $notification->to_user_id ? 'notification.user.' . $notification->to_user_id : null,
                'division' => $notification->to_division_id ? 'notification.division.' . $notification->to_division_id : null,
                'global'   => (!$notification->to_user_id && !$notification->to_division_id) ? 'notification.global' : null,
            ]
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
}
