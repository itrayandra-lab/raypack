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
