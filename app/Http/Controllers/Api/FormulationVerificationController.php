<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FormulationVerificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = PurchaseOrderItem::with([
                'purchaseOrder' => function($q) {
                    $q->select('id', 'po_number', 'po_date', 'customer_id', 'po_category', 'status_order_id', 'brand_id');
                },
                'purchaseOrder.customer' => function($q) {
                    $q->select('id', 'nama_customer', 'greeting');
                },
                'purchaseOrder.brand' => function($q) {
                    $q->select('id', 'brand_name');
                },
                'purchaseOrder.category' => function($q) {
                    $q->select('id', 'code', 'name');
                },
                'purchaseOrder.statusOrder' => function($q) {
                    $q->select('id', 'code', 'name');
                },
                'formula' => function($q) {
                    $q->select('id', 'formula_no', 'product_name');
                },
                'product' => function($q) {
                    $q->select('id', 'name');
                },
                'uom' => function($q) {
                    $q->select('id', 'symbol', 'name');
                },
                'statusVerifAttribute' => function($q) {
                    $q->select('id', 'code', 'name');
                }
            ])
            ->whereHas('purchaseOrder', function($q) {
                $q->whereHas('category', function($cat) {
                    $cat->where('code', 'FG');
                })
                ->whereHas('statusOrder', function($status) {
                    $status->where('code', '!=', 'DRAFT_PO');
                });
            })
            ->orderBy('id', 'desc');

            if ($request->has('status')) {
                if ($request->status === 'pending') {
                    $query->where(function($q) {
                        $q->whereNull('status_verif')
                          ->orWhere('status_verif', '');
                    });
                } else {
                    $query->where('status_verif', $request->status);
                }
            }

            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->whereHas('purchaseOrder', function($so) use ($search) {
                        $so->where('po_number', 'like', "%{$search}%");
                    })
                    ->orWhereHas('formula', function($f) use ($search) {
                        $f->where('formula_no', 'like', "%{$search}%")
                          ->orWhere('product_name', 'like', "%{$search}%");
                    })
                    ->orWhere('description', 'like', "%{$search}%");
                });
            }

            $items = $query->get();

            $data = $items->map(function ($item) {
                $formulaNo = $item->formula ? $item->formula->formula_no : null;
                $productName = null;

                if ($item->product) {
                    $productName = $item->product->name;
                } elseif ($item->formula && $item->formula->product_name) {
                    $productName = $item->formula->product_name . ' (RND)';
                } elseif ($item->description) {
                    $productName = $item->description;
                }

                return [
                    'id' => $item->id,
                    'po_number' => $item->purchaseOrder?->po_number,
                    'po_date' => $item->purchaseOrder?->getRawOriginal('po_date')
                        ? \Carbon\Carbon::parse($item->purchaseOrder->getRawOriginal('po_date'))->format('Y-m-d')
                        : null,
                    'customer' => $item->purchaseOrder?->customer?->only(['id', 'nama_customer', 'greeting']),
                    'brand' => $item->purchaseOrder?->brand?->only(['id', 'brand_name']),
                    'formula_no' => $formulaNo,
                    'product_name' => $productName,
                    'description' => $item->description,
                    'qty' => (float) $item->qty,
                    'netto' => $item->netto ? (float) $item->netto : null,
                    'uom' => $item->uom?->only(['id', 'symbol', 'name']),
                    'status_verif' => $item->status_verif,
                    'status_verif_label' => $item->statusVerifAttribute?->name,
                    'notes' => $item->notes,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Formulation verification items retrieved successfully',
                'data' => $data
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve formulation verification items',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $item = PurchaseOrderItem::with([
                'purchaseOrder.customer',
                'purchaseOrder.category',
                'purchaseOrder.statusOrder',
                'purchaseOrder.brand',
                'formula',
                'product',
                'uom',
                'statusVerifAttribute',
                'verificationLogs.oldFormula',
                'verificationLogs.newFormula',
                'verificationLogs.changedBy',
            ])->findOrFail($id);

            if (!$item->purchaseOrder->category || $item->purchaseOrder->category->code !== 'FG') {
                return response()->json([
                    'success' => false,
                    'message' => 'Item not found in FG category',
                ], 404);
            }

            $formulaNo = $item->formula ? $item->formula->formula_no : null;
            $productName = null;
            $fromRnd = false;

            if ($item->product) {
                $productName = $item->product->name;
            } elseif ($item->formula && $item->formula->product_name) {
                $productName = $item->formula->product_name;
                $fromRnd = true;
            } elseif ($item->description) {
                $productName = $item->description;
            }

            $brandName = null;
            if ($item->formula_id && $item->formula) {
                $bpomProduct = \DB::table('t_bpom_product')
                    ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
                    ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
                    ->where('t_bpom_product.formula_id', $item->formula_id)
                    ->select('m_brand.brand_name')
                    ->first();
                if ($bpomProduct) {
                    $brandName = $bpomProduct->brand_name;
                }
            }
            if (!$brandName && $item->purchaseOrder && $item->purchaseOrder->brand) {
                $brandName = $item->purchaseOrder->brand->brand_name;
            }

            $nettoFormatted = null;
            if ($item->netto) {
                $netto = floatval($item->netto);
                if ($netto == floor($netto)) {
                    $nettoFormatted = number_format($netto, 0, ',', '');
                } else {
                    $nettoFormatted = rtrim(rtrim(number_format($netto, 3, ',', ''), '0'), ',');
                }
            }

            $logs = $item->verificationLogs->map(function ($log) {
                $actionLabels = [
                    'attach' => 'Taut',
                    'change' => 'Ganti',
                    'remove' => 'Hapus',
                    'rollback' => 'Rollback',
                ];

                return [
                    'id' => $log->id,
                    'waktu' => $log->created_at->format('Y-m-d H:i:s'),
                    'action' => $log->action,
                    'action_label' => $actionLabels[$log->action] ?? $log->action,
                    'old_formula' => $log->oldFormula ? [
                        'id' => $log->oldFormula->id,
                        'formula_no' => $log->oldFormula->formula_no,
                        'product_name' => $log->oldFormula->product_name,
                    ] : null,
                    'new_formula' => $log->newFormula ? [
                        'id' => $log->newFormula->id,
                        'formula_no' => $log->newFormula->formula_no,
                        'product_name' => $log->newFormula->product_name,
                    ] : null,
                    'changed_by' => $log->changedBy ? $log->changedBy->name : null,
                ];
            });

            $data = [
                'id' => $item->id,
                'purchase_order' => [
                    'id' => $item->purchaseOrder->id,
                    'po_number' => $item->purchaseOrder->po_number,
                    'po_date' => $item->purchaseOrder->getRawOriginal('po_date')
                        ? \Carbon\Carbon::parse($item->purchaseOrder->getRawOriginal('po_date'))->format('Y-m-d')
                        : null,
                    'customer' => $item->purchaseOrder->customer?->only(['id', 'nama_customer', 'greeting']),
                    'category' => $item->purchaseOrder->category?->only(['id', 'code', 'name']),
                    'status' => $item->purchaseOrder->statusOrder?->only(['id', 'code', 'name']),
                    'brand' => $item->purchaseOrder->brand?->only(['id', 'brand_name']),
                ],
                'product' => [
                    'formula_no' => $formulaNo,
                    'product_name' => $productName,
                    'from_rnd' => $fromRnd,
                    'brand_name' => $brandName,
                    'description' => $item->description,
                    'qty' => (float) $item->qty,
                    'netto' => $nettoFormatted,
                    'netto_raw' => $item->netto ? (float) $item->netto : null,
                    'uom' => $item->uom?->only(['id', 'symbol', 'name']),
                ],
                'verification' => [
                    'status' => $item->status_verif,
                    'status_label' => $item->statusVerifAttribute?->name,
                    'notes' => $item->notes,
                ],
                'verification_logs' => $logs,
            ];

            return response()->json([
                'success' => true,
                'message' => 'Formulation verification detail retrieved successfully',
                'data' => $data
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Item not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
