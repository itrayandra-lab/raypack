<?php

namespace App\Http\Controllers;

use App\Models\PoCustomer;
use App\Models\PoCustomerItem;
use App\Models\PoSupplier;
use App\Models\PoSupplierItem;
use App\Models\Supplier;
use App\Services\DocumentNumberService;
use App\Services\PoSupplierService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PoSupplierController extends Controller
{
    public function __construct(private PoSupplierService $service) {}

    public function index(Request $request)
    {
        $pos = PoSupplier::with(['supplier', 'poCustomer'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('po_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('po-suppliers.index', compact('pos'));
    }

    // Form PO Supplier; jika dari PO Customer, item ditarik back-to-back dengan sisa qty.
    public function create(?PoCustomer $poCustomer = null)
    {
        $items = $poCustomer
            ? $poCustomer->items()->with('product')->get()->map(function (PoCustomerItem $item) {
                $item->ordered_qty = PoSupplierItem::where('po_customer_item_id', $item->id)
                    ->whereHas('poSupplier', fn ($q) => $q->where('status', '!=', 'CANCELLED'))
                    ->sum('qty');

                return $item;
            })
            : collect();

        return view('po-suppliers.form', [
            'poCustomer' => $poCustomer,
            'items' => $items,
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'po_customer_id' => 'nullable|exists:po_customers,id',
            'po_date' => 'required|date',
            'eta_date' => 'nullable|date',
            'exchange_rate' => 'required|numeric|min:0.0001',
            'freight_cost' => 'nullable|numeric|min:0',
            'import_duty' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.po_customer_item_id' => 'nullable|exists:po_customer_items,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        foreach ($data['items'] as $row) {
            if (! empty($row['po_customer_item_id'])) {
                $item = PoCustomerItem::findOrFail($row['po_customer_item_id']);
                $ordered = PoSupplierItem::where('po_customer_item_id', $item->id)
                    ->whereHas('poSupplier', fn ($q) => $q->where('status', '!=', 'CANCELLED'))
                    ->sum('qty');
                if ($row['qty'] > $item->qty - $ordered) {
                    return back()->withInput()->with('error', "Qty melebihi sisa PO Customer untuk produk ID {$item->product_id}.");
                }
            }
        }

        $po = DB::transaction(function () use ($data) {
            $po = PoSupplier::create([
                'po_supplier_number' => DocumentNumberService::next('POS', PoSupplier::class, 'po_supplier_number'),
                'po_customer_id' => $data['po_customer_id'] ?? null,
                'supplier_id' => $data['supplier_id'],
                'po_date' => $data['po_date'],
                'eta_date' => $data['eta_date'] ?? null,
                'exchange_rate' => $data['exchange_rate'],
                'freight_cost' => $data['freight_cost'] ?? 0,
                'import_duty' => $data['import_duty'] ?? 0,
                'status' => 'DRAFT',
            ]);
            foreach ($data['items'] as $row) {
                $po->items()->create([
                    'po_customer_item_id' => $row['po_customer_item_id'] ?? null,
                    'product_id' => $row['product_id'],
                    'qty' => $row['qty'],
                    'unit_cost' => $row['unit_cost'],
                    'subtotal' => $row['qty'] * $row['unit_cost'],
                ]);
            }
            $this->service->recalculateTotal($po);

            return $po;
        });

        return redirect()->route('po-suppliers.show', $po)->with('ok', 'PO Supplier dibuat.');
    }

    public function show(PoSupplier $poSupplier)
    {
        $poSupplier->load(['supplier', 'poCustomer', 'items.product']);
        $landed = $poSupplier->items->mapWithKeys(fn ($i) => [$i->id => $this->service->landedUnitCost($poSupplier, $i)]);

        return view('po-suppliers.show', compact('poSupplier', 'landed'));
    }

    // DRAFT -> ORDERED: sudah dikirim ke supplier.
    public function order(PoSupplier $poSupplier)
    {
        if ($poSupplier->status !== 'DRAFT') {
            return back()->with('error', 'Hanya PO DRAFT yang bisa dipesan.');
        }
        $poSupplier->update(['status' => 'ORDERED']);

        return back()->with('ok', 'PO Supplier ditandai ORDERED.');
    }

    // ORDERED -> RECEIVED: barang datang, HPP aktual dicatat.
    public function receive(PoSupplier $poSupplier)
    {
        if ($poSupplier->status !== 'ORDERED') {
            return back()->with('error', 'Hanya PO ORDERED yang bisa ditandai diterima.');
        }
        $this->service->markReceived($poSupplier);

        return back()->with('ok', 'Barang diterima, HPP aktual diperbarui.');
    }

    public function pdf(PoSupplier $poSupplier)
    {
        $poSupplier->load(['supplier', 'items.product']);

        return Pdf::loadView('po-suppliers.pdf', compact('poSupplier'))
            ->setPaper('a4')->stream(str_replace('/', '-', $poSupplier->po_supplier_number).'.pdf');
    }
}
