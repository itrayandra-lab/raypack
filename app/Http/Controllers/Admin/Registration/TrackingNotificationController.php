<?php

namespace App\Http\Controllers\Admin\Registration;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Models\BpomProduct;
use App\Models\Company;
use App\Models\Hki;
use App\Models\Product;
use App\Models\ProductApproval;
use App\Models\ProductHistory;
use App\Models\Notification;
use App\Models\PurchaseOrderItem;
use App\Services\RegistrationCompletenessService;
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
                    $q->select('id', 'po_number', 'po_date', 'customer_id', 'po_category', 'status_order_id', 'brand_id', 'created_by');
                },
                'purchaseOrder.creator' => function($q) {
                    $q->select('id', 'name');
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
                    $q->select('id', 'brand_id', 'name', 'status', 'no_bpom');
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
                    $status->whereIn('code', ['CONFIRM_PO', 'CONFIRMED_PO']);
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
                    $searchValue = $request->search['value'] ?? null;
                    if (!empty($searchValue)) {
                        $query->where(function ($q) use ($searchValue) {
                            $q->whereHas('purchaseOrder', function ($po) use ($searchValue) {
                                $po->where('po_number', 'like', "%{$searchValue}%")
                                   ->orWhere('po_date', 'like', "%{$searchValue}%");
                            })
                            ->orWhereHas('purchaseOrder.customer', function ($cust) use ($searchValue) {
                                $cust->where('nama_customer', 'like', "%{$searchValue}%")
                                     ->orWhere('greeting', 'like', "%{$searchValue}%");
                            })
                            ->orWhereHas('purchaseOrder.brand', function ($brand) use ($searchValue) {
                                $brand->where('brand_name', 'like', "%{$searchValue}%");
                            })
                            ->orWhereHas('formula', function ($formula) use ($searchValue) {
                                $formula->where('formula_no', 'like', "%{$searchValue}%")
                                        ->orWhere('product_name', 'like', "%{$searchValue}%");
                            })
                            ->orWhereHas('product', function ($product) use ($searchValue) {
                                $product->where('name', 'like', "%{$searchValue}%")
                                        ->orWhere('no_bpom', 'like', "%{$searchValue}%");
                            })
                            ->orWhere('na_number', 'like', "%{$searchValue}%")
                            ->orWhere('description', 'like', "%{$searchValue}%")
                            ->orWhere('notification_applicant_company', 'like', "%{$searchValue}%");
                        });
                    }
                })
                ->addColumn('info_formula', function($row) {
                    $formulaNo = $row->formula ? $row->formula->formula_no : '-';
                    $formulaProduct = $row->formula ? $row->formula->product_name : '-';
                    $cust = $row->purchaseOrder && $row->purchaseOrder->customer ? $row->purchaseOrder->customer : null;
                    $customerName = $cust ? trim(($cust->greeting ?: '') . ' ' . ($cust->nama_customer ?: '')) : '-';
                    $customerDisplay = mb_strlen($customerName) > 30
                        ? mb_substr($customerName, 0, 30) . '..'
                        : $customerName;
                    $html = '<div class="stack-cell">';
                    $html .= '<div class="stack-row row-formula"><span class="stack-value stack-value-formula" style="font-weight:bold; color:#007bff;">' . e($formulaNo) . '</span></div>';
                    $html .= '<div class="stack-row row-produk-formula"><span class="stack-value stack-value-produk" style="font-weight:bold; color:#333333;">' . e($formulaProduct) . '</span></div>';
                    $html .= '<div class="stack-row row-customer"><i class="fa fa-user text-muted" style="margin-right:6px;"></i> <span class="stack-label" style="font-size:10px;font-weight:600;color:#555;margin-right:14px;">Customer:</span> <span class="stack-value stack-value-customer text-muted font-smaller font-italic" title="' . e($customerName) . '">' . e($customerDisplay) . '</span></div>';
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('info_po', function($row) {
                    $cat = $row->purchaseOrder?->category?->code ?: '-';
                    $desc = $row->description ?: '-';
                    $brand = $row->purchaseOrder?->brand?->brand_name ?: '-';
                    $product = $row->product?->name ?: '-';
                    $poDate = $row->purchaseOrder?->po_date ? \Carbon\Carbon::parse($row->purchaseOrder->po_date)->translatedFormat('d/m/Y') : '-';
                    $creator = $row->purchaseOrder?->creator?->name ?: '-';
                    $poNumber = $row->purchaseOrder?->po_number ?: '-';

                    // Badge kategori dengan template sama persis seperti status_info
                    $catBadgeClass = 'badge badge-secondary';
                    switch($cat) {
                        case 'REG': $catBadgeClass = 'badge badge-info'; break;
                        case 'HKI': $catBadgeClass = 'badge badge-success'; break;
                        case 'LEGAL': $catBadgeClass = 'badge badge-warning'; break;
                        case 'ADMIN': $catBadgeClass = 'badge badge-danger'; break;
                        case 'UJI': $catBadgeClass = 'badge badge-primary'; break;
                        case 'HALAL': $catBadgeClass = 'badge badge-success'; break;
                    }

                    $html = '<div class="stack-cell">';
                    $html .= '<div class="stack-row row-produk-atas"><span class="stack-value" style="font-weight:bold; color:#007bff;">' . e($brand) . ' ' . e($product) . '</span></div>';
                    $html .= '<div class="stack-row row-deskripsi"><div style="margin-top:4px;font-size:10px;font-style:italic;color:#3c763d;background:#f0f9ec;border-left:3px solid #5cb85c;padding:3px 8px;border-radius:0 3px 3px 0;"><i class="fa fa-quote-left" style="margin-right:4px;opacity:.6;"></i>' . e($desc) . '</div></div>';
                    $html .= '<div class="stack-row row-tgl-pembuat"><i class="fa fa-calendar text-muted" style="margin-right:6px;"></i> <span class="stack-value text-muted font-smaller">' . e($poDate) . '</span> <i class="fa fa-user text-muted" style="margin-left:8px;margin-right:6px;"></i> <span class="stack-value text-muted font-smaller font-italic" title="' . e($creator) . '">' . e(strlen($creator) > 18 ? substr($creator, 0, 18) . '..' : $creator) . '</span></div>';
                    $html .= '<div class="stack-row row-kategori" style="margin-top:6px;"><span class="badge ' . $catBadgeClass . '">' . e($cat) . '</span></div>';
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('info_notif', function($row) {
                    $bpomHtml = '<span style="color:#d9534f;font-size:11px;font-style:italic;">Penamaan BPOM : Belum ada data penamaan</span>';
                    $noNa = '';

                    // Cek apakah status sudah Diterima (APPROVED_REG)
                    $isApproved = false;
                    if ($row->status_notif === 'APPROVED_REG') {
                        $isApproved = true;
                    } elseif ($row->statusNotifAttribute && $row->statusNotifAttribute->code === 'APPROVED_REG') {
                        $isApproved = true;
                    }

                    // Penamaan pengajuan BPOM dari t_bpom_product + brand
                    $bpomSubmittedName = '';
                    if ($row->formula_id && $row->formula) {
                        $bpomProduct = DB::table('t_bpom_product')
                            ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
                            ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
                            ->where('t_bpom_product.formula_id', $row->formula_id)
                            ->select('t_bpom_product.product_name', 'm_brand.brand_name')
                            ->first();
                        if ($bpomProduct) {
                            $bpomSubmittedName = trim(strtoupper($bpomProduct->brand_name ?? '') . ' ' . ($bpomProduct->product_name ?? ''));
                        }
                    }

                    if ($row->formula_id && $row->formula) {
                        if ($isApproved) {
                            // Sudah Diterima: cocokkan penamaan BPOM dengan nama produk di m_products
                            if ($row->product) {
                                $productMasterName = trim(strtoupper($row->product->brand ? $row->product->brand->brand_name : '') . ' ' . ($row->product->name ?? ''));
                                $noNa = $row->product->no_bpom ?: '';

                                $normalize = function ($value) {
                                    return mb_strtoupper(preg_replace('/\s+/u', ' ', trim((string) $value)));
                                };

                                if ($bpomSubmittedName !== '' && $normalize($bpomSubmittedName) === $normalize($productMasterName)) {
                                    // Nama sama: hijau + ceklis
                                    $bpomHtml = '<span style="color:#5cb85c;font-weight:bold;">' . e($productMasterName) . ' <i class="fa fa-check-circle"></i></span>';
                                } elseif ($bpomSubmittedName !== '') {
                                    // Nama beda: penamaan BPOM merah -> nama produk hijau + ceklis
                                    $bpomHtml = '<span style="color:#d9534f;font-weight:bold;">' . e($bpomSubmittedName) . '</span>'
                                        . ' <i class="fa fa-long-arrow-right" style="color:#888;margin:0 4px;" aria-hidden="true"></i> '
                                        . '<span style="color:#5cb85c;font-weight:bold;">' . e($productMasterName) . ' <i class="fa fa-check-circle"></i></span>';
                                } else {
                                    $bpomHtml = '<span style="color:#5cb85c;font-weight:bold;">' . e($productMasterName) . '</span>';
                                }
                            }
                        } else {
                            // Belum Diterima: tampilkan penamaan pengajuan BPOM (kuning)
                            if ($bpomSubmittedName !== '') {
                                $noNa = $row->product && $row->product->no_bpom ? $row->product->no_bpom : '';
                                $bpomHtml = '<span style="color:#f0ad4e;font-weight:bold;">' . e($bpomSubmittedName) . '</span>';
                            }
                        }
                    }

                    $manufacture = '-';
                    if ($row->manufacture_id) {
                        $m = \App\Models\Company::find($row->manufacture_id);
                        $manufacture = $m ? $m->code . ' - ' . $m->nama : '-';
                    }
                    $applicant = $row->notification_applicant_company ?: '-';
                    $html = '<div class="stack-cell">';
                    $html .= '<div class="stack-row row-produk-bpom"><span class="stack-value stack-value-bpom">' . $bpomHtml . '</span></div>';
                    if ($noNa) {
                        $html .= '<div class="stack-row row-na"><i class="fa fa-hashtag text-muted" style="margin-right:4px;"></i> <span class="stack-value stack-value-bpom-nona" style="color:#333333;font-weight:normal;font-style:italic;font-size:10px;">' . e($noNa) . '</span></div>';
                    }
                    $html .= '<div class="stack-row row-pabrik"><i class="fa fa-building text-muted" style="margin-right:6px;"></i> <span class="stack-value stack-value-pabrik text-muted font-smaller">' . e($manufacture) . '</span></div>';
                    $html .= '<div class="stack-row row-pemohon"><i class="fa fa-user text-muted" style="margin-right:6px;"></i> <span class="stack-value stack-value-pemohon text-muted font-smaller font-italic">' . e($applicant) . '</span></div>';
                    $html .= '<div class="stack-row row-status" style="margin-top:6px;"><span class="stack-value">' . $this->renderStatusBadge($row) . '</span></div>';
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('action', function($row) {
                    $html = '<a href="' . route('registration.tracking-notification.show', $row->id) . '" class="btn btn-primary btn-xs">
                                <i class="fa fa-eye"></i> Detail
                              </a>';
                    
                    return $html;
                })
                ->rawColumns(['info_formula', 'info_po', 'info_notif', 'action'])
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
                $status->whereIn('code', ['CONFIRM_PO', 'CONFIRMED_PO']);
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
        'purchaseOrder.creator',
        'formula',
        'formula.specification',
        'brand',
        'product.brand',
        'product.formulation',
        'statusNotifAttribute'
    ])->findOrFail($id);

        // Resolusi produk: utama lewat product_id, fallback ke formulation_id.
        // updateDetail() menyimpan masa berlaku pada produk dengan formulation_id yang sama,
        // sedangkan product_id pada item PO bisa kosong.
        if (!$item->product && $item->formula_id) {
            $productByFormula = Product::where('formulation_id', $item->formula_id)->first();
            if ($productByFormula) {
                $item->setRelation('product', $productByFormula);
            }
        }

        if (!$item->purchaseOrder->category || !in_array($item->purchaseOrder->category->code, ['LEGAL', 'HKI', 'ADMIN', 'UJI', 'HALAL', 'REG'])) {
            abort(404, 'Item not found in registration category');
        }

        if (!$item->purchaseOrder->statusOrder || !in_array($item->purchaseOrder->statusOrder->code, ['CONFIRM_PO', 'CONFIRMED_PO'])) {
            abort(404, 'Item status is not confirmed');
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

        // Brand untuk form HKI: prioritas brand pada item, fallback brand PO.
        $hkiBrand = $item->brand ?: $item->purchaseOrder?->brand;

        // Kelengkapan data sumber proses registrasi (BPOM / HKI).
        $completeness = app(RegistrationCompletenessService::class)->check($item);
        $completeness['source_url'] = null;
        $completeness['source_index_url'] = null;

        if ($completeness['source'] === 'HKI') {
            if (auth()->user()->can('view hki')) {
                $completeness['source_index_url'] = route('registration.hki.index');
                if ($completeness['source_id']) {
                    $completeness['source_url'] = route('registration.hki.show', $completeness['source_id']);
                }
            }
        } elseif (auth()->user()->can('view bpom')) {
            $completeness['source_index_url'] = route('marketing.bpom.index');
            if ($completeness['source_id']) {
                $completeness['source_url'] = route('marketing.bpom.show', $completeness['source_id']);
            }
        }

        $page = 'Detail Item - ' . ($item->formula && $item->formula->formula_no ? $item->formula->formula_no : ($item->description ?? 'Item #' . $id));
        return view('pages.admin.registration.tracking_notification.show', compact('page', 'item', 'bpomData', 'manufacture', 'companies', 'completeness', 'hkiBrand'));
    }

    public function updateDetail(Request $request, $id)
    {
        $request->validate([
            'manufacture_id'                => 'nullable|exists:m_company,id',
            'notification_applicant_company' => 'nullable|string|max:255',
            'status_notif'                  => 'required|string',
            'nama_produk_final'             => 'nullable|string|max:255',
            'na_number'                     => 'nullable|string|max:100',
            'no_halal'                      => 'nullable|string|max:100',
            'no_kemenkes'                   => 'nullable|string|max:100',
            'status_pembayaran'             => 'nullable|in:sudah,belum',
            'status_harga'                  => 'nullable|in:acc,belum',
            'notes'                         => 'nullable|string',
            'na_number_start_date'          => 'nullable|date_format:Y-m-d',
            'na_number_end_date'            => 'nullable|date_format:Y-m-d',
            'na_number_attachment'          => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'no_halal_start_date'           => 'nullable|date_format:Y-m-d',
            'no_halal_end_date'             => 'nullable|date_format:Y-m-d',
            'no_halal_attachment'           => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'no_kemenkes_start_date'        => 'nullable|date_format:Y-m-d',
            'no_kemenkes_end_date'          => 'nullable|date_format:Y-m-d',
            'no_kemenkes_attachment'        => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'hki_number'                    => 'nullable|string|max:255',
            'hki_start_date'                => 'nullable|date_format:Y-m-d',
            'hki_expired_date'              => 'nullable|date_format:Y-m-d|after_or_equal:hki_start_date',
            'hki_attachment'                => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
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
        $messages[] = 'Status notifikasi berhasil diupdate';

        if ($item->purchaseOrder?->category?->code === 'HKI') {
            $brand = $item->brand ?: $item->purchaseOrder?->brand;

            if ($brand) {
                $brandData = [
                    'haki_number'      => $request->hki_number ?: null,
                    'hki_start_date'   => $request->hki_start_date ?: null,
                    'hki_expired_date' => $request->hki_expired_date ?: null,
                ];

                $oldAttachment = $brand->hki_attachment;
                $newAttachment = null;

                if ($request->hasFile('hki_attachment')) {
                    $newAttachment = FileHelper::saveFile(
                        $request->file('hki_attachment'),
                        'brands/hki',
                        'hki_attachment'
                    );
                    $brandData['hki_attachment'] = $newAttachment;
                }

                try {
                    $brand->update($brandData);
                } catch (\Throwable $e) {
                    if ($newAttachment) {
                        FileHelper::deleteFile($newAttachment);
                    }

                    throw $e;
                }

                if ($newAttachment && $oldAttachment) {
                    FileHelper::deleteFile($oldAttachment);
                }

                $messages[] = 'Data HKI brand berhasil diupdate';
            }
        }

        $company = $request->manufacture_id ? Company::find($request->manufacture_id) : null;
        
        $product = null;

        if ($item->formula_id) {
            $bpomProduct = BpomProduct::where('formula_id', $item->formula_id)->first();
            $bpomProductName = $bpomProduct ? $bpomProduct->product_name : null;
            
            $productApproval = ProductApproval::where('formula_id', $item->formula_id)->first();
            
            if ($productApproval && $company) {
                if (!$productApproval->manufacture_id) {
                    $productApproval->update(['manufacture_id' => $request->manufacture_id]);
                    $messages[] = 'Manufaktur berhasil diupdate di Product Approval';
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

                // Nama Produk Final: user bisa override nama BPOM. Update m_products.name dan catat history.
                $finalProductName = $request->nama_produk_final ?: null;
                if ($finalProductName && (!$product->name || $product->name != $finalProductName)) {
                    $updateData['name'] = $finalProductName;
                }

                if ($request->status_notif == 'APPROVED_REG' && $product->status != 'Selesai BPOM') {
                    $updateData['status'] = 'Selesai BPOM';
                }

                $validity = $this->buildValidityData($request, $product);
                $allUpdates = array_merge($updateData, $validity['data']);

                if (!empty($allUpdates)) {
                    $product->update($allUpdates);
                    $messages[] = 'Data produk berhasil diupdate';
                }

                // m_products = data terakhir; history hanya mencatat data yang berubah
                $this->recordProductHistory($product, $request, $updateData, $validity['history']);
                } else {
                    if ($request->status_notif == 'APPROVED_REG' && $request->na_number && $bpomProductName) {
                        $brand = $item->purchaseOrder->brand;
                        
                        if ($brand) {
                            $validity = $this->buildValidityData($request, null);
                            $finalProductName = $request->nama_produk_final ?: $bpomProductName;
                            $product = Product::create(array_merge([
                                'brand_id' => $brand->id,
                                'formulation_id' => $item->formula_id,
                                'name' => $finalProductName, 
                                'no_bpom' => $request->na_number,
                                'no_halal' => $request->no_halal,
                                'no_kemenkes' => $request->no_kemenkes,
                                'pendaftar_bpom' => $company ? $company->nama : null,
                                'notification_applicant_company' => $request->notification_applicant_company,
                                'status' => 'Selesai BPOM'
                            ], $validity['data']));
                            $messages[] = 'Produk baru berhasil dibuat dengan status "Selesai BPOM"';

                            $this->recordProductHistory($product, $request, [], $validity['history'], true);
                        }
                    }
                }
}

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

    private function buildValidityData(Request $request, ?Product $product): array
    {
        $data = [];
        $history = [];

        $map = [
            'bpom'     => ['start' => 'na_number_start_date', 'end' => 'na_number_end_date', 'file' => 'na_number_attachment', 'number' => 'na_number'],
            'halal'    => ['start' => 'no_halal_start_date', 'end' => 'no_halal_end_date', 'file' => 'no_halal_attachment', 'number' => 'no_halal'],
            'kemenkes' => ['start' => 'no_kemenkes_start_date', 'end' => 'no_kemenkes_end_date', 'file' => 'no_kemenkes_attachment', 'number' => 'no_kemenkes'],
        ];

        foreach ($map as $type => $fields) {
            $start = $request->input($fields['start']);
            $end   = $request->input($fields['end']);
            $entry = [
                'type'        => $type,
                'start_date'  => $start ?: null,
                'end_date'    => $end ?: null,
                'attachments' => null,
                'number'      => $request->input($fields['number']),
            ];

            if ($start) {
                $old = $product ? $product->{$type . '_start_date'} : null;
                $oldVal = $old ? $old->format('Y-m-d') : null;
                if ($oldVal !== $start) {
                    $data[$type . '_start_date'] = $start;
                }
            }

            if ($end) {
                $old = $product ? $product->{$type . '_end_date'} : null;
                $oldVal = $old ? $old->format('Y-m-d') : null;
                if ($oldVal !== $end) {
                    $data[$type . '_end_date'] = $end;
                }
            }

            if ($request->hasFile($fields['file'])) {
                $file = $request->file($fields['file']);
                $path = $file->store('products/validity/' . $type, 'public');
                $data[$type . '_attachment'] = $path;
                $entry['attachments'] = [[
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'url'  => asset('storage/' . $path),
                ]];
            }

            // Hanya catat ke history jika ada data masa berlaku yang diisi/berubah
            if (!empty($data[$type . '_start_date']) || !empty($data[$type . '_end_date']) || $entry['attachments']) {
                $history[] = $entry;
            }
        }

        return ['data' => $data, 'history' => $history];
    }

    /**
     * m_products = data terakhir; history mencatat data yang berubah:
     * 1 row snapshot field produk (jika ada field produk yang berubah / produk baru)
     * 1 row per tipe nomor (bpom/halal/kemenkes) yang masa berlakunya diisi/berubah (termasuk attachment)
     */
    private function recordProductHistory(Product $product, Request $request, array $fieldUpdates, array $validityHistory, bool $isNew = false): void
    {
        if ($isNew || !empty($fieldUpdates)) {
            ProductHistory::create([
                'product_id'   => $product->id,
                'formulation_id' => $product->formulation_id,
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

        foreach ($validityHistory as $entry) {
            $type = $entry['type'];
            $typeNo = [
                'bpom'     => $type === 'bpom' ? $entry['number'] : null,
                'halal'    => $type === 'halal' ? $entry['number'] : null,
                'kemenkes' => $type === 'kemenkes' ? $entry['number'] : null,
            ];

            ProductHistory::create([
                'product_id'   => $product->id,
                'type'         => $type,
                'formulation_id' => $product->formulation_id,
                'no_bpom'      => $typeNo['bpom'] ?? null,
                'no_halal'     => $typeNo['halal'] ?? null,
                'no_kemenkes'  => $typeNo['kemenkes'] ?? null,
                'status'       => $product->status,
                'name'         => $product->name,
                'changed_by'   => Auth::id(),
                'start_date'   => $entry['start_date'],
                'end_date'     => $entry['end_date'],
                'attachments'  => $entry['attachments'],
                'notes'        => 'Update masa berlaku No. ' . strtoupper($type)
                    . ' (' . ($entry['number'] ?: '-') . ')'
                    . ($request->notes ? ' - ' . $request->notes : ''),
            ]);
        }
    }

    private function renderStatusBadge($row): string
    {
        if (empty($row->status_notif)) {
            return '<span class="badge badge-warning">Belum Diproses</span>';
        }

        $statusName = $row->status_notif;
        $statusCode = $row->status_notif;

        if ($row->statusNotifAttribute) {
            $statusCode = $row->statusNotifAttribute->code;
        }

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

        return '<span class="badge ' . $badgeClass . '">' . $statusName . '</span>';
    }
}
