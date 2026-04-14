<?php

namespace App\Http\Controllers\Admin\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\Converter;
use App\Models\MasterData\Attribute;
use App\Models\ProcurementOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\Uom;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ProcurementOrderController extends Controller
{
    public function searchPrItems(Request $request)
    {
        abort_unless(auth()->user()->can('view procurement orders'), 403);

        $q = $request->input('q', '');

        $items = \App\Models\PurchaseRequestItem::with(['purchaseRequest', 'uom'])
            ->whereIn('item_status', ['Approved', 'Partial'])
            ->whereDoesntHave('procurementOrderItems')
            ->where('item_name', 'like', "%{$q}%")
            ->limit(30)
            ->get()
            ->map(fn($i) => [
                'id'          => $i->id,
                'text'        => $i->item_name . ' (' . ($i->purchaseRequest?->request_number ?? '-') . ')',
                'item_name'   => $i->item_name,
                'item_type'   => $i->item_type,
                'item_id'     => $i->item_id,
                'qty'         => rtrim(rtrim(number_format($i->qty_approved ?? $i->quantity, 4, '.', ''), '0'), '.'),
                'uom_id'      => $i->uom_id,
                'uom_symbol'  => $i->uom?->symbol,
                'pr_number'   => $i->purchaseRequest?->request_number,
            ]);

        return response()->json(['results' => $items]);
    }

    // Ambil kurs terbaru berdasarkan currency_id (from_currency) → to IDR
    public function getRate(Request $request)
    {
        $currencyId = $request->input('currency_id');

        $converter = Converter::where('from_currency_id', $currencyId)
            ->orderByDesc('start_date')
            ->first();

        return response()->json([
            'rate'       => $converter ? (float) $converter->rate : null,
            'start_date' => $converter?->start_date?->format('d/m/Y'),
        ]);
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view procurement orders'), 403);

        if ($request->ajax()) {
            $query = ProcurementOrder::with(['supplier', 'createdBy'])
                ->orderBy('created_at', 'desc');

            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                $query->where('status', $request->status_filter);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('supplier_name', fn($r) => $r->supplier?->full_name ?? '-')
                ->addColumn('created_by_name', fn($r) => $r->createdBy?->name ?? '-')
                ->addColumn('po_date_fmt', fn($r) => Carbon::parse($r->po_date)->format('d/m/Y'))
                ->addColumn('grand_total_fmt', fn($r) => number_format($r->grand_total, 0, ',', '.'))
                ->addColumn('status_badge', function ($r) {
                    $entry = ProcurementOrder::$statusMap[$r->status] ?? ['label' => $r->status, 'color' => 'default'];
                    return '<span class="badge badge-' . $entry['color'] . '">' . $entry['label'] . '</span>';
                })
                ->addColumn('action', function ($r) {
                    $user = auth()->user();
                    $btn  = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown"><i class="fa fa-cog"></i> Aksi <span class="caret"></span></button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    $btn .= '<li><a href="' . route('procurement-orders.show', $r->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    if ($user->can('edit procurement orders') && $r->status === 'Draft') {
                        $btn .= '<li><a href="' . route('procurement-orders.edit', $r->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    }
                    if ($user->can('delete procurement orders') && $r->status === 'Draft') {
                        $btn .= '<li class="divider"></li>';
                        $btn .= '<li><a href="#" onclick="deletePO(' . $r->id . ')" class="text-danger"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }
                    $btn .= '</ul></div>';
                    return $btn;
                })
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        $counts = [
            'all'       => ProcurementOrder::count(),
            'Draft'     => ProcurementOrder::where('status', 'Draft')->count(),
            'Sent'      => ProcurementOrder::where('status', 'Sent')->count(),
            'Open'      => ProcurementOrder::where('status', 'Open')->count(),
            'Closed'    => ProcurementOrder::where('status', 'Closed')->count(),
            'Cancelled' => ProcurementOrder::where('status', 'Cancelled')->count(),
        ];

        return view('pages.admin.purchasing.procurement_order.index', [
            'page'   => 'Procurement Order',
            'counts' => $counts,
        ]);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create procurement orders'), 403);

        $suppliers = Supplier::orderBy('supplier_name')->get();
        $uoms      = Uom::orderBy('name')->get();

        // Ambil currency yang tersedia di tabel kurs (from_currency), distinct
        $currencies = Attribute::whereHas('group', fn($q) => $q->where('code', 'CURRENCY'))
            ->orderBy('name')
            ->get();

        return view('pages.admin.purchasing.procurement_order.create', [
            'page'       => 'Buat Procurement Order',
            'suppliers'  => $suppliers,
            'uoms'       => $uoms,
            'currencies' => $currencies,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create procurement orders'), 403);

        $request->validate([
            'po_date'          => 'required|date',
            'supplier_id'      => 'required|exists:m_supplier,id',
            'payment_terms'    => 'nullable|string|max:100',
            'delivery_address' => 'nullable|string',
            'note'             => 'nullable|string',
            'items'            => 'required|array|min:1',
            'items.*.item_name'=> 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.uom_id'   => 'required|exists:m_uom,id',
            'items.*.unit_price'=> 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $po = ProcurementOrder::create([
                'po_number'        => $this->generatePoNumber(),
                'po_date'          => $request->po_date,
                'supplier_id'      => $request->supplier_id,
                'currency'         => $request->currency ?? 'IDR',
                'exchange_rate'    => $request->exchange_rate ?? 1,
                'status'           => 'Draft',
                'payment_terms'    => $request->payment_terms,
                'delivery_address' => $request->delivery_address,
                'note'             => $request->note,
                'created_by'       => Auth::id(),
                'subtotal'         => 0,
                'discount_amount'  => $request->discount_amount ?? 0,
                'tax_amount'       => $request->tax_amount ?? 0,
                'grand_total'      => 0,
            ]);

            foreach ($request->items as $item) {
                $base     = $item['quantity'] * $item['unit_price'];
                $disc     = $base * (($item['discount_percent'] ?? 0) / 100);
                $tax      = ($base - $disc) * (($item['tax_percent'] ?? 0) / 100);
                $total    = round($base - $disc + $tax, 2);

                $po->items()->create([
                    'purchase_request_item_id' => $item['purchase_request_item_id'] ?? null,
                    'item_type'                => $item['item_type'] ?? 'OTHER',
                    'item_id'                  => $item['item_id'] ?? null,
                    'item_name'                => $item['item_name'],
                    'quantity'                 => $item['quantity'],
                    'qty_received'             => 0,
                    'uom_id'                   => $item['uom_id'],
                    'unit_price'               => $item['unit_price'],
                    'discount_percent'         => $item['discount_percent'] ?? 0,
                    'tax_percent'              => $item['tax_percent'] ?? 0,
                    'total_price'              => $total,
                    'note'                     => $item['note'] ?? null,
                ]);
            }

            $po->recalculateTotals();
        });

        return response()->json(['redirect' => route('procurement-orders.index')]);
    }

    public function show(ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('view procurement orders'), 403);
        $procurementOrder->load(['supplier', 'createdBy', 'items.uom', 'items.purchaseRequestItem.purchaseRequest']);

        return view('pages.admin.purchasing.procurement_order.show', [
            'page'  => 'Detail Procurement Order',
            'po'    => $procurementOrder,
        ]);
    }

    public function destroy(ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('delete procurement orders'), 403);
        abort_unless($procurementOrder->status === 'Draft', 403);

        $procurementOrder->delete();
        return response()->json(['success' => true, 'message' => 'Procurement Order berhasil dihapus.']);
    }

    public function edit(ProcurementOrder $procurementOrder) { abort(404); }
    public function update(Request $request, ProcurementOrder $procurementOrder) { abort(404); }

    private function generatePoNumber(): string
    {
        $prefix = 'PCO/' . date('Y/m');
        $last   = ProcurementOrder::where('po_number', 'like', $prefix . '/%')->orderBy('id', 'desc')->first();
        $seq    = $last ? ((int) substr($last->po_number, -4)) + 1 : 1;
        return $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
