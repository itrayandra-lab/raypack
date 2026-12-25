<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderExtra;
use App\Models\DeliveryOrderItem;
use App\Models\PoCustomer;
use App\Models\PoCustomerItem;
use App\Services\DocumentNumberService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryOrderController extends Controller
{
    public function index(Request $request)
    {
        $dos = DeliveryOrder::with('poCustomer.customer')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('do_number', 'like', "%$s%")
                ->orWhereHas('poCustomer', fn ($p) => $p->where('po_number', 'like', "%$s%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$s%")))))
            ->orderByDesc('delivery_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('delivery-orders.index', compact('dos'));
    }

    public function create(PoCustomer $poCustomer)
    {
        abort_if($poCustomer->status === 'CANCELLED', 403, 'PO ini sudah dibatalkan.');
        $poCustomer->load(['customer.addresses', 'items.product']);

        return view('delivery-orders.form', compact('poCustomer'));
    }

    // Pengiriman parsial: qty dikurangi dari sisa (qty - delivered_qty) setiap item PO.
    public function store(Request $request, PoCustomer $poCustomer)
    {
        // PO yang sudah selesai masih boleh dikirimi pengganti reject atau komponen susulan.
        abort_if($poCustomer->status === 'CANCELLED', 403, 'PO ini sudah dibatalkan.');

        $data = $request->validate([
            'delivery_date' => 'required|date',
            'shipping_address' => 'nullable|string|max:2000',
            'expedition_name' => 'nullable|string|max:100',
            'driver_name' => 'nullable|string|max:100',
            'vehicle_number' => 'nullable|string|max:30',
            'recipient_name' => 'nullable|string|max:100',
            'qty' => 'nullable|array',
            'qty.*' => 'nullable|integer|min:0',
            'per' => 'nullable|array',
            'per.*' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:500',
            'extras' => 'nullable|array|max:100',
            'extras.*.kind' => 'required|in:'.implode(',', array_keys(DeliveryOrderExtra::KINDS)),
            'extras.*.description' => 'required|string|max:200',
            'extras.*.qty' => 'required|integer|min:1|max:10000000',
            'extras.*.qty_per_carton' => 'nullable|integer|min:1',
        ], [], [
            'extras.*.description' => 'nama barang tambahan', 'extras.*.qty' => 'qty barang tambahan',
            'extras.*.qty_per_carton' => 'isi per karton', 'per.*' => 'isi per karton',
        ]);

        $shipments = collect($data['qty'] ?? [])->filter(fn ($q) => (int) $q > 0);
        if ($shipments->isEmpty() && empty($data['extras'])) {
            return back()->withInput()->with('error', 'Isi qty kirim minimal satu item, atau tambahkan komponen / pengganti reject.');
        }

        try {
            $do = DB::transaction(function () use ($data, $poCustomer, $shipments) {
                if (PoCustomer::whereKey($poCustomer->id)->lockForUpdate()->value('status') === 'CANCELLED') {
                    throw new \RuntimeException('PO ini sudah dibatalkan.');
                }
                $do = DeliveryOrder::create([
                    'do_number' => DocumentNumberService::next('DO', DeliveryOrder::class, 'do_number'),
                    'po_customer_id' => $poCustomer->id,
                    'delivery_date' => $data['delivery_date'],
                    'shipping_address' => $data['shipping_address'] ?? $poCustomer->customer->address,
                    'expedition_name' => $data['expedition_name'] ?? null,
                    'driver_name' => $data['driver_name'] ?? null,
                    'vehicle_number' => $data['vehicle_number'] ?? null,
                    'recipient_name' => $data['recipient_name'] ?? null,
                    'status' => 'DRAFT',
                    'notes' => $data['notes'] ?? null,
                ]);
                foreach ($data['extras'] ?? [] as $extra) {
                    $do->extras()->create($extra);
                }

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
                        'qty_per_carton' => $data['per'][$itemId] ?? null,
                    ]);
                    $item->increment('delivered_qty', $qty);
                }
                $poCustomer->refresh()->refreshStatus();

                return $do;
            }, 3);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('delivery-orders.show', $do)->with('ok', 'Surat Jalan dibuat.');
    }

    public function show(DeliveryOrder $deliveryOrder)
    {
        $deliveryOrder->load(['poCustomer.customer', 'items.poCustomerItem.product', 'extras']);

        return view('delivery-orders.show', compact('deliveryOrder'));
    }

    // DRAFT -> SHIPPED -> DELIVERED. Hanya DELIVERED yang bisa ditagihkan.
    public function updateStatus(Request $request, DeliveryOrder $deliveryOrder)
    {
        $next = ['DRAFT' => 'SHIPPED', 'SHIPPED' => 'DELIVERED'][$deliveryOrder->status] ?? null;
        $label = ['SHIPPED' => 'Dikirim', 'DELIVERED' => 'Diterima'][$next] ?? '';
        if (! $next || $request->input('status') !== $next) {
            return back()->with('error', 'Status tidak bisa diubah ke tahap ini.');
        }
        $deliveryOrder->update(['status' => $next]);

        return back()->with('ok', "Surat Jalan ditandai {$label}.");
    }

    // Surat Jalan yang masih DRAFT boleh dibatalkan: qty dikembalikan ke sisa PO.
    public function destroy(DeliveryOrder $deliveryOrder)
    {
        $deleted = DB::transaction(function () use ($deliveryOrder) {
            $do = DeliveryOrder::whereKey($deliveryOrder->id)->lockForUpdate()->firstOrFail();
            if ($do->status !== 'DRAFT') {
                return false;
            }
            $do->load('items.poCustomerItem');
            foreach ($do->items as $row) {
                $row->poCustomerItem->decrement('delivered_qty', $row->qty_shipped);
            }
            $do->delete();
            $do->poCustomer->refreshStatus();

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'Hanya Surat Jalan DRAFT yang bisa dihapus.');
        }

        return redirect()->route('po-customers.show', $deliveryOrder->po_customer_id)->with('ok', 'Surat Jalan dihapus, qty dikembalikan ke sisa PO.');
    }

    public function pdf(DeliveryOrder $deliveryOrder)
    {
        $deliveryOrder->load(['poCustomer.customer', 'items.poCustomerItem.product', 'extras']);

        return Pdf::loadView('delivery-orders.pdf', compact('deliveryOrder'))
            ->setPaper('a4')->stream(str_replace('/', '-', $deliveryOrder->do_number).'.pdf');
    }
}
