<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;

class TestingNotificationController extends Controller
{
    public function index()
    {
        $page = 'Testing Notification';
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $types = ['info', 'success', 'warning', 'danger', 'primary'];

        return view('pages.admin.testing_notification.index', compact('page', 'users', 'types'));
    }

    public function send(Request $request)
    {
        $request->validate([
            'send_to'  => 'required|in:all,user',
            'user_id'  => 'required_if:send_to,user|exists:users,id',
            'type'     => 'required|in:info,success,warning,danger,primary',
            'title'    => 'required|string|max:255',
            'message'  => 'required|string',
            'redirect_url' => 'nullable|string|max:500',
        ]);

        $data = [
            'title'        => $request->title,
            'message'      => $request->message,
            'type'         => $request->type,
            'redirect_url' => $request->redirect_url,
            'from_user_id' => auth()->id(),
        ];

        if ($request->send_to === 'user') {
            $data['to_user_id'] = $request->user_id;
        }

        Notification::create($data);

        return back()->with('success', 'Notifikasi berhasil dikirim.');
    }
}
