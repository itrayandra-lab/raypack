<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PurchaseOrderController extends Controller
{
    /**
     * Display a listing of purchase orders with relations
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = PurchaseOrder::with([
                'customer:id,nama_customer,greeting,address,phone',
                'brand:id,brand_name',
                'supplier:id,supplier_name,address,phone,email',
                'poSource:id,nama,code',
                'category:id,code,name',
                'statusOrder:id,code,name',
                'poType:id,code,name',
                'currency:id,name',
                'creator:id,name,email',
                'items' => function($query) {
                    $query->with([
                        'product:id,name,no_bpom,brand_id',
                        'product.brand:id,brand_name',
                        'formula:id,formula_no,product_name,customer_id',
                        'formula.customer:id,nama_customer,greeting',
                        'uom:id,symbol,name'
                    ]);
                }
            ]);

            // Filter by type
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            // Filter by customer
            if ($request->has('customer_id')) {
                $query->where('customer_id', $request->customer_id);
            }

            // Filter by category
            if ($request->has('category')) {
                $query->whereHas('category', function($q) use ($request) {
                    $q->where('code', $request->category);
                });
            }

            // Filter by status
            if ($request->has('status')) {
                $query->whereHas('statusOrder', function($q) use ($request) {
                    $q->where('code', $request->status);
                });
            }

            // Search
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('po_number', 'like', "%{$search}%")
                      ->orWhereHas('customer', function($customer) use ($search) {
                          $customer->where('nama_customer', 'like', "%{$search}%");
                      });
                });
            }

            // Pagination
            // $perPage = $request->get('per_page', 15);
            $purchaseOrders = $query->orderBy('created_at', 'desc')->get();

            $purchaseOrders->transform(function ($po) {
                $po->po_date = $po->getRawOriginal('po_date') 
                    ? \Carbon\Carbon::parse($po->getRawOriginal('po_date'))->format('Y-m-d')
                    : null;
                return $po;
            });

            return response()->json([
                'success' => true,
                'message' => 'Purchase orders retrieved successfully',
                'data' => $purchaseOrders
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve purchase orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified purchase order with full relations
     */
    public function show($id): JsonResponse
    {
        try {
            $purchaseOrder = PurchaseOrder::with([
                'customer:id,nama_customer,greeting,address,phone',
                'brand:id,brand_name,brand_code',
                'supplier:id,supplier_name,address,phone,email,contact_person',
                'poSource:id,nama,code,address,phone,email',
                'category:id,code,name,description',
                'statusOrder:id,code,name,description',
                'poType:id,code,name,description',
                'currency:id,name',
                'creator:id,name,email',
                'items' => function($query) {
                    $query->with([
                        'product:id,name,no_bpom,status,brand_id',
                        'product.brand:id,brand_name',
                        'formula' => function($q) {
                            $q->with([
                                'customer:id,nama_customer,greeting',
                                'sampleRequest:id,no_request,created_at,status',
                                'specification' => function($spec) {
                                    $spec->select([
                                        'id', 'formula_id', 'dev_rnd_date', 'color', 'form_types', 
                                        'odor', 'homogeneity', 'ph_standard', 'ph_result', 
                                        'viscosity_standard_rotor', 'viscosity_result_rotor', 
                                        'revs_standard', 'revs_result', 'angle_standard', 
                                        'angle_result', 'range_standard', 'range_result', 
                                        'density_standard', 'density_result', 'status', 'note',
                                        'packaging_type_id'
                                    ]);
                                },
                                'procedures:id,formula_id,phase,description',
                                'bpomProducts' => function($bpom) {
                                    $bpom->with([
                                        'bpom.brand:id,brand_name',
                                        'nettos.uom:id,symbol,name',
                                        'packagingTypes:id,package_name'
                                    ]);
                                }
                            ]);
                        },
                        'uom:id,symbol,name',
                        'statusNotifAttribute:id,code,name'
                    ]);
                }
            ])->findOrFail($id);

            // --- Logic Transformasi Produk ---
            $purchaseOrder->items->transform(function ($item) {
                if (is_null($item->product)) {
                    // Jika produk null, buat object dummy yang berisi nama dari description
                    $item->product = [
                        'id' => null,
                        'name' => $item->description, // "skinesis" masuk ke sini
                        'no_bpom' => $item->na_number,
                        'status' => null,
                        'brand_id' => null
                    ];
                }
                return $item;
            });
            // ---------------------------------

            // Format po_date sebagai string tanpa konversi timezone
            $purchaseOrder->po_date = $purchaseOrder->getRawOriginal('po_date')
                ? \Carbon\Carbon::parse($purchaseOrder->getRawOriginal('po_date'))->format('Y-m-d')
                : null;

            return response()->json([
                'success' => true,
                'message' => 'Purchase order retrieved successfully',
                'data' => $purchaseOrder
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Purchase order not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get purchase order items with relations
     */
    public function items($id): JsonResponse
    {
        try {
            $items = PurchaseOrderItem::where('purchase_orders_id', $id)
                ->with([
                    'product:id,name,no_bpom,status,brand_id',
                    'product.brand:id,brand_name',
                    'formula' => function($q) {
                        $q->with([
                            'customer:id,nama_customer,greeting',
                            'sampleRequest:id,no_request,created_at,status',
                            'specification' => function($spec) {
                                // Sesuai CREATE TABLE t_formula_specification
                                $spec->select([
                                    'id', 'formula_id', 'dev_rnd_date', 'color', 'form_types', 
                                    'odor', 'homogeneity', 'ph_standard', 'ph_result', 
                                    'viscosity_standard_rotor', 'viscosity_result_rotor', 
                                    'revs_standard', 'revs_result', 'angle_standard', 
                                    'angle_result', 'range_standard', 'range_result', 
                                    'density_standard', 'density_result', 'status', 'note',
                                    'packaging_type_id'
                                ]);
                            },
                            // Details dihapus sesuai instruksi sebelumnya, hanya menyisakan prosedur jika perlu
                            'procedures:id,formula_id,phase,description',
                            'bpomProducts' => function($bpom) {
                                $bpom->with([
                                    'bpom.brand:id,brand_name',
                                    'nettos.uom:id,symbol,name',
                                    'packagingTypes:id,package_name'
                                ]);
                            }
                        ]);
                    },
                    'uom:id,symbol,name',
                    'statusNotifAttribute:id,code,name',
                    'statusVerifAttribute:id,code,name'
                ])
                ->get();

            // Transformasi untuk menangani produk kosong (null)
            $items->transform(function ($item) {
                if (is_null($item->product)) {
                    $item->product = [
                        'id' => null,
                        'name' => $item->description, // Deskripsi masuk ke nama produk
                        'no_bpom' => $item->na_number,
                        'status' => null,
                        'brand_id' => null
                    ];
                }
                return $item;
            });

            return response()->json([
                'success' => true,
                'message' => 'Purchase order items retrieved successfully',
                'data' => $items
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve purchase order items',
                'error' => $e->getMessage()
            ], 500);
        }
    }

}