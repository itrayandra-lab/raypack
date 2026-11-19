<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\Division;
use App\Models\Formula;
use App\Models\FormulaVerificationLog;
use App\Models\Notification;
use App\Models\Product;
use App\Models\PurchaseOrderItem;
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

            $query = PurchaseOrderItem::query()
            ->select('t_purchase_orders_items.*')
            ->with([
                'purchaseOrder' => function($q) {
                    $q->select('id', 'po_number', 'po_date', 'customer_id', 'po_category', 'status_order_id', 'brand_id', 'supplier_id');
                },
                'purchaseOrder.supplier' => function($q) {
                    $q->select('id', 'supplier_code', 'prefix', 'supplier_name');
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
                    $q->select('id', 'name', 'brand_id');
                },
                'product.brand' => function($q) {
                    $q->select('id', 'brand_name');
                },
                'uom',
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
            ->orderBy('t_purchase_orders_items.id', 'desc');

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

            if ($request->filled('formula_no')) {
                $query->whereHas('formula', function($q) use ($request) {
                    $q->where('formula_no', 'like', "%{$request->formula_no}%");
                });
            }

            if ($request->filled('product_name')) {
                $search = "%{$request->product_name}%";
                $query->where(function($q) use ($search) {
                    $q->whereHas('product', function($p) use ($search) {
                        $p->where('name', 'like', $search);
                    })
                    ->orWhereHas('formula', function($f) use ($search) {
                        $f->where('product_name', 'like', $search);
                    })
                    ->orWhere('description', 'like', $search);
                });
            }

            if ($request->filled('customer_id')) {
                $query->whereHas('purchaseOrder.customer', function($q) use ($request) {
                    $q->where('id', $request->customer_id);
                });
            }

            if ($request->filled('brand_id')) {
                $query->whereHas('purchaseOrder.brand', function($q) use ($request) {
                    $q->where('id', $request->brand_id);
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
                            ->orWhereHas('purchaseOrder.supplier', function($sup) use ($searchValue) {
                                $sup->where('supplier_name', 'like', "%{$searchValue}%")
                                    ->orWhere('prefix', 'like', "%{$searchValue}%")
                                    ->orWhere('supplier_code', 'like', "%{$searchValue}%")
                                    // agar "PT Lunaray" (prefix + nama digabung) ikut cocok
                                    ->orWhereRaw("CONCAT_WS(' ', prefix, supplier_name) like ?", ["%{$searchValue}%"]);
                            })
                            ->orWhereHas('formula', function($formula) use ($searchValue) {
                                $formula->where('formula_no', 'like', "%{$searchValue}%")
                                        ->orWhere('product_name', 'like', "%{$searchValue}%");
                            })
                            ->orWhere('description', 'like', "%{$searchValue}%");
                        });
                    }
                })
                ->addColumn('item_info', function($row) {
                    $formulaNo   = '-';
                    $productName = '-';
                    $brandName   = '';
                    $customerName = '';
                    $fromRnd     = false;

                    // Priority 1: product_id → product->name
                    if ($row->product_id && $row->product) {
                        $productName = $row->product->name ?? '-';
                    }

                    if ($row->formula_id && $row->formula) {
                        $formulaNo   = $row->formula->formula_no;

                        // Priority 2: formula->product_name (tandai RND)
                        if ($productName === '-') {
                            $productName = $row->formula->product_name ?? '-';
                            if ($row->formula->product_name) {
                                $fromRnd = true;
                            }
                        }
                    }

                    // Priority 3: description
                    if ($row->description && $productName === '-') {
                        $productName = $row->description;
                    }

                    // Brand — PO terlebih dahulu, fallback brand pada produk (m_products)
                    if ($row->purchaseOrder && $row->purchaseOrder->brand) {
                        $brandName = $row->purchaseOrder->brand->brand_name;
                    }
                    if (!$brandName && $row->product && $row->product->brand) {
                        $brandName = $row->product->brand->brand_name;
                    }

                    if ($row->purchaseOrder && $row->purchaseOrder->customer) {
                        $customerName = $row->purchaseOrder->customer->full_name;
                    }

                    $html = '<div style="line-height:1.8;">';
                    $html .= '<strong class="text-primary">' . $formulaNo . '</strong><br>';
                    $html .= '<small>' . e($productName);
                    if ($fromRnd) {
                        $html .= ' <em><small class="text-muted">RND</small></em>';
                    }
                    $html .= '</small>';
                    if ($customerName) {
                        $html .= '<br><small class="text-muted"><i class="fa fa-building"></i> Customer: ' . $customerName . '</small>';
                    }
                    if ($brandName) {
                        $html .= '<br><small class="text-muted"><i class="fa fa-tag"></i> Brand: ' . $brandName . '</small>';
                    } else {
                        $html .= '<br><small class="text-danger"><i class="fa fa-exclamation-circle"></i> Belum ada brand</small>';
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->addColumn('po_number', function($row) {
                    if (!$row->purchaseOrder) {
                        return '<span class="text-muted">-</span>';
                    }

                    $html = '<div style="line-height:1.8;">';
                    $html .= '<strong class="text-primary">' . e($row->purchaseOrder->po_number) . '</strong>';

                    $supplier = $row->purchaseOrder->supplier;
                    if ($supplier && $supplier->supplier_name) {
                        $displayName = trim(($supplier->prefix ? $supplier->prefix . ' ' : '') . $supplier->supplier_name);
                        $title = collect([$supplier->prefix, $supplier->supplier_code])
                            ->filter()
                            ->implode(' - ')
                            . ' - ' . $supplier->supplier_name;
                        $html .= '<br><span class="label label-info" style="font-size:10px; font-weight:500;" title="' . e($title) . '">'
                            . '<i class="fa fa-truck"></i> ' . e($displayName)
                        . '</span>';
                    } else {
                        $html .= '<br><span class="label label-default" style="font-size:10px; font-weight:500;">'
                            . '<i class="fa fa-truck"></i> Tanpa Supplier'
                        . '</span>';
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

                    $produk = $row->product->name ?? '-';
                    $brand  = ($row->purchaseOrder && $row->purchaseOrder->brand)
                        ? $row->purchaseOrder->brand->brand_name
                        : ($row->product && $row->product->brand ? $row->product->brand->brand_name : '');
                    $poNo   = $row->purchaseOrder ? $row->purchaseOrder->po_number : '-';
                    $formulaNo = $row->formula ? $row->formula->formula_no : '-';
                    $netto = $row->netto !== null ? (float) $row->netto : null;
                    $nettoFmt = $netto === null ? '' : ($netto == floor($netto) ? number_format($netto, 0, '.', '') : rtrim(rtrim(number_format($netto, 3, '.', ''), '0'), '.'));
                    $uomSym = $row->uom ? $row->uom->symbol : '';

                    $statusLabel = 'Tertunda';
                    if ($row->status_verif == 'VERIFIED_FORM') $statusLabel = 'Terverifikasi';
                    elseif ($row->status_verif == 'CANCELED_FORM') $statusLabel = 'Dibatalkan';
                    elseif ($row->status_verif == 'PENDING_FORM') $statusLabel = 'Tertunda';

                    $pendingCount = \App\Models\ChatActionRequest::where('context_type', \App\Models\PurchaseOrderItem::class)
                        ->where('context_id', $row->id)
                        ->where('action_type', 'formulation_verification_message')
                        ->where('status', 'pending')
                        ->count();
                    $confirmedCount = \App\Models\ChatActionRequest::where('context_type', \App\Models\PurchaseOrderItem::class)
                        ->where('context_id', $row->id)
                        ->where('action_type', 'formulation_verification_message')
                        ->where('status', 'approved')
                        ->count();

                    $badge = '';
                    if ($pendingCount > 0) {
                        $badge .= '<span class="label label-warning" style="margin-left:4px;" title="' . $pendingCount . ' pesan belum dikonfirmasi">' . $pendingCount . '</span>';
                    }
                    if ($confirmedCount > 0) {
                        $badge .= '<span class="label label-success" style="margin-left:4px;" title="' . $confirmedCount . ' pesan sudah dikonfirmasi"><i class="fa fa-check"></i> ' . $confirmedCount . '</span>';
                    }

                    $dataAttrs = ' data-item-id="' . e($row->id) . '"'
                        . ' data-produk="' . e($produk) . '"'
                        . ' data-brand="' . e($brand) . '"'
                        . ' data-po="' . e($poNo) . '"'
                        . ' data-formula="' . e($formulaNo) . '"'
                        . ' data-qty="' . e($row->qty) . '"'
                        . ' data-netto="' . e($nettoFmt) . '"'
                        . ' data-uom="' . e($uomSym) . '"'
                        . ' data-status="' . e($statusLabel) . '"'
                        . ' data-notes="' . e($row->notes ?? '') . '"';

                    $html .= ' <button type="button" class="btn btn-info btn-xs btn-kirim-pesan"' . $dataAttrs . '>
                                <i class="fa fa-comments"></i> Kirim Pesan' . $badge . '
                              </button>';

                    return $html;
                })
                ->rawColumns(['item_info', 'po_number', 'status_info', 'notes_info', 'action'])
                ->make(true);
        }

        $statusCounts = $this->getStatusCounts();
        $totalCount = $statusCounts['pending'] + $statusCounts['verified'] + $statusCounts['canceled'];

        $customers = Customer::orderBy('nama_customer')->get(['id', 'nama_customer', 'greeting']);
        $brands = Brand::orderBy('brand_name')->get(['id', 'brand_name']);
        
        $page = 'Verifikasi Formulasi';
        return view('pages.admin.rnd.formulation_verification.index', compact('page', 'statusCounts', 'totalCount', 'customers', 'brands'));
    }

    public function getStatusCounts()
    {
        $items = PurchaseOrderItem::whereHas('purchaseOrder', function($q) {
            $q->whereHas('category', function($cat) {
                $cat->where('code', 'FG');
            })
            ->whereHas('statusOrder', function($status) {
                $status->where('code', '!=', 'DRAFT_PO');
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
            'item_id' => 'required|exists:t_purchase_orders_items,id',
            'status_verif' => 'required|string'
        ]);

        $item = PurchaseOrderItem::with(['product', 'formula'])->findOrFail($request->item_id);
        $item->status_verif = $request->status_verif;
        $item->save();

        $po = $item->purchaseOrder;
        $prdDiv = Division::where('code_div', 'PRD')->first();
        if ($prdDiv && $po) {
            $poType = $po->type == 'in' ? 'Internal' : 'Eksternal';
            $statusLabel = [
                'VERIFIED_FORM'   => 'Terverifikasi',
                'PENDING_FORM'    => 'Tertunda',
                'CANCELED_FORM'   => 'Dibatalkan',
            ][$request->status_verif] ?? $request->status_verif;

            $productName = $item->product?->name
                ?? $item->formula?->product_name
                ?? $item->description
                ?? '-';

            Notification::create([
                'title'          => "Verifikasi Formulasi {$productName} {$statusLabel}",
                'message'        => "Status verifikasi formulasi produk {$productName} telah diupdate menjadi {$statusLabel} oleh " . Auth::user()->name,
                'type'           => $request->status_verif === 'VERIFIED_FORM' ? 'success' : 'info',
                'redirect_url'   => route('ppic.material-check.create', ['po_item_id' => $item->id]),
                'from_user_id'   => Auth::id(),
                'to_division_id' => $prdDiv->id,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status berhasil diupdate'
        ]);
    }

    public function show($id)
    {
        if (!Auth::user()->can('view formulation verification')) {
            abort(403, 'User does not have the right permissions.');
        }

        $item = PurchaseOrderItem::with([
            'purchaseOrder.customer',
            'purchaseOrder.category',
            'purchaseOrder.statusOrder',
            'purchaseOrder.brand',
            'formula',
            'product',
            'product.brand',
            'uom',
            'statusVerifAttribute',
            'verificationLogs.oldFormula',
            'verificationLogs.newFormula',
            'verificationLogs.changedBy',
        ])->findOrFail($id);

        if (!$item->purchaseOrder->category || $item->purchaseOrder->category->code !== 'FG') {
            abort(404, 'Item not found in FG/Service category');
        }

        $page = 'Detail Item - ' . ($item->formula && $item->formula->formula_no ? $item->formula->formula_no : ($item->description ?? 'Item #' . $id));
        return view('pages.admin.rnd.formulation_verification.show', compact('page', 'item'));
    }

    public function searchFormulas(Request $request)
    {
        $search = $request->get('q', '');
        $page = $request->get('page', 1);
        $perPage = 10;

        $query = Formula::where(function($q) use ($search) {
                $q->where('formula_no', 'like', "%{$search}%")
                  ->orWhere('product_name', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc');

        $total = $query->count();
        $formulas = $query->skip(($page - 1) * $perPage)->take($perPage)->get();

        return response()->json([
            'results' => $formulas->map(fn($f) => [
                'id' => $f->id,
                'text' => $f->formula_no . ' — ' . ($f->product_name ?: '-'),
            ]),
            'pagination' => ['more' => ($page * $perPage) < $total],
        ]);
    }

    public function rollbackFormula(Request $request, $id)
    {
        if (!Auth::user()->can('update formulation verification')) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $request->validate(['log_id' => 'required|exists:t_formula_verification_log,id']);

        $log = FormulaVerificationLog::findOrFail($request->log_id);
        $item = PurchaseOrderItem::findOrFail($id);

        DB::transaction(function () use ($log, $item) {
            $oldFormulaId = $item->formula_id;

            // Kembalikan PO item ke formula lama
            $item->formula_id = $log->old_formula_id;
            $item->save();

            // Kembalikan product formulation_id
            if ($log->product_id) {
                Product::where('id', $log->product_id)
                    ->update(['formulation_id' => $log->old_product_formulation_id]);
            }

            // Catat log rollback
            FormulaVerificationLog::create([
                'purchase_order_item_id'      => $item->id,
                'old_formula_id'              => $oldFormulaId,
                'new_formula_id'              => $log->old_formula_id,
                'product_id'                  => $log->product_id,
                'old_product_formulation_id'  => $log->new_product_formulation_id,
                'new_product_formulation_id'  => $log->old_product_formulation_id,
                'action'                      => 'rollback',
                'status_verif'                => $item->status_verif,
                'notes'                       => 'Rollback ke formula dari log #' . $log->id,
                'changed_by'                  => Auth::id(),
            ]);
        });

        return response()->json(['success' => true, 'message' => '✅ Formula berhasil di-rollback.']);
    }

    public function updateDetail(Request $request, $id)
    {
        if (!Auth::user()->can('update formulation verification')) {
            return response()->json([
                'success' => false,
                'message' => 'User does not have the right permissions.'
            ], 403);
        }

        $request->validate([
            'status_verif' => 'required|string',
            'notes'        => 'nullable|string',
            'formula_id'   => 'nullable|exists:t_formula,id',
            'is_scaleup'   => 'required|boolean',
        ]);

        $item = PurchaseOrderItem::with(['product', 'formula'])->findOrFail($id);
        $oldFormulaId = $item->formula_id;
        $newFormulaId = $request->formula_id;

        DB::transaction(function () use ($request, $item, $oldFormulaId, $newFormulaId) {
            $item->update([
                'status_verif' => $request->status_verif,
                'notes'        => $request->notes,
                'formula_id'   => $newFormulaId,
                'is_scaleup'   => $request->boolean('is_scaleup'),
            ]);

            $productId = $item->product_id;
            $oldProductFormulationId = null;
            $newProductFormulationId = null;

            // Update product formulation_id jika produk ditemukan
            if ($productId && $item->product) {
                $oldProductFormulationId = $item->product->formulation_id;
                $newProductFormulationId = $newFormulaId;

                if ($oldProductFormulationId != $newFormulaId) {
                    Product::where('id', $productId)->update(['formulation_id' => $newFormulaId]);
                }

                // Catat perubahan formulasi produk ke product history (hanya saat terverifikasi)
                if ($request->status_verif === 'VERIFIED_FORM') {
                    $oldFormulaNo = $oldProductFormulationId
                        ? \App\Models\Formula::where('id', $oldProductFormulationId)->value('formula_no')
                        : null;
                    $newFormulaNo = $newProductFormulationId
                        ? \App\Models\Formula::where('id', $newProductFormulationId)->value('formula_no')
                        : null;

                    if ($oldProductFormulationId != $newProductFormulationId) {
                        $historyNotes = "Formulasi produk diubah dari "
                            . ($oldFormulaNo ?: '-') . " menjadi "
                            . ($newFormulaNo ?: '-') . " oleh "
                            . Auth::user()->name . " saat verifikasi formulasi";
                    } else {
                        $historyNotes = "Formulasi produk "
                            . ($newFormulaNo ?: '-') . " dikonfirmasi (tidak berubah) oleh "
                            . Auth::user()->name . " saat verifikasi formulasi";
                    }

                    \App\Models\ProductHistory::create([
                        'product_id'     => $productId,
                        'formulation_id' => $newProductFormulationId,
                        'name'           => $item->product->name,
                        'changed_by'     => Auth::id(),
                        'notes'          => $historyNotes,
                    ]);
                }
            }

            // Tentukan action
            $action = 'change';
            if (is_null($oldFormulaId) && !is_null($newFormulaId)) {
                $action = 'attach';
            } elseif (!is_null($oldFormulaId) && is_null($newFormulaId)) {
                $action = 'remove';
            }

            // Catat log jika formula berubah
            if ($oldFormulaId != $newFormulaId) {
                FormulaVerificationLog::create([
                    'purchase_order_item_id'      => $item->id,
                    'old_formula_id'              => $oldFormulaId,
                    'new_formula_id'              => $newFormulaId,
                    'product_id'                  => $productId,
                    'old_product_formulation_id'  => $oldProductFormulationId,
                    'new_product_formulation_id'  => $newProductFormulationId,
                    'action'                      => $action,
                    'status_verif'                => $request->status_verif,
                    'notes'                       => $request->notes,
                    'changed_by'                  => Auth::id(),
                ]);
            }
        });

        // Update formula_id di material check & auto-complete formula revision
        if ($request->status_verif === 'VERIFIED_FORM' && $newFormulaId) {
            $item->load('materialChecks.formulaRevisions');
            foreach ($item->materialChecks as $check) {
                // Update formula_id di material check (DB)
                if ($check->formula_id != $newFormulaId) {
                    $check->update(['formula_id' => $newFormulaId]);
                }

                // Auto-complete formula revision jika ada yang pending/in_progress
                $revisions = $check->formulaRevisions->whereIn('status', ['pending', 'in_progress']);
                foreach ($revisions as $rev) {
                    $rev->update([
                        'status'         => 'selesai',
                        'new_formula_id' => $newFormulaId,
                        'processed_by'   => Auth::id(),
                        'processed_at'   => now(),
                    ]);
                }
            }
        }

        // Notify PRD division
        $po = $item->purchaseOrder;
        $prdDiv = Division::where('code_div', 'PRD')->first();
        if ($prdDiv && $po) {
            $poType = $po->type == 'in' ? 'Internal' : 'Eksternal';
            $statusLabel = [
                'VERIFIED_FORM'   => 'Terverifikasi',
                'PENDING_FORM'    => 'Tertunda',
                'CANCELED_FORM'   => 'Dibatalkan',
            ][$request->status_verif] ?? $request->status_verif;

            $productName = $item->product?->name
                ?? $item->formula?->product_name
                ?? $item->description
                ?? '-';

            Notification::create([
                'title'          => "Verifikasi Formulasi {$productName} {$statusLabel}",
                'message'        => "Status verifikasi formulasi produk {$productName} telah diupdate menjadi {$statusLabel} oleh " . Auth::user()->name,
                'type'           => $request->status_verif === 'VERIFIED_FORM' ? 'success' : 'info',
                'redirect_url'   => route('ppic.material-check.create', ['po_item_id' => $item->id]),
                'from_user_id'   => Auth::id(),
                'to_division_id' => $prdDiv->id,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => '✅ Status verifikasi berhasil diupdate',
        ]);
    }

}
