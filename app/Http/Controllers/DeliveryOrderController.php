<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderItem;
use App\Models\PoCustomer;
use App\Models\PoCustomerItem;
use App\Services\DocumentNumberService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryOrderController extends Controller
{
    public function index()
    {
        $dos = DeliveryOrder::with('poCustomer.customer')->orderByDesc('delivery_date')->orderByDesc('id')->paginate(20);

        return view('delivery-orders.index', compact('dos'));
    }

    public function create(PoCustomer $poCustomer)
    {
        abort_if(in_array($poCustomer->status, ['COMPLETED', 'CANCELLED']), 403, 'PO ini sudah selesai atau dibatalkan.');
        $poCustomer->load(['customer', 'items.product']);

        return view('delivery-orders.form', compact('poCustomer'));
    }

    // Pengiriman parsial: qty dikurangi dari sisa (qty - delivered_qty) setiap item PO.
    public function store(Request $request, PoCustomer $poCustomer)
    {
        $data = $request->validate([
            'delivery_date' => 'required|date',
            'expedition_name' => 'nullable|string|max:100',
            'driver_name' => 'nullable|string|max:100',
            'vehicle_number' => 'nullable|string|max:30',
            'recipient_name' => 'nullable|string|max:100',
            'qty' => 'required|array',
            'qty.*' => 'nullable|integer|min:0',
        ]);

        $shipments = collect($data['qty'])->filter(fn ($q) => (int) $q > 0);
        if ($shipments->isEmpty()) {
            return back()->withInput()->with('error', 'Isi qty kirim minimal satu item.');
        }

        try {
            $do = DB::transaction(function () use ($data, $poCustomer, $shipments) {
                $do = DeliveryOrder::create([
                    'do_number' => DocumentNumberService::next('DO', DeliveryOrder::class, 'do_number'),
                    'po_customer_id' => $poCustomer->id,
                    'delivery_date' => $data['delivery_date'],
                    'expedition_name' => $data['expedition_name'] ?? null,
                    'driver_name' => $data['driver_name'] ?? null,
                    'vehicle_number' => $data['vehicle_number'] ?? null,
                    'recipient_name' => $data['recipient_name'] ?? null,
                    'status' => 'DRAFT',
                ]);

                foreach ($shipments as $itemId => $qty) {
                    $item = PoCustomerItem::where('po_customer_id', $poCustomer->id)->whereKey($itemId)->lockForUpdate()->firstOrFail();
                    $qty = (int) $qty;
                    if ($qty > $item->remainingQty()) {
                        throw new \RuntimeException("Qty kirim melebihi sisa untuk produk {$item->product->name}.");
                    }
                    DeliveryOrderItem::create([
                        'delivery_order_id' => $do->id,
                        'po_customer_item_id' => $item->id,
                        'qty_shipped' => $qty,
                    ]);
                    $item->increment('delivered_qty', $qty);
                }
                $poCustomer->refresh()->refreshStatus();

                return $do;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('delivery-orders.show', $do)->with('ok', 'Surat Jalan dibuat.');
    }

    public function show(DeliveryOrder $deliveryOrder)
    {
        $deliveryOrder->load(['poCustomer.customer', 'items.poCustomerItem.product']);

        return view('delivery-orders.show', compact('deliveryOrder'));
    }

    // DRAFT -> SHIPPED -> DELIVERED. Hanya DELIVERED yang bisa ditagihkan.
    public function updateStatus(Request $request, DeliveryOrder $deliveryOrder)
    {
        $next = ['DRAFT' => 'SHIPPED', 'SHIPPED' => 'DELIVERED'][$deliveryOrder->status] ?? null;
        if (! $next || $request->input('status') !== $next) {
            return back()->with('error', 'Status tidak bisa diubah ke tahap ini.');
        }
        $deliveryOrder->update(['status' => $next]);

        return back()->with('ok', "Status Surat Jalan: {$next}.");
    }

    public function pdf(DeliveryOrder $deliveryOrder)
    {
        $deliveryOrder->load(['poCustomer.customer', 'items.poCustomerItem.product']);

        return Pdf::loadView('delivery-orders.pdf', compact('deliveryOrder'))
            ->setPaper('a4')->stream(str_replace('/', '-', $deliveryOrder->do_number).'.pdf');
    }
}
