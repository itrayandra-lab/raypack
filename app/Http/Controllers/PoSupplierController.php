<?php

namespace App\Http\Controllers;

use App\Models\PoCustomer;
use App\Models\PoCustomerItem;
use App\Models\PoSupplier;
use App\Models\PoSupplierItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierPayment;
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
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('po_supplier_number', 'like', "%$s%")
                ->orWhereHas('supplier', fn ($c) => $c->where('name', 'like', "%$s%"))))
            ->orderByDesc('po_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('po-suppliers.index', compact('pos'));
    }

    // Form PO Supplier; jika dari PO Customer, item ditarik back-to-back dengan sisa qty.
    public function create(?PoCustomer $poCustomer = null)
    {
        abort_if($poCustomer?->status === 'CANCELLED', 403, 'PO Customer ini sudah dibatalkan.');

        $items = collect();
        if ($poCustomer) {
            $ordered = $this->orderedQty($poCustomer->items()->pluck('id')->all());
            // Item yang sudah dipesan penuh tidak ikut dimuat.
            $items = $poCustomer->items()->with('product')->get()
                ->each(fn (PoCustomerItem $i) => $i->remaining_to_order = $i->qty - ($ordered[$i->id] ?? 0))
                ->where('remaining_to_order', '>', 0)->values();
        }

        return view('po-suppliers.form', [
            'poCustomer' => $poCustomer,
            'items' => $items,
            'suppliers' => Supplier::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'po_customer_id' => 'nullable|exists:po_customers,id',
            'po_date' => 'required|date',
            'eta_date' => 'nullable|date|after_or_equal:po_date',
            'exchange_rate' => 'required|numeric|min:0.0001',
            'freight_cost' => 'nullable|numeric|min:0',
            'import_duty' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.po_customer_item_id' => 'nullable|integer',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        $poCustomerId = $data['po_customer_id'] ?? null;
        if ($poCustomerId && PoCustomer::whereKey($poCustomerId)->where('status', 'CANCELLED')->exists()) {
            return back()->withInput()->with('error', 'PO Customer sudah dibatalkan.');
        }

        $po = DB::transaction(function () use ($data, $poCustomerId) {
            // Baris yang menunjuk item PO Customer yang sama dijumlahkan sebelum dicek.
            $requested = collect($data['items'])->filter(fn ($r) => ! empty($r['po_customer_item_id']))->groupBy('po_customer_item_id');
            $sources = PoCustomerItem::with('product')->whereIn('id', $requested->keys())->lockForUpdate()->get()->keyBy('id');
            $ordered = $this->orderedQty($requested->keys()->all());

            foreach ($requested as $itemId => $rows) {
                $item = $sources->get($itemId);
                if (! $item || (int) $item->po_customer_id !== (int) $poCustomerId
                    || $rows->contains(fn ($r) => (int) $r['product_id'] !== (int) $item->product_id)) {
                    return 'Item tidak cocok dengan PO Customer yang dipilih.';
                }
                if ($rows->sum('qty') > $item->qty - ($ordered[$itemId] ?? 0)) {
                    return "Qty melebihi sisa PO Customer untuk produk {$item->product->name}.";
                }
            }

            $po = PoSupplier::create([
                'po_supplier_number' => DocumentNumberService::next('POS', PoSupplier::class, 'po_supplier_number'),
                'po_customer_id' => $poCustomerId,
                'supplier_id' => $data['supplier_id'],
                'currency' => Supplier::findOrFail($data['supplier_id'])->currency,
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
                    'subtotal' => round($row['qty'] * $row['unit_cost'], 2),
                ]);
            }
            $this->service->recalculateTotal($po);

            return $po;
        }, 3);

        if (is_string($po)) {
            return back()->withInput()->with('error', $po);
        }

        return redirect()->route('po-suppliers.show', $po)->with('ok', 'PO Supplier dibuat.');
    }

    // Qty yang sudah dipesan ke supplier per item PO Customer (PO batal tidak dihitung).
    private function orderedQty(array $poCustomerItemIds): array
    {
        return PoSupplierItem::whereIn('po_customer_item_id', $poCustomerItemIds)
            ->whereHas('poSupplier', fn ($q) => $q->where('status', '!=', 'CANCELLED'))
            ->groupBy('po_customer_item_id')
            ->selectRaw('po_customer_item_id, SUM(qty) as total')
            ->pluck('total', 'po_customer_item_id')
            ->map(fn ($v) => (int) $v)->all();
    }

    public function show(PoSupplier $poSupplier)
    {
        $poSupplier->load(['supplier', 'poCustomer', 'items.product', 'payments']);
        $landed = $poSupplier->items->mapWithKeys(fn ($i) => [$i->id => $this->service->landedUnitCost($poSupplier, $i)]);

        return view('po-suppliers.show', compact('poSupplier', 'landed'));
    }

    // DRAFT -> ORDERED: sudah dikirim ke supplier.
    public function order(PoSupplier $poSupplier)
    {
        $done = $this->locked($poSupplier, function (PoSupplier $po) {
            if ($po->status !== 'DRAFT') {
                return false;
            }
            $po->update(['status' => 'ORDERED']);

            return true;
        });

        return $done ? back()->with('ok', 'PO Supplier ditandai Dipesan.') : back()->with('error', 'Hanya PO Draft yang bisa dipesan.');
    }

    // Barang yang sudah diterima tidak bisa dibatalkan karena HPP sudah tercatat.
    public function cancel(PoSupplier $poSupplier)
    {
        $error = $this->locked($poSupplier, function (PoSupplier $po) {
            if (! in_array($po->status, ['DRAFT', 'ORDERED'])) {
                return 'PO ini tidak bisa dibatalkan.';
            }
            if ($po->payments()->whereNull('voided_at')->exists()) {
                return 'PO ini sudah ada pembayaran. Batalkan pembayarannya dulu.';
            }
            $po->update(['status' => 'CANCELLED']);

            return null;
        });

        return $error ? back()->with('error', $error) : back()->with('ok', 'PO Supplier dibatalkan.');
    }

    // Status dibaca ulang dalam kunci, supaya dua orang yang klik bersamaan tidak saling menimpa.
    private function locked(PoSupplier $poSupplier, \Closure $action): mixed
    {
        return DB::transaction(fn () => $action(PoSupplier::whereKey($poSupplier->id)->lockForUpdate()->firstOrFail()));
    }

    // ORDERED -> RECEIVED: barang datang, HPP aktual dicatat.
    public function receive(PoSupplier $poSupplier)
    {
        // Dikunci supaya klik ganda tidak memproses penerimaan dua kali.
        $received = DB::transaction(function () use ($poSupplier) {
            $po = PoSupplier::whereKey($poSupplier->id)->lockForUpdate()->firstOrFail();
            if ($po->status !== 'ORDERED') {
                return false;
            }
            $this->service->markReceived($po);

            return true;
        });
        if (! $received) {
            return back()->with('error', 'Hanya PO berstatus Dipesan yang bisa ditandai diterima.');
        }

        return back()->with('ok', 'Barang diterima, HPP aktual diperbarui.');
    }

    // Uang muka atau pelunasan ke supplier, dalam mata uang supplier.
    public function pay(Request $request, PoSupplier $poSupplier)
    {
        $data = $request->validate([
            'paid_at' => 'required|date|before_or_equal:today',
            'label' => 'nullable|string|max:100',
            'amount' => 'required|numeric|min:0.01',
            'exchange_rate' => 'required|numeric|min:0.0001|max:1000000',
        ], [], ['paid_at' => 'tanggal bayar', 'label' => 'keterangan', 'amount' => 'jumlah bayar', 'exchange_rate' => 'kurs']);

        $error = DB::transaction(function () use ($request, $poSupplier, $data) {
            $po = PoSupplier::whereKey($poSupplier->id)->lockForUpdate()->firstOrFail();
            if (! in_array($po->status, ['ORDERED', 'RECEIVED'])) {
                return 'Pembayaran hanya untuk PO yang sudah dipesan atau diterima.';
            }
            if (round((float) $data['amount'], 2) > $po->outstanding()) {
                return 'Jumlah bayar melebihi sisa hutang PO ini.';
            }
            $rate = $po->currency === 'IDR' ? 1 : (float) $data['exchange_rate'];
            $po->payments()->create([
                'paid_at' => $data['paid_at'],
                'label' => ($data['label'] ?? null) ?: 'Pembayaran',
                'amount' => $data['amount'],
                'exchange_rate' => $rate,
                'amount_idr' => round((float) $data['amount'] * $rate, 2),
                'recorded_by' => $request->user()->id,
            ]);

            return null;
        });

        return $error ? back()->with('error', $error) : back()->with('ok', 'Pembayaran ke supplier dicatat.');
    }

    public function voidPayment(Request $request, PoSupplier $poSupplier, SupplierPayment $payment)
    {
        abort_unless($payment->po_supplier_id === $poSupplier->id, 404);
        $data = $request->validate(['reason' => 'required|string|max:200'], [], ['reason' => 'alasan']);
        if ($payment->voided_at) {
            return back()->with('error', 'Pembayaran ini sudah dibatalkan.');
        }
        $payment->update(['voided_at' => now(), 'voided_by' => $request->user()->id, 'void_reason' => $data['reason']]);

        return back()->with('ok', 'Pembayaran dibatalkan.');
    }

    public function pdf(PoSupplier $poSupplier)
    {
        $poSupplier->load(['supplier', 'items.product']);

        return Pdf::loadView('po-suppliers.pdf', compact('poSupplier'))
            ->setPaper('a4')->stream(str_replace('/', '-', $poSupplier->po_supplier_number).'.pdf');
    }
}
