<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Production;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductionController extends Controller
{
    /**
     * Display a listing of productions with batch items and PO items
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Production::with($this->relations());

            // Filter by status (batch item status)
            if ($request->has('status') && $request->status !== '') {
                $query->whereHas('items', function ($q) use ($request) {
                    $q->where('status', $request->status);
                });
            }

            // Filter by production_no
            if ($request->has('production_no')) {
                $query->where('production_no', 'like', "%{$request->production_no}%");
            }

            // Filter by batch_no
            if ($request->has('batch_no')) {
                $query->whereHas('items', function ($q) use ($request) {
                    $q->where('batch_no', 'like', "%{$request->batch_no}%");
                });
            }

            // Filter by PO number
            if ($request->has('po_number')) {
                $query->whereHas('poItems.purchaseOrder', function ($q) use ($request) {
                    $q->where('po_number', 'like', "%{$request->po_number}%");
                });
            }

            // Filter by product_id
            if ($request->has('product_id')) {
                $query->where('product_id', $request->product_id);
            }

            // Search
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('production_no', 'like', "%{$search}%")
                      ->orWhereHas('items', function ($items) use ($search) {
                          $items->where('batch_no', 'like', "%{$search}%");
                      })
                      ->orWhereHas('poItems.purchaseOrder', function ($po) use ($search) {
                          $po->where('po_number', 'like', "%{$search}%");
                      })
                      ->orWhereHas('product', function ($p) use ($search) {
                          $p->where('name', 'like', "%{$search}%");
                      });
                });
            }

            $perPage = (int) $request->get('per_page', 30);
            if ($perPage < 1) {
                $perPage = 30;
            }

            $productions = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();

            return response()->json([
                'success' => true,
                'message' => 'Productions retrieved successfully',
                'data' => $productions->map(fn ($p) => $this->mapProduction($p))->all(),
                'pagination' => [
                    'current_page' => $productions->currentPage(),
                    'per_page' => $productions->perPage(),
                    'total' => $productions->total(),
                    'last_page' => $productions->lastPage(),
                    'from' => $productions->firstItem(),
                    'to' => $productions->lastItem(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve productions',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified production
     */
    public function show($id): JsonResponse
    {
        try {
            $production = Production::with($this->relations())->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Production retrieved successfully',
                'data' => $this->mapProduction($production),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Production not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    protected function relations(): array
    {
        return [
            'product:id,name,no_bpom,brand_id',
            'product.brand:id,brand_name',
            'formula:id,formula_no,product_name',
            'uom:id,symbol,name',
            'machine:id,machine_name,code_mc',
            'creator:id,name,email',
            'poItems' => function ($q) {
                $q->with([
                    'purchaseOrder:id,po_number,po_date,status_order_id',
                    'purchaseOrder.statusOrder:id,code,name',
                    'poItem:id,product_id,qty',
                    'poItem.product:id,name,brand_id',
                    'poItem.product.brand:id,brand_name',
                    'check:id,formula_id,netto_produk,uom_id',
                    'check.formula:id,formula_no,product_name',
                    'check.uom:id,symbol,name',
                ]);
            },
            'items' => function ($q) {
                $q->with([
                    'uom:id,symbol,name',
                    'machine:id,machine_name,code_mc',
                    'penimbangan:id,status,status_qc',
                    'mixing:id,status',
                    'filling:id,status',
                ]);
            },
        ];
    }

    protected function mapProduction(Production $p): array
    {
        return [
            'id' => $p->id,
            'production_no' => $p->production_no,
            'product' => [
                'name' => $p->product?->name,
                'brand' => $p->product?->brand?->brand_name,
                'no_bpom' => $p->product?->no_bpom,
            ],
            'formula' => $p->formula?->formula_no,
            'netto' => (float) $p->netto,
            'uom' => $p->uom?->symbol,
            'qty_po' => (float) $p->qty_po,
            'qty_production' => (float) $p->qty_production,
            'total_production' => (float) $p->total_production,
            'total_lot' => (float) $p->total_lot,
            'machine' => $p->machine?->machine_name,
            'notes' => $p->notes,
            'creator' => $p->creator?->name,
            'created_at' => $this->formatDate($p->created_at, 'Y-m-d H:i:s'),
            'po' => $p->poItems->map(fn ($pi) => [
                'po_number' => $pi->purchaseOrder?->po_number,
                'po_date' => $this->formatDate($pi->purchaseOrder?->po_date),
                'po_status' => $pi->purchaseOrder?->statusOrder?->name,
                'qty' => (float) $pi->qty,
                'product' => [
                    'name' => $pi->poItem?->product?->name,
                    'brand' => $pi->poItem?->product?->brand?->brand_name,
                ],
                'formula' => $pi->check?->formula?->formula_no,
                'netto_produk' => $pi->check?->netto_produk !== null ? (float) $pi->check->netto_produk : null,
                'uom' => $pi->check?->uom?->symbol,
            ])->all(),
            'batch' => $p->items->map(fn ($i) => [
                'batch_no' => $i->batch_no,
                'lot_total' => (int) $i->lot_total,
                'qty' => (float) $i->qty,
                'qty_produced' => (float) $i->qty_produced,
                'qty_rejected' => (float) $i->qty_rejected,
                'uom' => $i->uom?->symbol,
                'production_date' => $this->formatDate($i->production_date),
                'expired_date' => $this->formatDate($i->expired_date),
                'machine' => $i->machine?->machine_name,
                'status' => $i->status,
                'penimbangan' => $i->penimbangan?->status,
                'mixing' => $i->mixing?->status,
                'filling' => $i->filling?->status,
                'notes' => $i->notes,
            ])->all(),
        ];
    }

    protected function formatDate($value, string $format = 'Y-m-d'): ?string
    {
        if (empty($value)) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format($format);
        }

        try {
            return \Carbon\Carbon::parse($value)->format($format);
        } catch (\Exception $e) {
            return null;
        }
    }
}
