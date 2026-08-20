<?php

namespace App\Http\Controllers\Admin\Registration;

use App\Http\Controllers\Controller;
use App\Models\BpomProduct;
use App\Models\Company;
use App\Models\LegalHistory;
use App\Models\Product;
use App\Models\ProductApproval;
use App\Models\ProductHistory;
use App\Models\Notification;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class TrackingNotificationController extends Controller
{
   
    public function index(Request $request)
    {
        if ($request->ajax()) {
            if ($request->has('get_counts')) {
                return response()->json($this->getStatusCounts());
            }

            $query = PurchaseOrderItem::query()
            ->select('t_purchase_orders_items.*')
            ->with([
                'purchaseOrder' => function($q) {
                    $q->select('id', 'po_number', 'po_date', 'customer_id', 'po_category', 'status_order_id', 'brand_id');
                },
                'purchaseOrder.customer' => function($q) {
                    $q->select('id', 'nama_customer', 'greeting');
                },
                'purchaseOrder.category' => function($q) {
                    $q->select('id', 'code', 'name');
                },
                'purchaseOrder.statusOrder' => function($q) {
                    $q->select('id', 'code', 'name');
                },
                'purchaseOrder.brand' => function($q) {
                    $q->select('id', 'brand_name');
                },
                'formula' => function($q) {
                    $q->select('id', 'formula_no', 'product_name');
                },
                'product' => function($q) {
                    $q->select('id', 'name', 'status', 'no_bpom');
                },
                'product.brand' => function($q) {
                    $q->select('id', 'brand_name');
                },
                'statusNotifAttribute' => function($q) {
                    $q->select('id', 'code', 'name');
                }
            ])
            ->whereHas('purchaseOrder', function($q) {
                $q->whereHas('category', function($cat) {
                    $cat->whereIn('code', ['LEGAL', 'HKI', 'ADMIN', 'UJI', 'HALAL', 'REG']);
                })
                ->whereHas('statusOrder', function($status) {
                    $status->where('code', '!=', 'DRAFT_PO');
                });
            })
            ->orderBy('t_purchase_orders_items.id', 'desc');

            if ($request->has('status') && $request->status !== 'all') {
                if ($request->status === 'pending') {
                    $query->where(function($q) {
                        $q->whereNull('status_notif')
                          ->orWhere('status_notif', '');
                    });
                } else {
                    $query->where('status_notif', $request->status);
                }
            }

            if ($request->has('category') && $request->category !== 'all') {
                $query->whereHas('purchaseOrder.category', function($q) use ($request) {
                    $q->where('code', $request->category);
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($request->has('search') && $request->search['value'] != '') {
                        $searchValue = $request->search['value'];
                        
                        $query->where(function($q) use ($searchValue) {
                            $q->whereHas('purchaseOrder', function($so) use ($searchValue) {
                                $so->where('po_number', 'like', "%{$searchValue}%")
                                   ->orWhere('po_date', 'like', "%{$searchValue}%");
                            })
                            ->orWhereHas('purchaseOrder.customer', function($cust) use ($searchValue) {
                                $cust->where('nama_customer', 'like', "%{$searchValue}%")
                                     ->orWhere('greeting', 'like', "%{$searchValue}%");
                            })
                            ->orWhereHas('formula', function($formula) use ($searchValue) {
                                $formula->where('formula_no', 'like', "%{$searchValue}%")
                                        ->orWhere('product_name', 'like', "%{$searchValue}%");
                            })
                            ->orWhere('description', 'like', "%{$searchValue}%");
                        });
                    }
                })
                ->addColumn('formula_info', function($row) {
                    $formulaNo = '-';
                    $productName = '-';
                    $brandName = '';
                    $fullBpomName = '';
                    
                    if ($row->formula_id && $row->formula) {
                        $formulaNo = $row->formula->formula_no;
                        
                        $bpomProduct = DB::table('t_bpom_product')
                            ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
                            ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
                            ->where('t_bpom_product.formula_id', $row->formula_id)
                            ->select('t_bpom_product.product_name', 'm_brand.brand_name')
                            ->first();
                        
                        if ($bpomProduct) {
                            $brandName = $bpomProduct->brand_name;
                            $fullBpomName = $brandName . ' ' . $bpomProduct->product_name;
                        }
                    }
                    
                    // Fallback to SO brand if available
                    if (!$brandName && $row->purchaseOrder && $row->purchaseOrder->brand) {
                        $brandName = $row->purchaseOrder->brand->brand_name;
                    }
                    
                    // Product Name dari PO item: product_id > description, both = Desc - Product
                    if ($row->product_id && $row->product) {
                        $prodDisplay = $row->product->name ?? '-';
                        if ($row->product->brand) {
                            $prodDisplay = strtoupper($row->product->brand->brand_name) . ' ' . $prodDisplay;
                        }
                        if ($row->description) {
                            $productName = $row->description . ' - ' . $prodDisplay;
                        } else {
                            $productName = $prodDisplay;
                        }
                    } elseif ($row->description) {
                        $productName = $row->description;
                    }
                    
                    $html = '<div style="line-height: 1.8;">';
                    $html .= '<strong class="text-primary">' . $formulaNo . '</strong><br>';
                    $html .= '<small>' . $productName . '</small>';
                    
                    if ($brandName) {
                        $html .= '<br><small class="text-muted"><i class="fa fa-tag"></i> Brand: ' . $brandName . '</small>';
                    }
                    
                    if ($fullBpomName) {
                        $noNa = $row->product && $row->product->no_bpom ? ' | ' . $row->product->no_bpom : '';
                        $html .= '<br><small class="text-success"><i class="fa fa-file-text-o"></i> Penamaan BPOM : ' . $fullBpomName . $noNa . ' <i class="fa fa-check" style="color:#27ae60;"></i></small>';
                    } else {
                        $html .= '<br><small class="text-danger"><i class="fa fa-exclamation-circle"></i> Penamaan BPOM : Belum ada data penamaan</small>';
                    }
                    
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('category_info', function($row) {
                    $cat = $row->purchaseOrder?->category;
                    if (!$cat) return '-';
                    $colors = [
                        'LEGAL' => 'info',
                        'HKI'   => 'success',
                        'ADMIN' => 'warning',
                        'UJI'   => 'primary',
                        'HALAL' => 'success',
                        'REG'   => 'default',
                    ];
                    $color = $colors[$cat->code] ?? 'default';
                    return '<span class="label label-' . $color . '">' . $cat->code . '</span>';
                })
                ->addColumn('status_info', function($row) {
                    $html = '';
                    
                    if (empty($row->status_notif)) {
                        $html .= '<span class="badge badge-warning">Belum Diproses</span>';
                    } else {
                        $statusName = $row->status_notif;
                        $statusCode = $row->status_notif;
                        
                        if ($row->statusNotifAttribute) {
                            $statusCode = $row->statusNotifAttribute->code;
                        }

                        // Label bahasa Indonesia
                        $labelMap = [
                            'SUBMITTED_REG'     => 'Proses Notif',
                            'APPROVED_REG'      => 'Diterima',
                            'REJECTED_REG'      => 'Ditolak',
                            'REFORMULATION_REG' => 'Reformulasi',
                            'INCINAME_REG'      => 'Inciname',
                            'PENDING_REG'       => 'Menunggu',
                        ];
                        $statusName = $labelMap[$statusCode] ?? $statusCode;
                        
                        $badgeClass = 'badge-secondary';
                        switch($statusCode) {
                            case 'SUBMITTED_REG':
                                $badgeClass = 'badge-info';
                                break;
                            case 'APPROVED_REG':
                                $badgeClass = 'badge-success';
                                break;
                            case 'REJECTED_REG':
                                $badgeClass = 'badge-danger';
                                break;
                            case 'REFORMULATION_REG':
                                $badgeClass = 'badge-warning';
                                break;
                            case 'INCINAME_REG':
                                $badgeClass = 'badge-primary';
                                break;
                            case 'PENDING_REG':
                                $badgeClass = 'badge-default';
                                break;
                        }
                        
                        $html .= '<span class="badge ' . $badgeClass . '">' . $statusName . '</span>';
                    }
                    
                    return $html;
                })
                ->addColumn('action', function($row) {
                    $html = '<a href="' . route('registration.tracking-notification.show', $row->id) . '" class="btn btn-primary btn-xs">
                                <i class="fa fa-eye"></i> Detail
                              </a>';
                    
                    return $html;
                })
                ->rawColumns(['formula_info', 'category_info', 'status_info', 'action'])
                ->make(true);
        }

        $statusCounts = $this->getStatusCounts();
        $totalCount = $statusCounts['pending'] + $statusCounts['submitted'] + $statusCounts['approved'] + $statusCounts['rejected'] + $statusCounts['reformulation'] + $statusCounts['inciname'] + $statusCounts['pending_reg'];
        
        $page = 'Tracking/Notif';
        return view('pages.admin.registration.tracking_notification.index', compact('page', 'statusCounts', 'totalCount'));
    }

    public function getStatusCounts()
    {
        $items = PurchaseOrderItem::whereHas('purchaseOrder', function($q) {
            $q->whereHas('category', function($cat) {
                $cat->whereIn('code', ['LEGAL', 'HKI', 'ADMIN', 'UJI', 'HALAL', 'REG']);
            })
            ->whereHas('statusOrder', function($status) {
                $status->where('code', '!=', 'DRAFT_PO');
            });
        });
        
        return [
            'pending' => (clone $items)->where(function($q) {
                $q->whereNull('status_notif')->orWhere('status_notif', '');
            })->count(),
            'submitted' => (clone $items)->where('status_notif', 'SUBMITTED_REG')->count(),
            'approved' => (clone $items)->where('status_notif', 'APPROVED_REG')->count(),
            'rejected' => (clone $items)->where('status_notif', 'REJECTED_REG')->count(),
            'reformulation' => (clone $items)->where('status_notif', 'REFORMULATION_REG')->count(),
            'inciname' => (clone $items)->where('status_notif', 'INCINAME_REG')->count(),
            'pending_reg' => (clone $items)->where('status_notif', 'PENDING_REG')->count(),
        ];
    }



    public function updateStatus(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:t_purchase_orders_items,id',
            'status_notif' => 'required|string'
        ]);

        $item = PurchaseOrderItem::findOrFail($request->item_id);
        $item->status_notif = $request->status_notif;
        $item->save();

        return response()->json([
            'success' => true,
            'message' => 'Status berhasil diupdate'
        ]);
    }

    public function show($id)
    {
    $item = PurchaseOrderItem::with([
        'purchaseOrder.customer',
        'purchaseOrder.brand',
        'purchaseOrder.category',
        'purchaseOrder.statusOrder',
        'formula',
        'formula.specification',
        'product.brand',
        'product.formulation',
        'statusNotifAttribute'
    ])->findOrFail($id);

        if (!$item->purchaseOrder->category || !in_array($item->purchaseOrder->category->code, ['LEGAL', 'HKI', 'ADMIN', 'UJI', 'HALAL', 'REG'])) {
            abort(404, 'Item not found in registration category');
        }

        $bpomData = null;
        if ($item->formula_id && $item->formula) {
            $bpomProduct = $item->formula->bpomProducts()
                ->with([
                    'bpom.brand',
                    'nettos.uom',
                    'packagingTypes'
                ])
                ->first();
            
            if ($bpomProduct) {
                $nettos = $bpomProduct->nettos->map(function($netto) {
                    $value = $netto->netto_value == floor($netto->netto_value) 
                        ? number_format($netto->netto_value, 0) 
                        : number_format($netto->netto_value, 2);
                    return $value . ' ' . ($netto->uom->symbol ?? '');
                })->implode(', ');
                
                $packagingPrimer = '-';
                if ($bpomProduct->packagingTypes && $bpomProduct->packagingTypes->count() > 0) {
                    $packagingPrimer = $bpomProduct->packagingTypes->pluck('package_name')->implode(', ');
                }
                
                $bpomData = [
                    'brand_name' => $bpomProduct->bpom->brand->brand_name ?? '-',
                    'product_name' => $bpomProduct->product_name,
                    'product_form' => $bpomProduct->product_form ?? '-',
                    'product_color' => $bpomProduct->product_color ?? '-',
                    'nettos' => $nettos ?: '-',
                    'packaging_primer' => $packagingPrimer,
                    'packaging_sekunder' => '-',
                    'no_notif' => '-',
                ];
            }
        }

        $manufacture = null;
        // Prioritas: dari item langsung, fallback ke product_approval
        if ($item->manufacture_id) {
            $manufacture = Company::find($item->manufacture_id);
        } elseif ($item->formula_id && $item->formula) {
            $productApproval = ProductApproval::where('formula_id', $item->formula_id)->first();
            if ($productApproval && $productApproval->manufacture_id) {
                $manufacture = Company::find($productApproval->manufacture_id);
                $item->manufacture_id = $productApproval->manufacture_id;
            }
        }

        // Pre-fill from product if PO item fields are empty
        if ($item->product) {
            if (!$item->na_number && $item->product->no_bpom) {
                $item->na_number = $item->product->no_bpom;
            }
            if (!$item->no_halal && $item->product->no_halal) {
                $item->no_halal = $item->product->no_halal;
            }
            if (!$item->no_kemenkes && $item->product->no_kemenkes) {
                $item->no_kemenkes = $item->product->no_kemenkes;
            }
        }

        $companies = Company::orderBy('nama')->get();

        $page = 'Detail Item - ' . ($item->formula && $item->formula->formula_no ? $item->formula->formula_no : ($item->description ?? 'Item #' . $id));
        return view('pages.admin.registration.tracking_notification.show', compact('page', 'item', 'bpomData', 'manufacture', 'companies'));
    }

    public function updateDetail(Request $request, $id)
    {
        $request->validate([
            'manufacture_id'                => 'nullable|exists:m_company,id',
            'notification_applicant_company' => 'nullable|string|max:255',
            'status_notif'                  => 'required|string',
            'na_number'                     => 'nullable|string|max:100',
            'no_halal'                      => 'nullable|string|max:100',
            'no_kemenkes'                   => 'nullable|string|max:100',
            'status_pembayaran'             => 'nullable|in:sudah,belum',
            'status_harga'                  => 'nullable|in:acc,belum',
            'notes'                         => 'nullable|string'
        ]);

        $item = PurchaseOrderItem::findOrFail($id);

        $item->update([
            'status_notif'                  => $request->status_notif,
            'na_number'                     => $request->na_number,
            'no_halal'                      => $request->no_halal,
            'no_kemenkes'                   => $request->no_kemenkes,
            'manufacture_id'                => $request->manufacture_id ?: null,
            'notification_applicant_company' => $request->notification_applicant_company,
            'status_pembayaran'             => $request->status_pembayaran,
            'status_harga'                  => $request->status_harga,
            'notes'                         => $request->notes,
        ]);

        $messages = [];
        $messages[] = '✅ Status notifikasi berhasil diupdate';

        $company = $request->manufacture_id ? Company::find($request->manufacture_id) : null;
        
        $product = null;

        if ($item->formula_id) {
            $bpomProduct = BpomProduct::where('formula_id', $item->formula_id)->first();
            $bpomProductName = $bpomProduct ? $bpomProduct->product_name : null;
            
            $productApproval = ProductApproval::where('formula_id', $item->formula_id)->first();
            
            if ($productApproval && $company) {
                if (!$productApproval->manufacture_id) {
                    $productApproval->update(['manufacture_id' => $request->manufacture_id]);
                    $messages[] = '✅ Manufaktur berhasil diupdate di Product Approval';
                }
            }

            $product = Product::where('formulation_id', $item->formula_id)->first();
            
            if ($product) {
                $updateData = [];
                
                if ($bpomProductName && (!$product->name || $product->name != $bpomProductName)) {
                    $updateData['name'] = $bpomProductName;
                }
                
                if ($request->na_number && (!$product->no_bpom || $product->no_bpom != $request->na_number)) {
                    $updateData['no_bpom'] = $request->na_number;
                }
                
                if ($request->no_halal && (!$product->no_halal || $product->no_halal != $request->no_halal)) {
                    $updateData['no_halal'] = $request->no_halal;
                }
                
                if ($request->no_kemenkes && (!$product->no_kemenkes || $product->no_kemenkes != $request->no_kemenkes)) {
                    $updateData['no_kemenkes'] = $request->no_kemenkes;
                }
                
                if ($company && (!$product->pendaftar_bpom || $product->pendaftar_bpom != $company->nama)) {
                    $updateData['pendaftar_bpom'] = $company->nama;
                }
                
                if ($request->notification_applicant_company && (!$product->notification_applicant_company || $product->notification_applicant_company != $request->notification_applicant_company)) {
                    $updateData['notification_applicant_company'] = $request->notification_applicant_company;
                }
                
                if ($request->status_notif == 'APPROVED_REG' && $product->status != 'Selesai BPOM') {
                    $updateData['status'] = 'Selesai BPOM';
                }
                
                if (!empty($updateData)) {
                    $product->update($updateData);
                    $messages[] = '✅ Data produk berhasil diupdate';
                }
            } else {
                if ($request->status_notif == 'APPROVED_REG' && $request->na_number && $bpomProductName) {
                    $brand = $item->purchaseOrder->brand;
                    
                    if ($brand) {
                        $product = Product::create([
                            'brand_id' => $brand->id,
                            'formulation_id' => $item->formula_id,
                            'name' => $bpomProductName, 
                            'no_bpom' => $request->na_number,
                            'no_halal' => $request->no_halal,
                            'no_kemenkes' => $request->no_kemenkes,
                            'pendaftar_bpom' => $company ? $company->nama : null,
                            'notification_applicant_company' => $request->notification_applicant_company,
                            'status' => 'Selesai BPOM'
                        ]);
                        $messages[] = '✅ Produk baru berhasil dibuat dengan status "Selesai BPOM"';
                    }
                }
            }
        }

        // Save product history (backend only)
        if ($product) {
            ProductHistory::create([
                'product_id'   => $product->id,
                'no_bpom'      => $product->no_bpom,
                'no_halal'     => $product->no_halal,
                'no_kemenkes'  => $product->no_kemenkes,
                'status'       => $product->status,
                'pendaftar_bpom' => $product->pendaftar_bpom,
                'name'         => $product->name,
                'changed_by'   => Auth::id(),
                'notes'        => $request->notes,
            ]);
        }

        // Save legal history
        LegalHistory::create([
            'purchase_order_item_id'     => $item->id,
            'product_id'                 => $product ? $product->id : null,
            'no_bpom'                    => $request->na_number,
            'no_halal'                   => $request->no_halal,
            'no_kemenkes'                => $request->no_kemenkes,
            'status_notif'               => $request->status_notif,
            'manufacture_id'             => $request->manufacture_id ?: null,
            'manufacture_name'           => $company ? $company->nama : null,
            'notification_applicant_company' => $request->notification_applicant_company,
            'notes'                      => $request->notes,
            'changed_by'                 => Auth::id(),
        ]);

        // Notify PO creator
        $po = $item->purchaseOrder;
        if ($po && $po->created_by) {
            $statusLabel = [
                'SUBMITTED_REG'     => 'Proses Notif',
                'APPROVED_REG'      => 'Diterima',
                'REJECTED_REG'      => 'Ditolak',
                'REFORMULATION_REG' => 'Reformulasi',
                'INCINAME_REG'      => 'Inciname',
                'PENDING_REG'       => 'Menunggu',
            ][$request->status_notif] ?? $request->status_notif;

            $poType = $po->type == 'in' ? 'Internal' : 'Eksternal';

            Notification::create([
                'title'        => "Tracking Notifikasi PO {$poType} Diupdate",
                'message'      => "Status notifikasi item PO {$poType} #{$po->po_number} telah diupdate menjadi {$statusLabel} oleh " . Auth::user()->name,
                'type'         => 'info',
                'redirect_url' => route('registration.tracking-notification.show', $item->id),
                'from_user_id' => Auth::id(),
                'to_user_id'   => $po->created_by,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => implode('<br>', $messages)
        ]);
    }

}