<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\SalesOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class FormulationVerificationController extends Controller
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
                    $q->select('id', 'so_number', 'so_date', 'customer_id', 'so_category', 'status_order_id');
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
                'formula' => function($q) {
                    $q->select('id', 'formula_no', 'product_name');
                },
                'product' => function($q) {
                    $q->select('id', 'name');
                },
                'statusVerifAttribute' => function($q) {
                    $q->select('id', 'code', 'name');
                }
            ])
            ->whereHas('salesOrder', function($q) {
                $q->whereHas('category', function($cat) {
                    $cat->where('code', 'FG');
                })
                ->whereHas('status', function($status) {
                    $status->where('code', '!=', 'DRAFT_SO');
                });
            })
            ->orderBy('t_sales_order_items.id', 'desc');

            if ($request->has('status') && $request->status !== 'all') {
                if ($request->status === 'pending') {
                    $query->where(function($q) {
                        $q->whereNull('status_verif')
                          ->orWhere('status_verif', '');
                    });
                } else {
                    $query->where('status_verif', $request->status);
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
                    
                    if ($row->formula_id && $row->formula) {
                        $formulaNo = $row->formula->formula_no;
                        $productName = $row->formula->product_name ?? '-';
                        
                        $bpomProduct = DB::table('t_bpom_product')
                            ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
                            ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
                            ->where('t_bpom_product.formula_id', $row->formula_id)
                            ->select('m_brand.brand_name')
                            ->first();
                        
                        if ($bpomProduct) {
                            $brandName = $bpomProduct->brand_name;
                        }
                    }
                    
                    if ($row->product_id && $row->product && $productName === '-') {
                        $productName = $row->product->name ?? '-';
                    }
                    
                    if ($row->description && $productName === '-') {
                        $productName = $row->description;
                    }
                    
                    $html = '<div style="line-height: 1.6;">';
                    $html .= '<strong class="text-primary">' . $formulaNo . '</strong><br>';
                    $html .= '<small>' . $productName . '</small>';
                    
                    if ($brandName) {
                        $html .= '<br><small class="text-muted"><i class="fa fa-tag"></i> ' . $brandName . '</small>';
                    }
                    
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('status_info', function($row) {
                    $html = '';
                    
                    if (empty($row->status_verif)) {
                        $html .= '<span class="badge badge-warning">Tertunda</span>';
                    } else {
                        $statusName = $row->status_verif;
                        $statusCode = $row->status_verif;
                        
                        if ($row->statusVerifAttribute) {
                            $statusName = $row->statusVerifAttribute->name;
                            $statusCode = $row->statusVerifAttribute->code;
                        }
                        
                        $badgeClass = 'badge-secondary';
                        switch($statusCode) {
                            case 'VERIFIED_FORM':
                                $badgeClass = 'badge-success';
                                break;
                            case 'PENDING_FORM':
                                $badgeClass = 'badge-warning';
                                break;
                            case 'CANCELED_FORM':
                                $badgeClass = 'badge-danger';
                                break;
                        }
                        
                        $html .= '<span class="badge ' . $badgeClass . '">' . $statusName . '</span>';
                    }
                    
                    return $html;
                })
                ->addColumn('notes_info', function($row) {
                    if (empty($row->notes)) {
                        return '<span class="text-muted">-</span>';
                    }
                    
                    $notes = $row->notes;
                    $maxLength = 50;
                    
                    if (strlen($notes) > $maxLength) {
                        $shortNotes = substr($notes, 0, $maxLength);
                        $html = '<div class="notes-container">';
                        $html .= '<span class="notes-short">' . e($shortNotes) . '...</span>';
                        $html .= '<span class="notes-full" style="display:none;">' . nl2br(e($notes)) . '</span>';
                        $html .= '<br><a href="javascript:void(0)" class="read-more-link text-primary" style="font-size: 11px;"><i class="fa fa-angle-down"></i> Selengkapnya</a>';
                        $html .= '</div>';
                    } else {
                        $html = '<span>' . nl2br(e($notes)) . '</span>';
                    }
                    
                    return $html;
                })
                ->addColumn('action', function($row) {
                    $html = '<a href="' . route('formulation-verification.show', $row->id) . '" class="btn btn-primary btn-xs">
                                <i class="fa fa-eye"></i> Detail
                              </a>';
                    
                    return $html;
                })
                ->rawColumns(['so_info', 'formula_info', 'status_info', 'notes_info', 'action'])
                ->make(true);
        }

        $statusCounts = $this->getStatusCounts();
        $totalCount = $statusCounts['pending'] + $statusCounts['verified'] + $statusCounts['canceled'];
        
        $page = 'Verifikasi Formulasi';
        return view('pages.admin.rnd.formulation_verification.index', compact('page', 'statusCounts', 'totalCount'));
    }

    public function getStatusCounts()
    {
        $items = SalesOrderItem::whereHas('salesOrder', function($q) {
            $q->whereHas('category', function($cat) {
                $cat->where('code', 'FG');
            })
            ->whereHas('status', function($status) {
                $status->where('code', '!=', 'DRAFT_SO');
            });
        });
        
        return [
            'pending' => (clone $items)->where(function($q) {
                $q->whereNull('status_verif')->orWhere('status_verif', '');
            })->count(),
            'verified' => (clone $items)->where('status_verif', 'VERIFIED_FORM')->count(),
            'canceled' => (clone $items)->where('status_verif', 'CANCELED_FORM')->count(),
        ];
    }



    public function updateStatus(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:t_sales_order_items,id',
            'status_verif' => 'required|string'
        ]);

        $item = SalesOrderItem::findOrFail($request->item_id);
        $item->status_verif = $request->status_verif;
        $item->save();

        return response()->json([
            'success' => true,
            'message' => 'Status berhasil diupdate'
        ]);
    }

    public function show($id)
    {
        // Allow view without update permission
        if (!Auth::user()->can('view formulation verification')) {
            abort(403, 'User does not have the right permissions.');
        }

        $item = SalesOrderItem::with([
            'salesOrder.customer',
            'salesOrder.category',
            'salesOrder.status',
            'salesOrder.brand',
            'formula',
            'product',
            'uom',
            'statusVerifAttribute'
        ])->findOrFail($id);

        if (!$item->salesOrder->category || $item->salesOrder->category->code !== 'FG') {
            abort(404, 'Item not found in FG/Service category');
        }

        $page = 'Detail Item - ' . ($item->formula && $item->formula->formula_no ? $item->formula->formula_no : ($item->description ?? 'Item #' . $id));
        return view('pages.admin.rnd.formulation_verification.show', compact('page', 'item'));
    }

    public function updateDetail(Request $request, $id)
    {
        // Check update permission
        if (!Auth::user()->can('update formulation verification')) {
            return response()->json([
                'success' => false,
                'message' => 'User does not have the right permissions.'
            ], 403);
        }

        $request->validate([
            'status_verif' => 'required|string',
            'notes' => 'nullable|string'
        ]);

        $item = SalesOrderItem::findOrFail($id);
        
        $item->update([
            'status_verif' => $request->status_verif,
            'notes' => $request->notes
        ]);

        return response()->json([
            'success' => true,
            'message' => '✅ Status verifikasi berhasil diupdate'
        ]);
    }

}
