<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Supplier;
use App\Models\Uom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PenerimaanBarangController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view penerimaan barang'), 403);

        if ($request->ajax()) {
            $query = GoodsReceipt::with(['supplier', 'customer', 'creator'])
                ->orderBy('created_at', 'desc');

            if ($request->filled('destination')) {
                $query->where('destination', $request->destination);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('supplier_name', fn($r) => $r->supplier ? $r->supplier->full_name : '-')
                ->addColumn('customer_name', fn($r) => $r->customer ? $r->customer->full_name : '-')
                ->addColumn('received_date_fmt', fn($r) => $r->received_date->format('d/m/Y'))
                ->addColumn('status_badge', function ($r) {
                    $color = $r->status === 'confirmed' ? 'success' : 'warning';
                    $label = $r->status === 'confirmed' ? 'Dikonfirmasi' : 'Draft';
                    return '<span class="badge badge-' . $color . '">' . $label . '</span>';
                })
                ->addColumn('action', function ($r) {
                    $show = route('penerimaan-barang.show', $r->id);
                    $edit = route('penerimaan-barang.edit', $r->id);
                    $btn  = '<a href="' . $show . '" class="btn btn-xs btn-info"><i class="fa fa-eye"></i></a> ';
                    if ($r->status === 'draft') {
                        $btn .= '<a href="' . $edit . '" class="btn btn-xs btn-warning"><i class="fa fa-edit"></i></a>';
                    }
                    return $btn;
                })
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        $destination = $request->get('destination');
        $pageMap = [
            'Gudang Bahan Baku'  => 'Gudang Bahan Baku',
            'Gudang Kemasan'     => 'Gudang Kemasan',
            'Gudang Produk Jadi' => 'Gudang Produk Jadi',
        ];
        $page = $pageMap[$destination] ?? 'Penerimaan Barang';
        return view('pages.admin.logistics_lab.penerimaan_barang.index', compact('page', 'destination'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create penerimaan barang'), 403);

        $page         = 'Buat Penerimaan Barang';
        $destinations = GoodsReceipt::DESTINATIONS;
        $suppliers    = Supplier::orderBy('supplier_name')->get();
        $customers    = Customer::orderBy('nama_customer')->get();
        $uoms         = Uom::orderBy('name')->get();

        return view('pages.admin.logistics_lab.penerimaan_barang.create',
            compact('page', 'destinations', 'suppliers', 'customers', 'uoms'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create penerimaan barang'), 403);

        $request->validate([
            'destination'         => 'required|string',
            'received_date'       => 'required|date',
            'delivery_note'       => 'nullable|string|max:100',
            'customer_id'         => 'nullable|exists:m_customer,id',
            'sender_name'         => 'nullable|string|max:255',
            'notes'               => 'nullable|string',
            'attachment_file'     => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:10240',
            'items'               => 'required|array|min:1',
            'items.*.description' => 'required|string|max:500',
            'items.*.netto'       => 'nullable|numeric|min:0',
            'items.*.qty'         => 'required|numeric|min:0.001',
            'items.*.unit_id'     => 'required|exists:m_uom,id',
            'items.*.notes'       => 'nullable|string|max:500',
            'items.*.attachment'  => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:10240',
        ]);

        DB::beginTransaction();
        try {
            $data = $request->only(['destination', 'received_date', 'delivery_note', 'sender_name', 'notes']);
            $data['receipt_number'] = GoodsReceipt::generateReceiptNumber();
            $data['status']         = 'draft';
            $data['created_by_id']  = Auth::id();

            // Hanya simpan supplier_id jika berupa ID valid (bukan freetext)
            $supplierId = $request->input('supplier_id');
            if ($supplierId && ctype_digit((string) $supplierId)) {
                $data['supplier_id'] = $supplierId;
            }

            if ($request->filled('customer_id')) {
                $data['customer_id'] = $request->customer_id;
            }

            if ($request->hasFile('attachment_file')) {
                $data['attachment_file'] = FileHelper::saveFile(
                    $request->file('attachment_file'),
                    'goods_receipts/header',
                    'gr_' . time()
                );
            }

            $receipt = GoodsReceipt::create($data);

            foreach ($request->items as $idx => $item) {
                $itemData = [
                    'goods_receipt_id' => $receipt->id,
                    'description'      => $item['description'],
                    'netto'            => $item['netto'] ?? null,
                    'qty'              => $item['qty'],
                    'unit_id'          => $item['unit_id'],
                    'notes'            => $item['notes'] ?? null,
                ];

                if (isset($item['attachment']) && $item['attachment'] instanceof \Illuminate\Http\UploadedFile) {
                    $itemData['attachment'] = FileHelper::saveFile(
                        $item['attachment'],
                        'goods_receipts/items',
                        'gr_item_' . time() . '_' . $idx
                    );
                }

                GoodsReceiptItem::create($itemData);
            }

            DB::commit();
            return redirect()->route('penerimaan-barang.show', $receipt->id)
                ->with('success', 'Penerimaan Barang berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    public function show(GoodsReceipt $penerimaanBarang)
    {
        abort_unless(auth()->user()->can('view penerimaan barang'), 403);

        $penerimaanBarang->load(['supplier', 'customer', 'creator', 'items.unit']);
        $page = 'Detail Penerimaan Barang';
        return view('pages.admin.logistics_lab.penerimaan_barang.show', compact('page', 'penerimaanBarang'));
    }

    public function edit(GoodsReceipt $penerimaanBarang)
    {
        abort_unless(auth()->user()->can('edit penerimaan barang'), 403);
        abort_if($penerimaanBarang->status === 'confirmed', 403, 'Data sudah dikonfirmasi, tidak bisa diedit.');

        $penerimaanBarang->load(['items.unit']);
        $page         = 'Edit Penerimaan Barang';
        $destinations = GoodsReceipt::DESTINATIONS;
        $suppliers    = Supplier::orderBy('supplier_name')->get();
        $customers    = Customer::orderBy('nama_customer')->get();
        $uoms         = Uom::orderBy('name')->get();

        return view('pages.admin.logistics_lab.penerimaan_barang.edit',
            compact('page', 'penerimaanBarang', 'destinations', 'suppliers', 'customers', 'uoms'));
    }

    public function update(Request $request, GoodsReceipt $penerimaanBarang)
    {
        abort_unless(auth()->user()->can('edit penerimaan barang'), 403);
        abort_if($penerimaanBarang->status === 'confirmed', 403);

        $request->validate([
            'destination'         => 'required|string',
            'received_date'       => 'required|date',
            'delivery_note'       => 'nullable|string|max:100',
            'customer_id'         => 'nullable|exists:m_customer,id',
            'sender_name'         => 'nullable|string|max:255',
            'notes'               => 'nullable|string',
            'attachment_file'     => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:10240',
            'items'               => 'required|array|min:1',
            'items.*.description' => 'required|string|max:500',
            'items.*.netto'       => 'nullable|numeric|min:0',
            'items.*.qty'         => 'required|numeric|min:0.001',
            'items.*.unit_id'     => 'required|exists:m_uom,id',
            'items.*.notes'       => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $data = $request->only(['destination', 'received_date', 'delivery_note', 'sender_name', 'notes']);
            $data['updated_by_id'] = Auth::id();

            // Hanya simpan supplier_id jika berupa ID valid (bukan freetext)
            $supplierId = $request->input('supplier_id');
            $data['supplier_id'] = ($supplierId && ctype_digit((string) $supplierId)) ? $supplierId : null;

            if ($request->filled('customer_id')) {
                $data['customer_id'] = $request->customer_id;
            }

            if ($request->hasFile('attachment_file')) {
                if ($penerimaanBarang->attachment_file) FileHelper::deleteFile($penerimaanBarang->attachment_file);
                $data['attachment_file'] = FileHelper::saveFile(
                    $request->file('attachment_file'), 'goods_receipts/header', 'gr_' . time()
                );
            }

            $penerimaanBarang->update($data);

            foreach ($penerimaanBarang->items as $oldItem) {
                if ($oldItem->attachment) FileHelper::deleteFile($oldItem->attachment);
            }
            $penerimaanBarang->items()->delete();

            foreach ($request->items as $idx => $item) {
                $itemData = [
                    'goods_receipt_id' => $penerimaanBarang->id,
                    'description'      => $item['description'],
                    'netto'            => $item['netto'] ?? null,
                    'qty'              => $item['qty'],
                    'unit_id'          => $item['unit_id'],
                    'notes'            => $item['notes'] ?? null,
                ];
                if (isset($item['attachment']) && $item['attachment'] instanceof \Illuminate\Http\UploadedFile) {
                    $itemData['attachment'] = FileHelper::saveFile(
                        $item['attachment'], 'goods_receipts/items', 'gr_item_' . time() . '_' . $idx
                    );
                }
                GoodsReceiptItem::create($itemData);
            }

            DB::commit();
            return redirect()->route('penerimaan-barang.show', $penerimaanBarang->id)
                ->with('success', 'Penerimaan Barang berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    public function confirm(GoodsReceipt $penerimaanBarang)
    {
        abort_unless(auth()->user()->can('confirm penerimaan barang'), 403);

        $penerimaanBarang->update([
            'status'        => 'confirmed',
            'updated_by_id' => Auth::id(),
        ]);

        return redirect()->route('penerimaan-barang.show', $penerimaanBarang->id)
            ->with('success', 'Penerimaan Barang berhasil dikonfirmasi.');
    }

    public function destroy(GoodsReceipt $penerimaanBarang)
    {
        abort_unless(auth()->user()->can('delete penerimaan barang'), 403);
        abort_if($penerimaanBarang->status === 'confirmed', 403);

        foreach ($penerimaanBarang->items as $item) {
            if ($item->attachment) FileHelper::deleteFile($item->attachment);
        }
        if ($penerimaanBarang->attachment_file) FileHelper::deleteFile($penerimaanBarang->attachment_file);

        $penerimaanBarang->items()->delete();
        $penerimaanBarang->delete();

        return redirect()->route('penerimaan-barang.index')->with('success', 'Data berhasil dihapus.');
    }
}
