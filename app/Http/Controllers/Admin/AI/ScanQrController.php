<?php

namespace App\Http\Controllers\Admin\AI;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ScanQrController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('manage ai prompts'), 403);

        $page = 'AI ERP - Scan QR';
        return view('pages.admin.ai.scan_qr.index', compact('page'));
    }
}