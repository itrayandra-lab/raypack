<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class FormulationVerificationController extends Controller
{
    public const SUPPLIER_LCA_ID = 9;
    public const SUPPLIER_DIA_ID = 10;

    /**
     * Kategori supplier berdasarkan id (paralel dengan filter material-check).
     */
    private function supplierCategory(?int $supplierId): ?string
    {
        if ($supplierId === null) {
            return null;
        }
        return match ($supplierId) {
            self::SUPPLIER_LCA_ID => 'LCA',
            self::SUPPLIER_DIA_ID => 'DIA',
            default               => 'LAINNYA',
        };
    }

    /**
     * Nama produk prioritas: tabel produk -> formula (RND) -> description.
     */
    private function productNameOf(?PurchaseOrderItem $item): array
    {
        if ($item->product) {
            return ['name' => $item->product->name, 'source' => 'product'];
        }
        if ($item->formula && $item->formula->product_name) {
            return ['name' => $item->formula->product_name, 'source' => 'formula'];
        }
        return ['name' => $item->description, 'source' => 'description'];
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'VERIFIED_FORM' => 'Terverifikasi',
            'PENDING_FORM'  => 'Tertunda',
            'CANCELED_FORM' => 'Dibatalkan',
            default         => $status,
        };
    }

    private function baseQuery()
    {
        return PurchaseOrderItem::with([
                'purchaseOrder' => function ($q) {
                    $q->select('id', 'po_number', 'po_date', 'customer_id', 'po_category', 'status_order_id', 'brand_id', 'supplier_id');
                },
                'purchaseOrder.customer' => function ($q) {
                    $q->select('id', 'nama_customer', 'greeting');
                },
                'purchaseOrder.brand' => function ($q) {
                    $q->select('id', 'brand_name');
                },
                'purchaseOrder.supplier' => function ($q) {
                    $q->select('id', 'supplier_name', 'supplier_code', 'prefix');
                },
                'purchaseOrder.category' => function ($q) {
                    $q->select('id', 'code', 'name');
                },
                'purchaseOrder.statusOrder' => function ($q) {
                    $q->select('id', 'code', 'name');
                },
                'formula' => function ($q) {
                    $q->select('id', 'formula_no', 'product_name');
                },
                'product' => function ($q) {
                    $q->select('id', 'name');
                },
                'uom' => function ($q) {
                    $q->select('id', 'symbol', 'name');
                },
                'statusVerifAttribute' => function ($q) {
                    $q->select('id', 'code', 'name');
                }
            ])
            ->whereHas('purchaseOrder', function ($q) {
                $q->whereHas('category', function ($cat) {
                    $cat->where('code', 'FG');
                })
                ->whereHas('statusOrder', function ($status) {
                    $status->where('code', '!=', 'DRAFT_PO');
                });
            });
    }

    private function mapItem(PurchaseOrderItem $item): array
    {
        $product   = $this->productNameOf($item);
        $supplier  = $item->purchaseOrder?->supplier;
        $netto     = $item->netto !== null ? (float) $item->netto : null;

        return [
            'id' => $item->id,

            // Informasi Purchase Order
            'po_number'     => $item->purchaseOrder?->po_number,
            'po_date'       => $item->purchaseOrder?->po_date
                ? $item->purchaseOrder->po_date->format('Y-m-d')
                : null,
            'customer'      => $item->purchaseOrder?->customer
                ? [
                    'id'   => $item->purchaseOrder->customer->id,
                    'name' => $item->purchaseOrder->customer->full_name,
                ]
                : null,
            'brand'         => $item->purchaseOrder?->brand
                ? [
                    'id'   => $item->purchaseOrder->brand->id,
                    'name' => $item->purchaseOrder->brand->brand_name,
                ]
                : null,
            'supplier'      => $supplier
                ? [
                    'id'       => $supplier->id,
                    'name'     => $supplier->full_name,
                    'code'     => $supplier->supplier_code,
                    'category' => $this->supplierCategory($supplier->id),
                ]
                : null,

            // Informasi Formula & Produk
            'formula_id'    => $item->formula_id,
            'formula_no'    => $item->formula ? $item->formula->formula_no : null,
            'product_id'    => $item->product_id,
            'product_name'  => $product['name'],
            'product_source'=> $product['source'],
            'description'   => $item->description,
            'qty'           => (float) $item->qty,
            'netto'         => $netto,
            'uom'           => $item->uom ? [
                'id'     => $item->uom->id,
                'symbol' => $item->uom->symbol,
                'name'   => $item->uom->name,
            ] : null,

            // Status Verifikasi, Keterangan, Scale Up
            'status_verif'  => $item->status_verif,
            'status_label'  => $item->status_verif ? $this->statusLabel($item->status_verif) : 'Tertunda',
            'notes'         => $item->notes,
            'is_scaleup'    => (bool) $item->is_scaleup,
        ];
    }

    /**
     * GET /api/formulation-verifications
     *
     * Query params:
     * - status      : verified (default) | pending | canceled | all
     * - supplier    : all (default) | lca | dia | lainnya
     * - search      : cari bersamaan di PO, tanggal, customer, brand, supplier, formula, produk, keterangan
     * - page        : halaman (default 1)
     * - per_page    : jumlah per halaman (default 50, maks 100)
     *
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = $this->baseQuery();

            // Filter status — default hanya formula yang sudah terverifikasi
            $status = $request->get('status', 'verified');
            if ($status !== 'all') {
                if ($status === 'pending') {
                    $query->where(function ($q) {
                        $q->whereNull('status_verif')->orWhere('status_verif', '');
                    });
                } elseif ($status === 'canceled') {
                    $query->where('status_verif', 'CANCELED_FORM');
                } elseif ($status === 'verified') {
                    $query->where('status_verif', 'VERIFIED_FORM');
                } else {
                    $query->where('status_verif', $status);
                }
            }

            // Filter supplier (LCA / DIA / LAINNYA)
            $supplierFilter = $request->get('supplier');
            if ($supplierFilter && $supplierFilter !== 'all') {
                if ($supplierFilter === 'lca') {
                    $query->whereHas('purchaseOrder', fn ($q) => $q->where('supplier_id', self::SUPPLIER_LCA_ID));
                } elseif ($supplierFilter === 'dia') {
                    $query->whereHas('purchaseOrder', fn ($q) => $q->where('supplier_id', self::SUPPLIER_DIA_ID));
                } elseif ($supplierFilter === 'lainnya') {
                    $query->whereHas('purchaseOrder', fn ($q) => $q->whereNotIn('supplier_id', [self::SUPPLIER_LCA_ID, self::SUPPLIER_DIA_ID]));
                }
            }

            // Search global — semua kolom dicari sekaligus
            if ($request->filled('search')) {
                $s = $request->search;
                $query->where(function ($q) use ($s) {
                    $q->where('t_purchase_orders_items.description', 'like', "%{$s}%")
                      ->orWhere('t_purchase_orders_items.notes', 'like', "%{$s}%")
                      ->orWhereHas('purchaseOrder', function ($po) use ($s) {
                          $po->where('po_number', 'like', "%{$s}%")
                             ->orWhere('po_date', 'like', "%{$s}%");
                      })
                      ->orWhereHas('purchaseOrder.customer', function ($cust) use ($s) {
                          $cust->where('nama_customer', 'like', "%{$s}%")
                               ->orWhere('greeting', 'like', "%{$s}%");
                      })
                      ->orWhereHas('purchaseOrder.brand', function ($br) use ($s) {
                          $br->where('brand_name', 'like', "%{$s}%");
                      })
                      ->orWhereHas('purchaseOrder.supplier', function ($sup) use ($s) {
                          $sup->where('supplier_name', 'like', "%{$s}%")
                              ->orWhere('supplier_code', 'like', "%{$s}%");
                      })
                      ->orWhereHas('formula', function ($f) use ($s) {
                          $f->where('formula_no', 'like', "%{$s}%")
                            ->orWhere('product_name', 'like', "%{$s}%");
                      })
                      ->orWhereHas('product', function ($p) use ($s) {
                          $p->where('name', 'like', "%{$s}%");
                      });
                });
            }

            // Sort default: yang terbaru
            $query->orderByDesc('t_purchase_orders_items.id');

            $perPage = min(max((int) $request->get('per_page', 50), 1), 100);
            $paginator = $query->paginate($perPage)->withQueryString();
            $paginator->getCollection()->transform(fn ($item) => $this->mapItem($item));

            return response()->json([
                'success' => true,
                'message' => 'Formulation verification items retrieved successfully',
                'data'    => $paginator,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve formulation verification items',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/formulation-verifications/{id} — detail item PO
     */
    public function show($id): JsonResponse
    {
        try {
            $item = PurchaseOrderItem::with([
                'purchaseOrder.customer',
                'purchaseOrder.category',
                'purchaseOrder.statusOrder',
                'purchaseOrder.brand',
                'purchaseOrder.supplier',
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

            $product  = $this->productNameOf($item);
            $supplier = $item->purchaseOrder->supplier;

            $brandName = null;
            if ($item->formula_id && $item->formula) {
                $bpomBrand = DB::table('t_bpom_product')
                    ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
                    ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
                    ->where('t_bpom_product.formula_id', $item->formula_id)
                    ->select('m_brand.brand_name')
                    ->first();
                if ($bpomBrand) {
                    $brandName = $bpomBrand->brand_name;
                }
            }
            if (!$brandName && $item->purchaseOrder->brand) {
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
                    'attach'   => 'Taut',
                    'change'   => 'Ganti',
                    'remove'   => 'Hapus',
                    'rollback' => 'Rollback',
                ];

                return [
                    'id'           => $log->id,
                    'waktu'        => $log->created_at->format('Y-m-d H:i:s'),
                    'action'       => $log->action,
                    'action_label' => $actionLabels[$log->action] ?? $log->action,
                    'old_formula'  => $log->oldFormula ? [
                        'id'           => $log->oldFormula->id,
                        'formula_no'   => $log->oldFormula->formula_no,
                        'product_name' => $log->oldFormula->product_name,
                    ] : null,
                    'new_formula'  => $log->newFormula ? [
                        'id'           => $log->newFormula->id,
                        'formula_no'   => $log->newFormula->formula_no,
                        'product_name' => $log->newFormula->product_name,
                    ] : null,
                    'changed_by'   => $log->changedBy ? $log->changedBy->name : null,
                ];
            });

            $data = [
                'id' => $item->id,
                'purchase_order' => [
                    'id'       => $item->purchaseOrder->id,
                    'po_number'=> $item->purchaseOrder->po_number,
                    'po_date'  => $item->purchaseOrder->po_date
                        ? $item->purchaseOrder->po_date->format('Y-m-d')
                        : null,
                    'customer' => $item->purchaseOrder->customer
                        ? [
                            'id'   => $item->purchaseOrder->customer->id,
                            'name' => $item->purchaseOrder->customer->full_name,
                        ]
                        : null,
                    'category' => $item->purchaseOrder->category?->only(['id', 'code', 'name']),
                    'status'   => $item->purchaseOrder->statusOrder?->only(['id', 'code', 'name']),
                    'brand'    => $item->purchaseOrder->brand
                        ? [
                            'id'   => $item->purchaseOrder->brand->id,
                            'name' => $item->purchaseOrder->brand->brand_name,
                        ]
                        : null,
                    'supplier' => $supplier
                        ? [
                            'id'       => $supplier->id,
                            'name'     => $supplier->full_name,
                            'code'     => $supplier->supplier_code,
                            'category' => $this->supplierCategory($supplier->id),
                        ]
                        : null,
                ],
                'product' => [
                    'formula_id'   => $item->formula_id,
                    'formula_no'   => $item->formula ? $item->formula->formula_no : null,
                    'product_id'   => $item->product_id,
                    'product_name' => $product['name'],
                    'product_source' => $product['source'],
                    'from_rnd'     => $product['source'] === 'formula',
                    'brand_name'   => $brandName,
                    'description'  => $item->description,
                    'qty'          => (float) $item->qty,
                    'netto'        => $nettoFormatted,
                    'netto_raw'    => $item->netto !== null ? (float) $item->netto : null,
                    'uom'          => $item->uom
                        ? [
                            'id'     => $item->uom->id,
                            'symbol' => $item->uom->symbol,
                            'name'   => $item->uom->name,
                        ]
                        : null,
                ],
                'verification' => [
                    'status'       => $item->status_verif,
                    'status_label' => $item->status_verif ? $this->statusLabel($item->status_verif) : 'Tertunda',
                    'notes'        => $item->notes,
                    'is_scaleup'   => (bool) $item->is_scaleup,
                ],
                'verification_logs' => $logs,
            ];

            return response()->json([
                'success' => true,
                'message' => 'Formulation verification detail retrieved successfully',
                'data'    => $data,
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Item not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}