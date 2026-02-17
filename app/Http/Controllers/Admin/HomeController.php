<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        $page = 'Dashboard';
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
}
