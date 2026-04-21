<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\PpicMaterialCheck;
use App\Models\PpicMaterialCheckDetail;
use App\Models\PurchaseOrderItem;
use App\Models\Stock;
use App\Services\MaterialRequirementService;
use App\Services\StockService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PpicMaterialCheckController extends Controller
{
    protected MaterialRequirementService $service;
    protected StockService $stockService;

    public function __construct(MaterialRequirementService $service, StockService $stockService)
    {
        $this->service = $service;
        $this->stockService = $stockService;
    }

    /**
     * 5.1: Display list of Finish Good POs with pagination and filters.
     *
     * Requirements: 1.1, 1.2, 1.4, 11.1
     */
    public function index(Request $request)
    {
        $pos = $this->service->getFinishGoodPos($request);
        $page = 'PPIC - Cek Kebutuhan Bahan Baku';

        return view('pages.admin.ppic.material_check.index', compact('pos', 'page'));
    }

    /**
     * 5.2: Display form to input qty produksi and overhead for a selected PO.
     *
     * Query param: po_id
     * Requirements: 1.3, 1.5, 1.6, 2.1, 2.2
     */
    public function create(Request $request)
    {
        $poId = $request->query('po_id');

        if (!$poId) {
            return redirect()->route('ppic.material-check.index')
                ->with('error', 'PO tidak ditemukan.');
        }

        // Load PO with items, formula, customer
        $po = \App\Models\PurchaseOrder::with([
            'items.product.brand',
            'items.formula.details.ingredientMaster',
            'items.uom',
            'customer',
        ])->findOrFail($poId);

        // Ambil item pertama (satu PO satu item untuk PPIC)
        $poItem  = $po->items->first();
        $formula = $poItem ? $poItem->formula : null;

        $page = 'PPIC - Cek Kebutuhan Bahan Baku';

        return view('pages.admin.ppic.material_check.create', compact('po', 'poItem', 'formula', 'page'));
    }

    /**
     * 5.3: Validate input and run material requirement check.
     *
     * Requirements: 2.3, 2.4, 2.6, 2.7, 2.8, 2.9, 3.6, 9.1
     */
    public function store(Request $request)
    {
        // Validate input
        $validated = $request->validate([
            'po_item_id'     => 'required|exists:t_purchase_orders_items,id',
            'qty_produksi'   => 'required|numeric|min:0.001',
            'overhead_type'  => 'in:Persentase,Nominal,None',
            'overhead_value' => 'numeric|min:0',
        ], [
            'qty_produksi.min' => 'Qty produksi harus lebih dari 0.',
            'overhead_value.min' => 'Nilai overhead tidak boleh negatif.',
        ]);

        // Conditional validation: if overhead_type = Persentase, overhead_value must be 0-100
        if ($validated['overhead_type'] === 'Persentase') {
            if ($validated['overhead_value'] < 0 || $validated['overhead_value'] > 100) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Nilai overhead persentase harus antara 0 dan 100.');
            }
        }

        try {
            $poItem = PurchaseOrderItem::findOrFail($validated['po_item_id']);
            $userId = Auth::id();

            $check = $this->service->runCheck(
                $poItem,
                (float) $validated['qty_produksi'],
                $validated['overhead_type'] ?? 'None',
                (float) ($validated['overhead_value'] ?? 0),
                $userId
            );

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Pengecekan kebutuhan bahan baku berhasil dilakukan.');
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Update ingredient/supplier for a detail.
     * - Ganti supplier saja: langsung, tidak perlu R&D
     * - Ganti bahan baku: kirim notifikasi ke R&D untuk buat trial baru, PPIC perlu cek ulang setelah formula baru di-release
     */
    public function updateIngredient(Request $request, PpicMaterialCheck $check)
    {
        $request->validate([
            'detail_id'           => 'required|exists:t_ppic_material_check_detail,id',
            'ingredient_master_id'=> 'required|exists:m_ingredient_master,id',
            'supplier_id'         => 'nullable|exists:m_supplier,id',
        ]);

        $detail = \App\Models\PpicMaterialCheckDetail::with('ingredientMaster')->findOrFail($request->detail_id);
        $isIngredientChanged = $detail->ingredient_master_id != $request->ingredient_master_id;

        if ($isIngredientChanged) {
            // Simpan original jika belum ada
            $originalId = $detail->original_ingredient_master_id ?? $detail->ingredient_master_id;
            $oldIngredient = \App\Models\IngredientMaster::find($originalId);
            $newIngredient = \App\Models\IngredientMaster::find($request->ingredient_master_id);

            $detail->update([
                'original_ingredient_master_id' => $originalId,
                'ingredient_master_id'          => $request->ingredient_master_id,
                'supplier_id'                   => $request->supplier_id,
                'rnd_approval_status'           => 'pending',
                'rnd_approval_note'             => null,
                'rnd_approved_by'               => null,
                'rnd_approved_at'               => null,
                // Reset stok karena bahan baku berubah
                'qty_tersedia'                  => 0,
                'status_ketersediaan'           => 'KURANG',
                'selisih_kekurangan'            => $detail->qty_kebutuhan,
            ]);

            // Kirim notifikasi ke divisi R&D
            $rndDiv = \App\Models\Division::where('code_div', 'RND')->first();
            if ($rndDiv) {
                \App\Models\Notification::create([
                    'title'         => 'Permintaan Revisi Formulasi dari PPIC',
                    'message'       => Auth::user()->name . ' meminta penggantian bahan baku pada formulasi PO ' .
                        $check->purchaseOrder->po_number . ': ' .
                        ($oldIngredient ? $oldIngredient->name : '-') . ' → ' .
                        ($newIngredient ? $newIngredient->name : '-') .
                        '. Mohon buat trial baru dengan bahan baku pengganti.',
                    'type'          => 'warning',
                    'redirect_url'  => route('formulas.show', $check->formula_id),
                    'from_user_id'  => Auth::id(),
                    'to_division_id'=> $rndDiv->id,
                ]);
            }

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('warning',
                    'Permintaan penggantian bahan baku <strong>' . ($oldIngredient ? $oldIngredient->name : '-') .
                    '</strong> → <strong>' . ($newIngredient ? $newIngredient->name : '-') .
                    '</strong> telah dikirim ke R&D. ' .
                    'Setelah R&D membuat trial baru dan formulasi di-release, buat sesi cek baru dengan formulasi tersebut.'
                );
        } else {
            // Hanya ganti supplier — langsung, tidak perlu R&D
            $detail->update(['supplier_id' => $request->supplier_id]);

            // Re-check stok dengan supplier baru (stok tetap dihitung per ingredient master)
            $today = \Carbon\Carbon::today()->toDateString();
            $qtyTersedia = Stock::where('status_qc', 'Release')
                ->where(function ($q) use ($today) {
                    $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                })
                ->whereHas('item', function ($q) use ($request) {
                    $q->where('ingredient_master_id', $request->ingredient_master_id);
                })
                ->sum('qty_available');

            $qtyTersedia        = (float) $qtyTersedia;
            $qtyKebutuhan       = (float) $detail->qty_kebutuhan;
            $statusKetersediaan = $qtyTersedia >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';
            $selisihKekurangan  = max(0.0, $qtyKebutuhan - $qtyTersedia);

            $detail->update([
                'qty_tersedia'        => $qtyTersedia,
                'status_ketersediaan' => $statusKetersediaan,
                'selisih_kekurangan'  => $selisihKekurangan,
            ]);

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Supplier berhasil diubah. Data stok diperbarui.');
        }
    }

    /**
     * API: Get suppliers by ingredient master ID.
     */
    public function getSuppliers(Request $request)
    {
        $masterId = $request->ingredient_master_id;
        $techs = \App\Models\IngredientsTechnical::with('supplier')
            ->where('ingredient_master_id', $masterId)
            ->whereNotNull('supplier_id')
            ->get();

        $suppliers = $techs->map(fn($t) => [
            'id'   => $t->supplier->id,
            'name' => $t->supplier->full_name,
        ])->unique('id')->values();

        return response()->json($suppliers);
    }

    /**
     * Create a Purchase Request for a KURANG material.
     */
    public function createPurchaseRequest(Request $request, PpicMaterialCheck $check)
    {
        $request->validate([
            'detail_id'     => 'required|exists:t_ppic_material_check_detail,id',
            'quantity'      => 'required|numeric|min:0.001',
            'required_date' => 'required|date',
            'note'          => 'nullable|string',
        ]);

        try {
            $detail = \App\Models\PpicMaterialCheckDetail::with('ingredientMaster')->findOrFail($request->detail_id);
            $im     = $detail->ingredientMaster;

            // Find the IngredientsTechnical for this master (first one)
            $technical = \App\Models\IngredientsTechnical::where('ingredient_master_id', $im->id)->first();

            // Get UOM from the check or technical
            $uomId = $check->uom_id ?? ($technical ? $technical->uom_id ?? null : null);
            if (!$uomId) {
                $uomId = \App\Models\Uom::where('symbol', 'gr')->orWhere('name', 'gram')->first()?->id;
            }

            \Illuminate\Support\Facades\DB::transaction(function () use ($request, $check, $detail, $im, $technical, $uomId) {
                // Generate PR number
                $prefix = 'PR/' . date('Y/m');
                $last   = \App\Models\PurchaseRequest::where('request_number', 'like', $prefix . '/%')
                    ->orderBy('id', 'desc')->first();
                $seq    = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
                $prNumber = $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                $pr = \App\Models\PurchaseRequest::create([
                    'request_number' => $prNumber,
                    'request_date'   => now()->toDateString(),
                    'requester_id'   => Auth::id(),
                    'note'           => $request->note ?? 'Request dari PPIC untuk PO ' . $check->purchaseOrder->po_number,
                ]);

                $prItem = $pr->items()->create([
                    'item_type'     => 'INGREDIENT',
                    'item_model'    => 'IngredientsTechnical',
                    'item_id'       => $technical?->id,
                    'item_name'     => $im->name,
                    'quantity'      => $request->quantity,
                    'uom_id'        => $uomId,
                    'required_date' => $request->required_date,
                    'note'          => 'PPIC Check #' . $check->id . ' | PO: ' . $check->purchaseOrder->po_number,
                ]);

                // Simpan referensi PR item ke detail
                $detail->update(['pr_item_id' => $prItem->id]);
            });

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Purchase Request untuk ' . $im->name . ' berhasil dibuat. Silakan cek di menu Purchasing.');
        } catch (\Exception $e) {
            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', 'Gagal membuat Purchase Request: ' . $e->getMessage());
        }
    }

    /**
     * Re-check stock availability for an existing check session.
     */
    public function refreshStock(PpicMaterialCheck $check)
    {
        try {
            $details = $check->details()->with('ingredientMaster')->get();
            $today   = \Carbon\Carbon::today()->toDateString();

            foreach ($details as $detail) {
                $qtyTersedia = Stock::where('status_qc', 'Release')
                    ->where(function ($q) use ($today) {
                        $q->whereNull('expiry_date')
                          ->orWhere('expiry_date', '>=', $today);
                    })
                    ->whereHas('item', function ($q) use ($detail) {
                        $q->where('ingredient_master_id', $detail->ingredient_master_id);
                    })
                    ->sum('qty_available');

                $qtyTersedia        = (float) $qtyTersedia;
                $qtyKebutuhan       = (float) $detail->qty_kebutuhan;
                $statusKetersediaan = $qtyTersedia >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';
                $selisihKekurangan  = max(0.0, $qtyKebutuhan - $qtyTersedia);

                $detail->update([
                    'qty_tersedia'        => $qtyTersedia,
                    'status_ketersediaan' => $statusKetersediaan,
                    'selisih_kekurangan'  => $selisihKekurangan,
                ]);
            }

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Data stok berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', 'Gagal refresh stok: ' . $e->getMessage());
        }
    }

    /**
     * 5.4: Display material check result with available batches for booking.
     *
     * Requirements: 6.5, 6.6, 6.7, 7.1, 7.2, 7.3, 9.5
     */
    public function show(PpicMaterialCheck $check)
    {
        // Load relations
        $check->load([
            'details.ingredientMaster.technicalIngredients.supplier',
            'details.originalIngredientMaster',
            'details.supplier',
            'details.stockReserve.stock',
            'details.prItem',
            'purchaseOrder.customer',
            'poItem.product.brand',
            'poItem.uom',
            'formula',
            'uom',
        ]);

        // Load all ingredient masters for the change dropdown
        $ingredientMasters = \App\Models\IngredientMaster::orderBy('name')->get(['id', 'name']);

        // For each detail with status_ketersediaan = 'CUKUP' and no booking,
        // fetch available batches from t_stock
        $batches = [];
        foreach ($check->details as $detail) {
            if ($detail->status_ketersediaan === 'CUKUP' && !$detail->stock_reserve_id) {
                $batches[$detail->id] = Stock::where('status_qc', 'Release')
                    ->where(function ($q) {
                        $q->whereNull('expiry_date')
                          ->orWhere('expiry_date', '>=', now()->toDateString());
                    })
                    ->whereHas('item', function ($q) use ($detail) {
                        $q->where('ingredient_master_id', $detail->ingredient_master_id);
                    })
                    ->with('item')
                    ->get();
            }
        }

        $page = 'PPIC - Cek Kebutuhan Bahan Baku';

        return view('pages.admin.ppic.material_check.show', compact('check', 'batches', 'page', 'ingredientMasters'));
    }

    /**
     * 5.5: Display history of material check sessions with filters.
     *
     * Requirements: 9.3, 9.4, 9.6, 11.3, 11.4
     */
    public function history(Request $request)
    {
        $query = PpicMaterialCheck::with([
            'purchaseOrder.customer',
            'poItem.product.brand',
            'creator',
            'details',
        ]);

        // If PPIC (not Admin), filter by created_by = auth()->id()
        $user = Auth::user();
        if (!$user->hasRole('Admin')) {
            $query->where('created_by', $user->id);
        }

        // Support filters
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        if ($request->filled('po_number')) {
            $query->whereHas('purchaseOrder', function ($q) use ($request) {
                $q->where('po_number', 'like', '%' . $request->input('po_number') . '%');
            });
        }

        if ($request->filled('product_name')) {
            $query->whereHas('poItem.product', function ($q) use ($request) {
                $q->where('product_name', 'like', '%' . $request->input('product_name') . '%');
            });
        }

        $checks = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $page = 'PPIC - Riwayat Cek';

        return view('pages.admin.ppic.material_check.history', compact('checks', 'page'));
    }

    /**
     * 5.6: Book stock for a material check detail.
     *
     * Requirements: 7.2, 7.4, 7.5, 7.6, 7.7, 7.8, 7.9, 7.10, 7.12, 7.13
     */
    public function booking(Request $request, PpicMaterialCheck $check)
    {
        $validated = $request->validate([
            'detail_id' => 'required|exists:t_ppic_material_check_detail,id',
            'stock_id'  => 'required|exists:t_stock,id',
            'qty'       => 'required|numeric|min:0.001',
            'keterangan' => 'nullable|string',
        ]);

        try {
            $detail = PpicMaterialCheckDetail::findOrFail($validated['detail_id']);
            $stock = Stock::findOrFail($validated['stock_id']);
            $userId = Auth::id();

            // Call StockService::bookStock
            $reserve = $this->stockService->bookStock(
                $stock,
                (float) $validated['qty'],
                $check->purchaseOrder->po_number,
                $validated['keterangan'] ?? '',
                $userId
            );

            // Update stock_reserve_id on detail
            $detail->update(['stock_reserve_id' => $reserve->id]);

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Booking stok berhasil dilakukan.');
        } catch (Exception $e) {
            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan saat booking: ' . $e->getMessage());
        }
    }

    /**
     * 5.7: Cancel a booking from a material check session.
     *
     * Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6
     */
    public function cancelBooking(Request $request, PpicMaterialCheck $check)
    {
        $validated = $request->validate([
            'detail_id' => 'required|exists:t_ppic_material_check_detail,id',
        ]);

        try {
            $detail = PpicMaterialCheckDetail::with('stockReserve')->findOrFail($validated['detail_id']);

            // Verify authorization: only session owner or Admin can cancel
            $user = Auth::user();
            if ($check->created_by !== $user->id && !$user->hasRole('Admin')) {
                abort(403, 'Unauthorized to cancel this booking.');
            }

            if (!$detail->stockReserve) {
                return redirect()->route('ppic.material-check.show', $check->id)
                    ->with('error', 'Booking tidak ditemukan.');
            }

            // Call StockService::cancelBooking
            $this->stockService->cancelBooking($detail->stockReserve, $user->id);

            // Set stock_reserve_id = null on detail
            $detail->update(['stock_reserve_id' => null]);

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Pembatalan booking berhasil dilakukan.');
        } catch (Exception $e) {
            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan saat pembatalan: ' . $e->getMessage());
        }
    }
}
