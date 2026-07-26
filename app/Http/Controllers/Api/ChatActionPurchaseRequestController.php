<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatActionRequest;
use App\Models\Division;
use App\Models\FormulaDetail;
use App\Models\PpicMaterialCheck;
use App\Models\PpicMaterialCheckDetail;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Notification;
use App\Models\IngredientsTechnical;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ChatActionPurchaseRequestController extends Controller
{
    public function form(Request $request, $action)
    {
        $action = ChatActionRequest::findOrFail($action);

        if ($action->status !== 'rejected') {
            return response()->json(['success' => false, 'message' => 'Action tidak dalam status ditolak.'], 422);
        }

        $payload = $action->payload;
        $detailId = $payload['detail_id'] ?? null;
        if (!$detailId) {
            return response()->json(['success' => false, 'message' => 'detail_id tidak ditemukan di payload.'], 422);
        }

        $formulaDetail = FormulaDetail::with('ingredientMaster')->find($detailId);
        if (!$formulaDetail || !$formulaDetail->ingredientMaster) {
            return response()->json(['success' => false, 'message' => 'Bahan tidak ditemukan.'], 404);
        }

        $suppliers = collect();
        $ingTechs = IngredientsTechnical::with('supplier')
            ->where('ingredient_master_id', $formulaDetail->ingredient_master_id)
            ->get();
        $suppliers = $ingTechs->map(fn($t) => [
            'id' => $t->supplier_id,
            'text' => $t->supplier?->full_name ?? '-',
        ])->unique('id')->values();

        if ($suppliers->isEmpty()) {
            $suppliers = \App\Models\Supplier::orderBy('supplier_name')
                ->get()
                ->map(fn($s) => ['id' => $s->id, 'text' => $s->full_name]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'nama_bahan' => $formulaDetail->ingredientMaster->name,
                'qty_kebutuhan' => (float) ($payload['qty_kebutuhan'] ?? 0),
                'note_purchasing' => $payload['note_purchasing'] ?? '',
                'suppliers' => $suppliers,
            ],
        ]);
    }

    public function execute(Request $request, $action)
    {
        $request->validate([
            'supplier_id' => 'nullable|exists:m_supplier,id',
            'qty' => 'required|numeric|min:0.001',
            'required_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $action = ChatActionRequest::findOrFail($action);

        if ($action->status !== 'rejected') {
            return response()->json(['success' => false, 'message' => 'Action tidak dalam status ditolak.'], 422);
        }

        $payload = $action->payload;
        $detailId = $payload['detail_id'] ?? null;
        $checkId = $payload['check_id'] ?? null;

        if (!$detailId) {
            return response()->json(['success' => false, 'message' => 'detail_id tidak ditemukan.'], 422);
        }

        try {
            $formulaDetail = FormulaDetail::with('ingredientMaster')->findOrFail($detailId);
            $checkData = $checkId ? PpicMaterialCheck::with(['purchaseOrder', 'poItem.product.brand'])->find($checkId) : null;

            if (!$formulaDetail->ingredientMaster) {
                return response()->json(['success' => false, 'message' => 'Bahan baku tidak ditemukan.'], 404);
            }

            if ($checkData) {
                $detail = PpicMaterialCheckDetail::firstOrNew([
                    'check_id' => $checkData->id,
                    'formula_detail_id' => $formulaDetail->id,
                ]);
                if (!$detail->exists) {
                    $detail->fill([
                        'ingredient_master_id' => $formulaDetail->ingredient_master_id,
                        'original_ingredient_master_id' => $formulaDetail->ingredient_master_id,
                        'supplier_id' => $formulaDetail->supplier_id,
                        'percentage' => $formulaDetail->percentage,
                        'qty_kebutuhan' => $request->qty,
                        'selisih_kekurangan' => $request->qty,
                        'status_ketersediaan' => 'KURANG',
                    ])->save();
                }

                if ($detail->pr_item_id) {
                    return response()->json(['success' => false, 'message' => 'Bahan ini sudah diajukan.'], 422);
                }
            }

            $prodDisplay = $payload['prod_display'] ?? ($checkData?->poItem?->product?->name ?? '-');
            $poNumber = $payload['po_number'] ?? ($checkData?->purchaseOrder?->po_number ?? '-');

            $maxRetries = 5;
            $attempts = 0;
            $done = false;

            while (!$done && $attempts < $maxRetries) {
                $attempts++;
                try {
                    DB::transaction(function () use ($request, $formulaDetail, $detail, $checkData, &$prItem, &$prNumber, $prodDisplay) {
                        $prefix = 'PR/' . date('Y/m');
                        $last = PurchaseRequest::where('request_number', 'like', $prefix . '/%')
                            ->orderBy('id', 'desc')
                            ->lockForUpdate()
                            ->first();
                        $seq = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
                        $prNumber = $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                        $pr = PurchaseRequest::create([
                            'request_number' => $prNumber,
                            'request_date' => now()->toDateString(),
                            'requester_id' => Auth::id(),
                            'note' => $request->notes ?? 'Pengajuan dari Chat Action — Gudang tidak punya stok',
                            'stage' => 'purchasing',
                        ]);

                        $ingTechId = null;
                        if ($formulaDetail->ingredientMaster) {
                            $ingTech = $formulaDetail->ingredientMaster->technicalIngredients()
                                ->when($formulaDetail->supplier_id, fn($q) => $q->where('supplier_id', $formulaDetail->supplier_id))
                                ->first();
                            $ingTechId = $ingTech?->id ?? $formulaDetail->ingredient_master_id;
                        }

                        $prItem = $pr->items()->create([
                            'item_type'      => 'INGREDIENT',
                            'item_model'     => 'IngredientsTechnical',
                            'item_id'        => $ingTechId,
                            'item_name'      => $formulaDetail->ingredientMaster?->name ?? '-',
                            'supplier_id'    => $request->supplier_id,
                            'quantity'       => $request->qty,
                            'uom_id'         => 1,
                            'required_date'  => $request->required_date,
                            'note'           => $request->notes,
                            'warehouse_status' => 'Skipped',
                        ]);

                        if (isset($detail) && $checkData) {
                            $detail->update(['pr_item_id' => $prItem->id]);
                        }
                    });
                    $done = true;
                } catch (Exception $e) {
                    if ($attempts >= $maxRetries || !str_contains($e->getMessage(), 'Duplicate entry')) {
                        throw $e;
                    }
                    usleep(100000);
                }
            }

            if (!isset($prNumber)) {
                throw new Exception('Gagal membuat nomor PR setelah ' . $maxRetries . ' percobaan.');
            }

            $targetDivs = Division::whereIn('code_div', ['PUR', 'PRD', 'BLS'])->get();
            foreach ($targetDivs as $targetDiv) {
                Notification::create([
                    'title' => 'PR Baru dari Chat — Perlu Review Purchasing',
                    'message' => Auth::user()->name . ' mengajukan pembelian <strong>' . ($formulaDetail->ingredientMaster?->name ?? '-') . '</strong> untuk Produk ' . $prodDisplay . ' (PO: ' . $poNumber . ', No. PR: ' . $prNumber . ').',
                    'type' => 'info',
                    'redirect_url' => route('purchase-requests.index'),
                    'from_user_id' => Auth::id(),
                    'to_division_id' => $targetDiv->id,
                ]);
            }

            $action->update(['payload' => array_merge($action->payload ?? [], [
                'pr_submitted' => true,
                'pr_number' => $prNumber,
            ])]);

            return response()->json(['success' => true, 'message' => 'Purchase Request berhasil diajukan.', 'pr_number' => $prNumber]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }
}
