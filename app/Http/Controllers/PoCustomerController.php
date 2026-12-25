<?php

namespace App\Http\Controllers;

use App\Models\PoCustomer;
use Illuminate\Http\Request;

class PoCustomerController extends Controller
{
    public function index(Request $request)
    {
        $pos = PoCustomer::with('customer')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('po_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('po-customers.index', compact('pos'));
    }

    public function show(PoCustomer $poCustomer)
    {
        $poCustomer->load(['customer', 'quotation', 'items.product', 'poSuppliers.supplier', 'deliveryOrders', 'invoices']);
        $showHpp = auth()->user()->hasAnyRole(['owner', 'purchasing', 'finance']);

        return view('po-customers.show', compact('poCustomer', 'showHpp'));
    }
}
