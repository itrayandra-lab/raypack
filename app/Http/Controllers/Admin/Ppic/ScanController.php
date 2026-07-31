<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\SekunderBox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ScanController extends Controller
{
    public function scanPage()
    {
        abort_unless(auth()->user()?->can('ppic.produksi.view') || auth()->user()?->can('qc.view') || auth()->user()?->can('gudang-pj.view'), 403);

        $pageTitle = 'Scan QR Label Dus';
        $page = 'PPIC - Scan QR';

        return view('pages.admin.ppic.scan.index', compact('pageTitle', 'page'));
    }

    public function showByUuid($uuid)
    {
        $box = SekunderBox::with([
            'productionItem.production.product.brand',
            'productionItem.production.uom',
            'sekunderJob',
            'creator',
        ])->where('uuid', $uuid)->firstOrFail();

        $user = auth()->user();

        $canQc = $user && ($user->can('qc.process') || $user->can('ppic.produksi.update'));
        $canGudang = $user && $user->can('gudang-pj.view');

        if ($user) {
            return view('pages.admin.ppic.scan.detail', compact('box', 'canQc', 'canGudang'));
        }

        return view('pages.admin.ppic.scan.public', compact('box'));
    }

    public function qcAction(Request $request, $uuid)
    {
        abort_unless(auth()->user()->can('qc.process') || auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'status_qc' => 'required|in:qc_pass,qc_fail,karantina',
            'note' => 'nullable|string|max:500',
        ]);

        $box = SekunderBox::where('uuid', $uuid)->firstOrFail();
        $box->update([
            'status_qc' => $request->status_qc,
            'keterangan' => $request->note ? ($box->keterangan ? $box->keterangan . "\n[QC] " . $request->note : '[QC] ' . $request->note) : $box->keterangan,
            'updated_by' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => 'Status QC berhasil diperbarui.']);
    }

    public function gudangTerima($uuid)
    {
        abort_unless(auth()->user()->can('gudang-pj.view'), 403);

        $box = SekunderBox::where('uuid', $uuid)->where('status_gudang', 'dikirim')->firstOrFail();
        $box->update([
            'status_gudang' => 'diterima',
            'updated_by' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => 'Barang berhasil diterima di gudang.']);
    }

    public function gudangKeluarkan(Request $request, $uuid)
    {
        abort_unless(auth()->user()->can('gudang-pj.view'), 403);

        $request->validate([
            'note' => 'nullable|string|max:500',
        ]);

        $box = SekunderBox::where('uuid', $uuid)->where('status_gudang', 'diterima')->firstOrFail();
        $box->update([
            'status_gudang' => 'dikeluarkan',
            'keterangan' => $request->note ? ($box->keterangan ? $box->keterangan . "\n[Keluar] " . $request->note : '[Keluar] ' . $request->note) : $box->keterangan,
            'updated_by' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => 'Barang berhasil dikeluarkan.']);
    }
}