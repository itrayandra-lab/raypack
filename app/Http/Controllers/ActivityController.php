<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::query()
            ->when($request->type, fn ($q, $t) => $q->where('subject_type', $t))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('label', 'like', "%$s%")->orWhere('user_name', 'like', "%$s%")))
            ->orderByDesc('id')->paginate(30)->withQueryString();

        return view('activity.index', compact('logs'));
    }
}
