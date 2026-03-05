<?php

namespace App\Http\Controllers\Admin\Registration;

use App\Http\Controllers\Controller;
use App\Models\BpomProduct;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductApproval;
use App\Models\SalesOrderItem;
use Illuminate\Http\Request;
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

            $query = SalesOrderItem::query()
            ->select('t_sales_order_items.*')
            ->with([
                'salesOrder' => function($q) {
                    $q->select('id', 'so_number', 'so_date', 'customer_id', 'so_category', 'status_order_id', 'brand_id');
                },
                'salesOrder.customer' => function($q) {
                    $q->select('id', 'nama_customer', 'greeting');
                },
                'salesOrder.category' => function($q) {
                    $q->select('id', 'code', 'name');
                },
                'salesOrder.status' => function($q) {
                    $q->select('id', 'code', 'name');
                },
                'salesOrder.brand' => function($q) {
                    $q->select('id', 'brand_name');
                },
                'formula' => function($q) {
                    $q->select('id', 'formula_no', 'product_name');
                },
                'product' => function($q) {
                    $q->select('id', 'name');
                },
                'statusNotifAttribute' => function($q) {
                    $q->select('id', 'code', 'name');
                }
            ])
            ->whereHas('salesOrder', function($q) {
                $q->whereHas('category', function($cat) {
                    $cat->where('code', 'LEGAL');
                })
                ->whereHas('status', function($status) {
                    $status->where('code', '!=', 'DRAFT_SO');
                });
            })
            ->orderBy('t_sales_order_items.id', 'desc');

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

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($request->has('search') && $request->search['value'] != '') {
                        $searchValue = $request->search['value'];
                        
                        $query->where(function($q) use ($searchValue) {
                            $q->whereHas('salesOrder', function($so) use ($searchValue) {
                                $so->where('so_number', 'like', "%{$searchValue}%")
                                   ->orWhere('so_date', 'like', "%{$searchValue}%");
                            })
                            ->orWhereHas('salesOrder.customer', function($cust) use ($searchValue) {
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
                ->addColumn('so_info', function($row) {
                    $html = '<div style="line-height: 1.6;">';
                    $html .= '<strong class="text-primary">' . ($row->salesOrder->so_number ?? '-') . '</strong><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-calendar"></i> ' . ($row->salesOrder && $row->salesOrder->so_date ? \Carbon\Carbon::parse($row->salesOrder->so_date)->format('d/m/Y') : '-') . '</small><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-building"></i> ' . ($row->salesOrder && $row->salesOrder->customer ? $row->salesOrder->customer->full_name : '-') . '</small>';
                    $html .= '</div>';
                    $html .= '<span class="so-id" data-so-id="' . $row->sales_order_id . '" style="display:none;"></span>';
                    
                    return $html;
                })
                ->addColumn('formula_info', function($row) {
                    $formulaNo = '-';
                    $productName = '-';
                    $brandName = '';
                    $fullBpomName = '';
                    
                    if ($row->formula_id && $row->formula) {
                        $formulaNo = $row->formula->formula_no;
                        $productName = $row->formula->product_name ?? '-';
                        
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
                    if (!$brandName && $row->salesOrder && $row->salesOrder->brand) {
                        $brandName = $row->salesOrder->brand->brand_name;
                    }
                    
                    if ($row->product_id && $row->product && $productName === '-') {
                        $productName = $row->product->name ?? '-';
                    }
                    
                    if ($row->description && $productName === '-') {
                        $productName = $row->description;
                    }
                    
                    $html = '<div style="line-height: 1.8;">';
                    $html .= '<strong class="text-primary">' . $formulaNo . '</strong><br>';
                    $html .= '<small>' . $productName . '</small>';
                    
                    if ($brandName) {
                        $html .= '<br><small class="text-muted"><i class="fa fa-tag"></i> Brand: ' . $brandName . '</small>';
                    }
                    
                    if ($fullBpomName) {
                        $html .= '<br><small class="text-success"><i class="fa fa-file-text-o"></i> Penamaan: ' . $fullBpomName . '</small>';
                    } else {
                        $html .= '<br><small class="text-danger"><i class="fa fa-exclamation-circle"></i> Penamaan: Belum ada data penamaan</small>';
                    }
                    
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('status_info', function($row) {
                    $html = '';
                    
                    if (empty($row->status_notif)) {
                        $html .= '<span class="badge badge-warning">Belum Diproses</span>';
                    } else {
                        $statusName = $row->status_notif;
                        $statusCode = $row->status_notif;
                        
                        if ($row->statusNotifAttribute) {
                            $statusName = $row->statusNotifAttribute->name;
                            $statusCode = $row->statusNotifAttribute->code;
                        }
                        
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
                ->rawColumns(['so_info', 'formula_info', 'status_info', 'action'])
                ->make(true);
        }

        $statusCounts = $this->getStatusCounts();
        $totalCount = $statusCounts['pending'] + $statusCounts['submitted'] + $statusCounts['approved'] + $statusCounts['rejected'] + $statusCounts['reformulation'] + $statusCounts['inciname'] + $statusCounts['pending_reg'];
        
        $page = 'Tracking/Notif';
        return view('pages.admin.registration.tracking_notification.index', compact('page', 'statusCounts', 'totalCount'));
    }

    public function getStatusCounts()
    {
        $items = SalesOrderItem::whereHas('salesOrder', function($q) {
            $q->whereHas('category', function($cat) {
                $cat->where('code', 'LEGAL');
            })
            ->whereHas('status', function($status) {
                $status->where('code', '!=', 'DRAFT_SO');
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
            'item_id' => 'required|exists:t_sales_order_items,id',
            'status_notif' => 'required|string'
        ]);

        $item = SalesOrderItem::findOrFail($request->item_id);
        $item->status_notif = $request->status_notif;
        $item->save();

        return response()->json([
            'success' => true,
            'message' => 'Status berhasil diupdate'
        ]);
    }

    public function show($id)
    {
        $item = SalesOrderItem::with([
            'salesOrder.customer',
            'salesOrder.brand',
            'salesOrder.category',
            'salesOrder.status',
            'formula',
            'product',
            'statusNotifAttribute'
        ])->findOrFail($id);

        if (!$item->salesOrder->category || $item->salesOrder->category->code !== 'LEGAL') {
            abort(404, 'Item not found in Legal/Service category');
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
                    'packaging_sekunder' => 'shrink, dus - tanpa dus',
                    'no_notif' => '-',
                ];
            }
        }

        $manufacture = null;
        if ($item->formula_id && $item->formula) {
            $productApproval = ProductApproval::where('formula_id', $item->formula_id)->first();
            if ($productApproval && $productApproval->manufacture_id) {
                $manufacture = Company::find($productApproval->manufacture_id);
            }
        }

        $companies = Company::orderBy('nama')->get();

        $page = 'Detail Item - ' . ($item->formula && $item->formula->formula_no ? $item->formula->formula_no : ($item->description ?? 'Item #' . $id));
        return view('pages.admin.registration.tracking_notification.show', compact('page', 'item', 'bpomData', 'manufacture', 'companies'));
    }

    public function updateDetail(Request $request, $id)
    {
        $request->validate([
            'manufacture_id' => 'required|exists:m_company,id',
            'status_notif' => 'required|string',
            'na_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string'
        ]);

        $item = SalesOrderItem::findOrFail($id);
        
        // Check if BPOM product data exists
        if ($item->formula_id) {
            $bpomProduct = \App\Models\BpomProduct::where('formula_id', $item->formula_id)->first();
            if (!$bpomProduct) {
                return response()->json([
                    'success' => false,
                    'message' => '❌ Tidak dapat update status. Data penamaan BPOM belum tersedia untuk formula ini.'
                ], 422);
            }
        } else {
            return response()->json([
                'success' => false,
                'message' => '❌ Tidak dapat update status. Item ini tidak memiliki formula yang terkait.'
            ], 422);
        }
        
        $item->update([
            'status_notif' => $request->status_notif,
            'na_number' => $request->na_number,
            'notes' => $request->notes
        ]);

        $messages = [];
        $messages[] = '✅ Status notifikasi berhasil diupdate';

        $company = Company::find($request->manufacture_id);
        
        if ($item->formula_id) {
            $bpomProduct = BpomProduct::where('formula_id', $item->formula_id)->first();
            $bpomProductName = $bpomProduct ? $bpomProduct->product_name : null;
            
            $productApproval = ProductApproval::where('formula_id', $item->formula_id)->first();
            
            if ($productApproval) {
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
                
                if ($company && (!$product->pendaftar_bpom || $product->pendaftar_bpom != $company->nama)) {
                    $updateData['pendaftar_bpom'] = $company->nama;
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
                    $brand = $item->salesOrder->brand;
                    
                    if ($brand) {
                        Product::create([
                            'brand_id' => $brand->id,
                            'formulation_id' => $item->formula_id,
                            'name' => $bpomProductName, 
                            'no_bpom' => $request->na_number,
                            'pendaftar_bpom' => $company->nama,
                            'status' => 'Selesai BPOM'
                        ]);
                        $messages[] = '✅ Produk baru berhasil dibuat dengan status "Selesai BPOM"';
                    }
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => implode('<br>', $messages)
        ]);
    }

}
