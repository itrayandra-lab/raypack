<?php

namespace App\Http\Controllers;

use App\Models\PoCustomer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PoCustomerController extends Controller
{
    public function index(Request $request)
    {
        $pos = PoCustomer::with('customer')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('po_number', 'like', "%$s%")
                ->orWhere('customer_po_ref', 'like', "%$s%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$s%"))))
            ->orderByDesc('po_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('po-customers.index', compact('pos'));
    }

    public function show(PoCustomer $poCustomer)
    {
        $poCustomer->load(['customer', 'quotation', 'items.product', 'poSuppliers.supplier', 'deliveryOrders', 'invoices']);
        $showHpp = auth()->user()->can('cost.view');

        return view('po-customers.show', compact('poCustomer', 'showHpp'));
    }

    // PO hanya bisa dibatalkan selama belum ada Surat Jalan, invoice, atau pembelian yang berjalan.
    public function cancel(PoCustomer $poCustomer)
    {
        $done = DB::transaction(function () use ($poCustomer) {
            // Dikunci: Surat Jalan dan invoice mengunci PO yang sama sebelum dibuat.
            $po = PoCustomer::whereKey($poCustomer->id)->lockForUpdate()->firstOrFail();
            if ($po->status !== 'OPEN'
                || $po->deliveryOrders()->exists()
                || $po->invoices()->exists()
                || $po->poSuppliers()->where('status', '!=', 'CANCELLED')->exists()) {
                return false;
            }
            $po->update(['status' => 'CANCELLED']);

            return true;
        });

        return $done
            ? back()->with('ok', 'PO Customer dibatalkan.')
            : back()->with('error', 'PO tidak bisa dibatalkan: sudah ada Surat Jalan, invoice, atau PO Supplier aktif.');
    }

    // File PO asli disimpan privat; hanya bisa dibuka setelah login.
    public function attachment(PoCustomer $poCustomer)
    {
        abort_unless($poCustomer->attachment_path && Storage::disk('local')->exists($poCustomer->attachment_path), 404);

        return Storage::disk('local')->response($poCustomer->attachment_path);
    }
}
