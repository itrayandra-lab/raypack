@extends('layouts.admin.app')
@section('title', 'View Purchase Order Internal')
@php
    // QR lokal (QRGenerateHelper) — tanpa CDN/API remote
    $qrOpts = ['size' => 300, 'ecc' => 'M', 'logo_ratio' => 0.2];
    $poQrMap = [];
    foreach ($purchaseOrder->signoffs as $poSo) {
        if ($poSo->verification_code) {
            $poQrMap[$poSo->verification_code] = qr_generate_data_uri(
                route('verification.verify', $poSo->verification_code),
                $qrOpts
            ) ?: '';
        }
    }
@endphp
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;align-items:center;justify-content:space-between;">
                <h3 class="panel-title">Purchase Order Internal Details</h3>
                <div id="cr-picker-wrap" style="display:none;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="font-size:12px;opacity:0.85;"><i class="fa fa-code-fork"></i> Lihat Perubahan:</span>
                        <select id="cr-picker" style="background:#fff;color:#333;border:1px solid rgba(255,255,255,0.5);border-radius:4px;padding:4px 8px;font-size:12px;cursor:pointer;min-width:280px;">
                            <option value="">— Data Saat Ini —</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">PO Number</th>
                                <td data-field="po_number">{{ $purchaseOrder->po_number }}</td>
                            </tr>
                            <tr>
                                <th>Date</th>
                                <td data-field="po_date">{{ $purchaseOrder->po_date->format('d F Y') }}</td>
                            </tr>
                            <tr>
                                <th>From</th>
                                <td>{{ $purchaseOrder->source ? $purchaseOrder->source->nama : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <td>
                                    @php
                                        $categoryBadgeClass = 'badge-default';
                                        if ($purchaseOrder->category) {
                                            switch($purchaseOrder->category->code) {
                                                case 'FG':
                                                    $categoryBadgeClass = 'badge-primary';
                                                    break;
                                                case 'ADMIN':
                                                    $categoryBadgeClass = 'badge-info';
                                                    break;
                                                case 'HKI':
                                                    $categoryBadgeClass = 'badge-warning';
                                                    break;
                                                case 'UJI':
                                                    $categoryBadgeClass = 'badge-success';
                                                    break;
                                                case 'HALAL':
                                                    $categoryBadgeClass = 'badge-info';
                                                    break;
                                                case 'REG':
                                                    $categoryBadgeClass = 'badge-success';
                                                    break;
                                                case 'PACK':
                                                    $categoryBadgeClass = 'badge-secondary';
                                                    break;
                                            }
                                        }
                                    @endphp
                                    <span class="badge {{ $categoryBadgeClass }}">{{ $purchaseOrder->category ? $purchaseOrder->category->name : '-' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>
                                    @php
                                        $statusBadgeClass = 'badge-default';
                                        if ($purchaseOrder->statusOrder) {
                                            switch($purchaseOrder->statusOrder->code) {
                                                case 'DRAFT_PO':
                                                    $statusBadgeClass = 'badge-secondary';
                                                    break;
                                                case 'CONFIRM_PO':
                                                    $statusBadgeClass = 'badge-primary';
                                                    break;
                                                case 'PENDING_PO':
                                                    $statusBadgeClass = 'badge-warning';
                                                    break;
                                                case 'PROCESS_PO':
                                                    $statusBadgeClass = 'badge-info';
                                                    break;
                                                case 'DONE_PO':
                                                    $statusBadgeClass = 'badge-success';
                                                    break;
                                                case 'SENT_PO':
                                                    $statusBadgeClass = 'badge-primary';
                                                    break;
                                                case 'CANCELED_PO':
                                                    $statusBadgeClass = 'badge-danger';
                                                    break;
                                            }
                                        }
                                    @endphp
                                    <span class="badge {{ $statusBadgeClass }}">{{ $purchaseOrder->statusOrder ? $purchaseOrder->statusOrder->name : '-' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>Surat Jalan</th>
                                <td>
                                    @if($sjDeliveryNotes->isNotEmpty())
                                        <span class="label label-success">
                                            <i class="fa fa-check-circle"></i>
                                            Sudah ada surat jalan ({{ $sjDeliveryNotes->count() }})
                                        </span>
                                        <div style="margin-top:5px;">
                                            @foreach($sjDeliveryNotes as $sj)
                                                <span style="display:inline-block;margin-right:10px;margin-bottom:3px;">
                                                    @can('view surat jalan')
                                                        <a href="{{ route('surat-jalan.show', $sj->id) }}" target="_blank" title="Lihat surat jalan {{ $sj->sj_no }}">
                                                            <i class="fa fa-file-text-o"></i> {{ $sj->sj_no }}
                                                        </a>
                                                    @else
                                                        <i class="fa fa-file-text-o"></i> {{ $sj->sj_no }}
                                                    @endcan
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="label label-default">
                                            <i class="fa fa-info-circle"></i> Belum ada surat jalan
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">Customer</th>
                                <td data-field="customer_id">{{ $purchaseOrder->customer ? $purchaseOrder->customer->full_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Supplier</th>
                                <td data-field="supplier_id">{{ $purchaseOrder->supplier ? $purchaseOrder->supplier->full_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Address</th>
                                <td>{{ $purchaseOrder->source ? $purchaseOrder->source->address : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Currency</th>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="well well-sm" style="margin-bottom:0; display:flex; justify-content:space-between; align-items:flex-start;">
                            <div style="flex:1;">
                                <strong><i class="fa fa-sticky-note-o"></i> Keterangan:</strong><br>
                                <span id="note-display" data-field="note">{{ $purchaseOrder->note ?: '-' }}</span>
                            </div>
                            <button type="button" class="btn btn-xs btn-primary" id="btn-edit-note" style="margin-left:10px;">
                                <i class="fa fa-pencil"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <br>

                <hr>
                <h4>Items</h4>
                @php
                    $catCode = $purchaseOrder->category->code ?? null;

                    // Struktur kolom item per kategori PO (urutan sesuai spesifikasi).
                    $columnMap = [
                        'FG'    => ['deskripsi', 'brand', 'product', 'netto', 'satuan', 'formulasi', 'qty', 'price', 'total'],
                        'ADMIN' => ['deskripsi', 'qty', 'price', 'total'],
                        'HKI'   => ['deskripsi', 'brand', 'qty', 'price', 'total'],
                        'UJI'   => ['deskripsi', 'brand', 'product', 'netto', 'satuan', 'formulasi', 'qty', 'price', 'total'],
                        'HALAL' => ['deskripsi', 'brand', 'product', 'formulasi', 'qty', 'price', 'total'],
                        'REG'   => ['deskripsi', 'brand', 'product', 'formulasi', 'qty', 'price', 'total'],
                        'CLS'   => ['deskripsi', 'qty', 'price', 'total'],
                        'KI'    => ['deskripsi', 'qty', 'price', 'total'],
                        'BB'    => ['deskripsi', 'product', 'qty', 'satuan', 'price', 'total'],
                        'KMS'   => ['deskripsi', 'product', 'qty', 'satuan', 'price', 'total'],
                        'PACK'  => ['deskripsi', 'product', 'qty', 'satuan', 'price', 'total'],
                        'ONG'   => ['deskripsi', 'qty', 'price', 'total'],
                    ];

                    $columns = $columnMap[$catCode] ?? $columnMap['FG'];

                    $canViewPrices = auth()->user()->can('view purchase order prices');
                    if (!$canViewPrices) {
                        $columns = array_values(array_diff($columns, ['price', 'total']));
                    }

                    // Marker surat jalan ditempatkan sebelum kolom harga agar footer total tetap sejajar.
                    $sjColumnPosition = array_search('qty', $columns, true);
                    $sjColumnPosition = $sjColumnPosition === false ? count($columns) : $sjColumnPosition + 1;
                    array_splice($columns, $sjColumnPosition, 0, ['surat_jalan']);

                    $columnLabels = [
                        'deskripsi' => 'Deskripsi',
                        'brand'     => 'Brand',
                        'product'   => $catCode === 'BB' ? 'Nama Bahan Baku'
                            : (in_array($catCode, ['KMS', 'PACK']) ? 'Nama Kemasan' : 'Product'),
                        'netto'     => 'Netto',
                        'satuan'    => 'Satuan',
                        'formulasi' => 'Formulasi',
                        'qty'         => 'Qty',
                        'surat_jalan' => 'Surat Jalan',
                        'price'       => 'Price',
                        'total'       => 'Total',
                    ];

                    // Jumlah kolom sebelum kolom Total (untuk colspan footer).
                    $totalIndex = array_search('total', $columns);
                    $footerColspan = $totalIndex === false ? count($columns) + 1 : $totalIndex + 1;

                    if (!function_exists('formatIndo')) {
                        function formatIndo($value) {
                            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
                        }
                    }
                @endphp
                <table class="table table-bordered" id="items-table">
                    <thead>
                        <tr>
                            <th width="4%">No</th>
                            @foreach($columns as $col)
                                <th>{{ $columnLabels[$col] ?? ucfirst($col) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchaseOrder->items as $index => $item)
                            <tr data-item-id="{{ $item->id }}">
                            <td class="text-center">{{ $index + 1 }}</td>
                            @php
                                $prodDisplay = match($item->item_type) {
                                    'INGREDIENT' => $item->ingredient?->ingredient_name ?? '',
                                    'PACKAGING' => $item->packaging ? \App\Models\PackagingType::formatDisplayName($item->packaging) : '',
                                    default => $item->product?->name ?? '',
                                };

                                // Deskripsi lama yang hanya berisi kode kategori dianggap kosong.
                                $descRaw = trim((string) $item->description);
                                $desc = ($descRaw !== '' && strtoupper($descRaw) !== strtoupper((string) $catCode)) ? $descRaw : '';
                                if ($desc === '') {
                                    $desc = match($catCode) {
                                        'UJI' => 'Uji',
                                        'HALAL' => 'Registrasi Halal',
                                        'HKI' => 'Pendaftaran Merek',
                                        'REG' => 'Notifikasi Produk',
                                        'KI' => 'Kunjungan Industri',
                                        'ONG' => 'Ongkir',
                                        default => '',
                                    };
                                }

                                $brandDisplay = $item->brand?->brand_name
                                    ?? $item->product?->brand?->brand_name
                                    ?? $purchaseOrder->brand?->brand_name
                                    ?? '-';

                                $nettoDisplay = $item->netto
                                    ? formatIndo($item->netto) . ' ' . ($item->uom->symbol ?? '')
                                    : '-';

                                $formulaDisplay = $item->formula?->formula_no ?? '';
                                $itemSjs = $sjByPoItem[$item->id] ?? collect();
                            @endphp
                            @foreach($columns as $col)
                                @switch($col)
                                    @case('deskripsi')
                                        <td data-field="description">{{ $desc ?: '-' }}</td>
                                        @break
                                    @case('brand')
                                        <td data-field="brand_id">{{ $brandDisplay }}</td>
                                        @break
                                    @case('product')
                                        <td data-field="product_id">
                                            {{ $prodDisplay ?: '-' }}
                                            @if($item->product && $item->product->no_bpom)
                                                <br><small class="text-muted">{{ $item->product->no_bpom }}</small>
                                            @endif
                                        </td>
                                        @break
                                    @case('netto')
                                        <td data-field="netto">{{ $nettoDisplay }}</td>
                                        @break
                                    @case('satuan')
                                        <td data-field="uom_id">{{ $item->uom->symbol ?? '-' }}</td>
                                        @break
                                    @case('formulasi')
                                        <td data-field="formula_id">
                                            @if($formulaDisplay)
                                                <small class="text-info"><i class="fa fa-flask"></i> {{ $formulaDisplay }}</small>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        @break
                                    @case('qty')
                                        <td data-field="qty">{{ formatIndo($item->qty) }}</td>
                                        @break
                                    @case('surat_jalan')
                                        <td data-field="surat_jalan">
                                            @if($itemSjs->isNotEmpty())
                                                @php
                                                    $sjTitles = $itemSjs->map(function ($sj) {
                                                        return $sj->sj_no . ' (' . $sj->status . ')';
                                                    })->implode(', ');
                                                @endphp
                                                <span class="label label-success" title="{{ $sjTitles }}">
                                                    <i class="fa fa-check-circle"></i>
                                                    Sudah ada
                                                    @if($itemSjs->count() > 1)
                                                        ({{ $itemSjs->count() }})
                                                    @endif
                                                </span>
                                                <div style="margin-top:4px;">
                                                    @foreach($itemSjs as $sj)
                                                        <span style="display:inline-block;margin-right:8px;margin-bottom:2px;">
                                                            @can('view surat jalan')
                                                                <a href="{{ route('surat-jalan.show', $sj->id) }}" target="_blank" title="Lihat surat jalan {{ $sj->sj_no }}">
                                                                    <small>{{ $sj->sj_no }}</small>
                                                                </a>
                                                            @else
                                                                <small>{{ $sj->sj_no }}</small>
                                                            @endcan
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="label label-default">
                                                    <i class="fa fa-info-circle"></i> Belum ada
                                                </span>
                                            @endif
                                        </td>
                                        @break
                                    @case('price')
                                        <td data-field="price_per_qty">{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                                        @break
                                    @case('total')
                                        <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                                        @break
                                @endswitch
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                    @if($canViewPrices && $totalIndex !== false)
                    <tfoot>
                        <tr>
                            <th colspan="{{ $footerColspan }}" class="text-right">Subtotal</th>
                            <th data-field="subtotal">{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->subtotal, 2, ',', '.') }}</th>
                        </tr>
                        <tr>
                            <th colspan="{{ $footerColspan }}" class="text-right">Tax ({{ $purchaseOrder->tax_status ? 'Yes' : 'No' }})</th>
                            <th>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->tax, 2, ',', '.') }}</th>
                        </tr>
                        <tr class="bg-primary" style="background-color: #f0f8ff;">
                            <th colspan="{{ $footerColspan }}" class="text-right">Grand Total</th>
                            <th data-field="grand_total" style="font-size: 16px;">{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->grand_total, 2, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                    @endif
                </table>

                {{-- ── Riwayat Invoice ─────────────────────────────────────── --}}
                <hr>
                <h4><i class="fa fa-file-text-o text-primary"></i> Riwayat Invoice</h4>
                @if($purchaseOrder->invoices->isEmpty())
                    <p class="text-muted text-center" style="padding:16px;">Belum ada invoice untuk PO ini.</p>
                @else
                <div class="table-responsive">
                    <table class="table table-bordered" style="font-size:13px;">
                        <thead>
                            <tr style="background:#f5f5f5;">
                                <th>No Invoice</th>
                                <th>Tipe</th>
                                <th>Tanggal</th>
                                <th>Jatuh Tempo</th>
                                @can('view purchase order price invoice')
                                <th>Grand Total</th>
                                <th>Dibayar</th>
                                <th>Sisa</th>
                                @endcan
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
@php
    // ── Alokasi DP dari Proforma ke FINAL (Opsi A: DP ke FINAL pertama dulu) ──
    $verifiedProformaPaid = $purchaseOrder->invoices
        ->where('type', 'PROFORMA')
        ->flatMap->paymentLogs
        ->whereNotNull('verified_at')
        ->sum('amount_paid');

    $remainingDp = $verifiedProformaPaid;
    $finalPaidMap = [];
    $dpMap = [];
    foreach ($purchaseOrder->invoices->sortBy(function($x){ return $x->created_at; }) as $finalInv) {
        if ($finalInv->type !== 'FINAL') continue;
        $direct = $finalInv->paymentLogs->whereNotNull('verified_at')->sum('amount_paid');
        $dpForThis = max(0, min($remainingDp, max(0, $finalInv->grand_total - $direct)));
        $remainingDp -= $dpForThis;
        $finalPaidMap[$finalInv->id] = $direct + $dpForThis;
        $dpMap[$finalInv->id] = $dpForThis;
    }
@endphp

@foreach($purchaseOrder->invoices as $inv)
                            <tr>
                                <td>
                                    <a href="{{ route('invoices.show', $inv->id) }}">
                                        <strong>{{ $inv->invoice_no }}</strong>
                                    </a>
                                </td>
                                <td>
                                    @if($inv->type === 'PROFORMA')
                                        <span class="label label-info">PROFORMA</span>
                                    @else
                                        <span class="label label-success">FINAL</span>
                                    @endif
                                </td>
                                <td>{{ $inv->created_at ? $inv->created_at->format('d/m/Y') : '-' }}</td>
                                <td>{{ $inv->due_date ? \Carbon\Carbon::parse($inv->due_date)->format('d/m/Y') : '-' }}</td>
                                @php
                                    if ($inv->type === 'PROFORMA') {
                                        $actualPaid = $inv->paymentLogs->whereNotNull('verified_at')->sum('amount_paid');
                                    } else {
                                        $actualPaid = $finalPaidMap[$inv->id] ?? 0;
                                    }
                                    $actualUnpaid = max(0, $inv->grand_total - $actualPaid);
                                @endphp
                                @can('view purchase order price invoice')
                                <td class="text-right">Rp {{ number_format($inv->grand_total, 0, ',', '.') }}</td>
                                <td>
                                    <div class="text-right">Rp {{ number_format($actualPaid, 0, ',', '.') }}</div>
                                    @if($inv->paymentLogs->isNotEmpty())
                                        <small class="text-muted" style="font-size:11px;">
                                            @foreach($inv->paymentLogs as $log)
                                                <div class="text-right">
                                                    {{ $log->created_at ? $log->created_at->format('d/m/Y') : '-' }}
                                                    : Rp {{ number_format($log->amount_paid, 0, ',', '.') }}
                                                    @if($log->verified_at)
                                                        <span class="text-success"><i class="fa fa-check"></i></span>
                                                    @else
                                                        <span class="text-warning"><i class="fa fa-clock-o"></i></span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </small>
                                    @endif
                                    @if($inv->type === 'FINAL' && ($dpMap[$inv->id] ?? 0) > 0)
                                        <small class="text-info" style="font-size:11px;">Termasuk DP dari proforma</small>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if($actualUnpaid > 0)
                                        <span class="text-danger">Rp {{ number_format($actualUnpaid, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-success">Rp 0</span>
                                    @endif
                                </td>
                                @endcan
                                <td>
                                    @if($inv->type === 'PROFORMA' && $inv->closed_at && $actualPaid <= 0)
                                        <span class="label label-info">SUDAH DITAGIHKAN DI FINAL</span>
                                        <div style="font-size:11px;margin-top:4px;">
                                            @if($inv->finalInvoice)
                                                Sisa tagihan sudah digabung ke
                                                <a href="{{ route('invoices.show', $inv->finalInvoice->id) }}">{{ $inv->finalInvoice->invoice_no }}</a>
                                            @else
                                                Sisa tagihan sudah digabung ke invoice FINAL
                                            @endif
                                        </div>
                                    @elseif($actualUnpaid <= 0 && $inv->grand_total > 0)
                                        <span class="label label-success">LUNAS</span>
                                    @elseif($actualPaid > 0)
                                        <span class="label label-warning">SEBAGIAN</span>
                                    @else
                                        <span class="label label-danger">BELUM BAYAR</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                {{-- ── Change Request Panel ──────────────────────────────────── --}}
                <hr>
                <div class="row">
                    <div class="col-md-12">
                        <h4><i class="fa fa-edit text-primary"></i> Riwayat Perubahan Data</h4>
                        <div id="cr-list">
                            <p class="text-muted text-center" style="padding:16px;"><i class="fa fa-spinner fa-spin"></i> Memuat...</p>
                        </div>
                    </div>
                </div>
                    <a href="{{ route($routePrefix . '.index') }}" class="btn btn-default">Back</a>
                    
                    @php
                        $user = Auth::user();
                        
                        // Determine mode based on type
                        $mode = ($type ?? 'in') === 'in' ? 'in' : 'out';
                        
                        // Permission checks - specific to workflow
                        $canEditPO = $user->can('edit purchase orders ' . $mode);
                        $canRequestEdit = $user->can('request edit purchase orders ' . $mode);
                        $canRequestCancel = $user->can('request cancel purchase orders ' . $mode);
                        $canApproveRequests = $user->can('approve purchase order requests');
                        $canConfirmPO = $user->can('confirm purchase orders ' . $mode);
                        $canProcessPO = $user->can('process purchase orders ' . $mode);
                        
                        $status = $purchaseOrder->statusOrder ? $purchaseOrder->statusOrder->code : '';
                        $hasActiveRequest = $purchaseOrder->activeRequest;
                        
                        $isApprovedEdit = $hasActiveRequest && 
                                          ($hasActiveRequest->typeAttribute->code ?? '') == 'REQ_TYPE_EDIT' && 
                                          ($hasActiveRequest->statusAttribute->code ?? '') == 'REQ_APPROVED';
                        
                        $hasPendingRequest = $hasActiveRequest && 
                                             ($hasActiveRequest->statusAttribute->code ?? '') == 'REQ_PENDING';
                    @endphp

                    {{-- 1. Request Handling (Finance reviews pending requests) --}}
                    @if($canApproveRequests && $hasPendingRequest)
                        <div class="alert alert-info" style="margin-top: 10px;">
                            <strong>Request Pending:</strong> {{ $hasActiveRequest->typeAttribute->name ?? '-' }} - Reason: {{ $hasActiveRequest->reason }}
                        </div>
                        <form action="{{ route($routePrefix . '.approve-finance', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                            @csrf
                            <button type="submit" class="btn btn-success" onclick="return confirm('Approve Request?')">Approve Request</button>
                        </form>
                        <form action="{{ route($routePrefix . '.reject-finance', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                            @csrf
                            <button type="submit" class="btn btn-danger" onclick="return confirm('Reject Request?')">Reject Request</button>
                        </form>
                    @endif

                    {{-- 2. Stage-based Buttons by Status --}}
                    @if($status === 'DRAFT_PO')
                        {{-- Finance can Confirm Draft to Confirmed --}}
                        @if($canConfirmPO)
                            <form action="{{ route($routePrefix . '.confirm', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Konfirmasi Purchase Order ini?')">Konfirmasi</button>
                            </form>
                            <form action="{{ route($routePrefix . '.reject', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Tolak Purchase Order ini?')">Tolak</button>
                            </form>
                        @endif

                        {{-- PPIC dapat set Draft → Pending --}}
                        @can('set pending purchase orders')
                            <button type="button" class="btn btn-warning btn-open-pending" data-url="{{ route($routePrefix . '.set-pending', $purchaseOrder->id) }}">Set Pending</button>
                        @endcan
                        
                    @elseif($status === 'CONFIRM_PO')
                        {{-- Marketing can Edit if request approved --}}
                        @if($canEditPO && $isApprovedEdit)
                            <a href="{{ route($routePrefix . '.edit', $purchaseOrder->id) }}" class="btn btn-primary">Edit (Approved)</a>
                        @endif
                        
                        {{-- PPIC can set to Pending --}}
                        @can('set pending purchase orders')
                            <button type="button" class="btn btn-warning btn-open-pending" data-url="{{ route($routePrefix . '.set-pending', $purchaseOrder->id) }}">Set Pending</button>
                        @endcan
                        
                        {{-- PPIC/Regis can Process (Confirmed → Process) --}}
                        @if($canProcessPO && !$hasPendingRequest)
                            <form action="{{ route($routePrefix . '.process', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-info" onclick="return confirm('Proses Purchase Order ini?')">Proses</button>
                            </form>
                        @endif

                        {{-- PPIC/Regis can Complete (Confirmed → Done) --}}
                        @if($canProcessPO && !$hasPendingRequest)
                            <form action="{{ route($routePrefix . '.complete', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-success" onclick="return confirm('Selesaikan Purchase Order ini?')">Selesai</button>
                            </form>
                        @endif
                        
                    @elseif($status === 'PENDING_PO')
                        {{-- PPIC can move from Pending to Confirmed --}}
                        @can('set pending purchase orders')
                            <form action="{{ route($routePrefix . '.confirm', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Konfirmasi Purchase Order ini?')">Konfirmasi</button>
                            </form>
                        @endcan
                    @elseif($status === 'PROCESS_PO')
                        {{-- PPIC can set to Pending from Process --}}
                        @can('set pending purchase orders')
                            <button type="button" class="btn btn-warning btn-open-pending" data-url="{{ route($routePrefix . '.set-pending', $purchaseOrder->id) }}">Set Pending</button>
                        @endcan
                        
                        {{-- PPIC/Regis can Complete (Process → Done) --}}
                        @if($canProcessPO)
                            <form action="{{ route($routePrefix . '.complete', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-success" onclick="return confirm('Selesaikan Purchase Order ini?')">Selesai</button>
                            </form>
                        @endif
                        
                    @elseif($status === 'DONE_PO')
                        {{-- PPIC can Send (Done → Sent) --}}
                        {{-- @can('send purchase orders')
                            <form action="{{ route($routePrefix . '.send', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Kirim Purchase Order ini?')"><i class="fa fa-truck"></i> Kirim</button>
                            </form>
                        @endcan --}}

                    @elseif(in_array($status, ['CANCELED_PO', 'CANCEL_PO']))
                        {{-- PO yang dibatalkan bisa dikonfirmasi ulang --}}
                        @if($canConfirmPO)
                            <div class="alert alert-warning" style="margin-top: 10px;">
                                <strong>Perhatian:</strong> Purchase Order ini berstatus <strong>Batal</strong>. Anda dapat mengkonfirmasi ulang untuk mengaktifkannya kembali.
                            </div>
                            <form action="{{ route($routePrefix . '.confirm', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Konfirmasi ulang Purchase Order yang dibatalkan ini?')">Konfirmasi Ulang</button>
                            </form>
                        @endif
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>

{{-- Section Tanda Tangan --}}
<div class="row" style="margin-top: 20px;">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h4 class="panel-title"><i class="fa fa-pencil-square-o"></i> Tanda Tangan</h4>
            </div>
            <div class="panel-body">
                <table class="table table-bordered text-center">
                    <thead>
                        <tr style="background:#f5f5f5;">
                            <th class="text-center" style="padding:15px;">Dibuat Oleh</th>
                            <th class="text-center" style="padding:15px;">{{ auth()->user()->division_name ?? 'Finance' }}</th>
                            <th class="text-center" style="padding:15px;">Customer</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            {{-- Dibuat Oleh --}}
                            <td style="width:33%; padding:20px; vertical-align:top;">
                                <div style="min-height:120px;">
                                    <strong>{{ $purchaseOrder->creator->name ?? '-' }}</strong><br>
                                    <small class="text-muted">{{ $purchaseOrder->created_at->format('d/m/Y H:i') }}</small>
                                </div>
                            </td>

                            {{-- Divisi User --}}
                            @php
                                $userDivision    = auth()->user()->division_name ?? 'Finance';
                                $financeSignoff  = $purchaseOrder->signoffs->where('role', $userDivision)->first();
                            @endphp
                            <td style="width:33%; padding:20px; vertical-align:top;">
                                @if($financeSignoff && $financeSignoff->sign_status === 'approved')
                                    <div style="min-height:120px; text-align:center;">
                                        <div class="qr-signoff-box"
                                             data-code="{{ $financeSignoff->verification_code }}"
                                             style="display:inline-block; padding:6px; border:2px solid #ddd; border-radius:4px; background:white; cursor:pointer;"
                                             title="Klik untuk lihat detail">{!! $poQrMap[$financeSignoff->verification_code] ? '<img src="' . $poQrMap[$financeSignoff->verification_code] . '" alt="QR" width="100" height="100">' : '' !!}</div>
                                        <div style="margin-top:8px;">
                                            <strong>{{ $financeSignoff->signedBy->name ?? '-' }}</strong><br>
                                            <small class="text-muted">{{ $financeSignoff->signedBy->division_name ?? '' }}</small><br>
                                            <small class="text-muted">{{ $financeSignoff->signed_at->format('d/m/Y H:i') }}</small>
                                        </div>
                                    </div>
                                @elseif($financeSignoff && $financeSignoff->sign_status === 'rejected')
                                    <span class="badge badge-danger">Ditolak</span>
                                    @if($financeSignoff->note)<br><small>{{ $financeSignoff->note }}</small>@endif
                                @else
                                    <div style="padding:20px 0;">
                                        <button class="btn btn-success btn-sm btn-sign"
                                                data-signoff-id="{{ $financeSignoff->id ?? '' }}"
                                                data-role="finance"
                                                data-po-id="{{ $purchaseOrder->id }}">
                                            <i class="fa fa-pencil"></i> Tanda Tangan
                                        </button>
                                    </div>
                                @endif
                            </td>

                            {{-- Customer --}}
                            @php
                                $customerSignoff = $purchaseOrder->signoffs->where('role', 'customer')->first();
                            @endphp
                            <td style="width:33%; padding:20px; vertical-align:top;">
                                @if($customerSignoff && $customerSignoff->sign_status === 'approved')
                                    <div style="min-height:120px; text-align:center;">
                                        <div class="qr-signoff-box"
                                             data-code="{{ $customerSignoff->verification_code }}"
                                             style="display:inline-block; padding:6px; border:2px solid #ddd; border-radius:4px; background:white; cursor:pointer;"
                                             title="Klik untuk lihat detail">{!! $poQrMap[$customerSignoff->verification_code] ? '<img src="' . $poQrMap[$customerSignoff->verification_code] . '" alt="QR" width="100" height="100">' : '' !!}</div>
                                        <div style="margin-top:8px;">
                                            <strong>{{ $customerSignoff->signed_name ?? '-' }}</strong><br>
                                            <small class="text-muted">{{ $customerSignoff->signed_at->format('d/m/Y H:i') }}</small>
                                        </div>
                                    </div>
                                @elseif($customerSignoff && $customerSignoff->sign_status === 'rejected')
                                    <span class="badge badge-danger">Ditolak</span>
                                    @if($customerSignoff->note)<br><small>{{ $customerSignoff->note }}</small>@endif
                                @else
                                    <div style="padding:20px 0;">
                                        <button class="btn btn-primary btn-sm" id="btnGenerateCustomerLink"
                                                data-po-id="{{ $purchaseOrder->id }}">
                                            <i class="fa fa-link"></i> Generate Link Customer
                                        </button>
                                        <div id="customerLinkContainer" style="display:none; margin-top:10px;">
                                            <div class="input-group input-group-sm">
                                                <input type="text" id="customerLinkInput" class="form-control" readonly style="font-size:11px;">
                                                <span class="input-group-btn">
                                                    <button class="btn btn-default" id="btnCopyLink" type="button">
                                                        <i class="fa fa-copy"></i>
                                                    </button>
                                                </span>
                                            </div>
                                            <small class="text-muted">Share link ini ke customer</small>
                                        </div>
                                        <hr style="margin:10px 0;">
                                        <button class="btn btn-success btn-sm btn-sign"
                                                data-signoff-id="{{ $customerSignoff->id ?? '' }}"
                                                data-role="customer"
                                                data-po-id="{{ $purchaseOrder->id }}"
                                                data-customer-name="{{ trim(($purchaseOrder->customer?->greeting ? $purchaseOrder->customer->greeting . ' ' : '') . ($purchaseOrder->customer?->nama_customer ?? '')) }}">
                                            <i class="fa fa-pencil"></i> Tanda Tangan Langsung
                                        </button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Tanda Tangan --}}
<div class="modal fade" id="signModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Tanda Tangan</h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="sign_signoff_id">
                <input type="hidden" id="sign_po_id">
                <input type="hidden" id="sign_role">
                <div class="form-group" id="customer_name_group" style="display:none;">
                    <label>Nama Customer <span class="text-danger">*</span></label>
                    <input type="text" id="sign_customer_name" class="form-control" placeholder="Nama lengkap customer">
                </div>
                <div class="form-group">
                    <label>Catatan (opsional)</label>
                    <textarea id="sign_note" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="btnSignReject"><i class="fa fa-times"></i> Tolak</button>
                <button type="button" class="btn btn-success" id="btnSignApprove"><i class="fa fa-check"></i> Setuju & Tanda Tangan</button>
            </div>
        </div>
    </div>
</div>

{{-- Request Modal --}}
<div class="modal fade" id="requestModal" tabindex="-1" role="dialog" aria-labelledby="requestModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="requestModalLabel">Ajukan Request</h4>
            </div>
            <form id="requestForm">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="purchase_order_id" id="req_po_id">
                    <input type="hidden" name="type" id="req_type">
                    <div class="form-group">
                        <label for="reason">Alasan <span class="text-danger">*</span></label>
                        <textarea name="reason" id="reason" class="form-control" rows="4" required placeholder="Masukkan alasan request..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitRequest">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Keterangan --}}
<div class="modal fade" id="noteModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-sticky-note-o"></i> Edit Keterangan</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea id="note-input" class="form-control" rows="4" placeholder="Catatan tambahan untuk purchase order ini">{{ $purchaseOrder->note }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnSaveNote"><i class="fa fa-save"></i> Simpan</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Set Pending --}}
<div class="modal fade" id="pendingModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-clock-o"></i> Set Purchase Order ke Pending</h4>
            </div>
            <form id="pendingForm">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Keterangan / Note</label>
                        <textarea id="pending-note" class="form-control" rows="4" placeholder="Catatan untuk purchase order ini (mengisi/memperbarui field note PO)">{{ $purchaseOrder->note }}</textarea>
                    </div>
                    <div class="alert alert-warning" style="margin-bottom:0;">
                        <i class="fa fa-info-circle"></i> PO akan di-set ke status <strong>Pending</strong>.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning" id="btnSetPending"><i class="fa fa-clock-o"></i> Set Pending</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Detail Perubahan --}}
<div class="modal fade" id="crDetailModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-code-fork"></i> Detail Perubahan</h4>
            </div>
            <div class="modal-body" id="crDetailBody">
                <p class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i> Memuat...</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.cr-detail-row { border-bottom: 1px solid #f0f0f0; padding: 6px 0; font-size: 13px; }
.cr-old { color: #e74c3c; text-decoration: line-through; }
.cr-new { color: #27ae60; font-weight: 600; }
</style>
@endpush

@push('scripts')
<script>
    function escHtml(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    $(document).ready(function() {
        // ── Load change requests untuk PO ini ─────────────────────────────────
        var PO_ID = {{ $purchaseOrder->id }};
        var CSRF  = '{{ csrf_token() }}';
        var PO_ITEM_COLUMNS = @json($columns);

        function loadChangeRequests() {
            $.get('{{ url("portal/po-change-requests") }}', { purchase_order_id: PO_ID })
                .done(function(data) {
                    var $list = $('#cr-list');
                    $list.empty();

                    // Populate dropdown picker
                    var $picker = $('#cr-picker');
                    $picker.find('option:not(:first)').remove();

                    if (!data.length) {
                        $list.html('<p class="text-muted text-center" style="padding:12px;">Belum ada riwayat perubahan.</p>');
                        return;
                    }

                    // Tabel riwayat
                    var tableHtml = '<table class="table table-bordered table-condensed" style="font-size:13px;">'
                        + '<thead><tr>'
                        + '<th>Status</th><th>Diajukan Oleh</th><th>Tanggal Pengajuan</th>'
                        + '<th>Disetujui/Ditolak Oleh</th><th>Tanggal Review</th>'
                        + '<th>Aksi</th>'
                        + '</tr></thead><tbody>';

                    var pendingCount = data.filter(function(cr) { return cr.status === 'pending'; }).length;

                    data.forEach(function(cr) {
                        var statusBadge = {
                            pending:  '<span class="badge badge-warning">Menunggu</span>',
                            approved: '<span class="badge badge-success">Disetujui</span>',
                            rejected: '<span class="badge badge-danger">Ditolak</span>',
                        }[cr.status] || cr.status;

                        var actionCell = '<button class="btn btn-info btn-xs btn-cr-view" data-id="' + cr.id + '" style="margin-right:4px;"><i class="fa fa-eye"></i> Lihat</button>';

                        @if(Auth::user()->can('approve po header changes') || Auth::user()->can('approve po item changes'))
                        if (cr.status === 'pending') {
                            var canApprove = (cr.scope === 'header' && {{ Auth::user()->can('approve po header changes') ? 'true' : 'false' }})
                                          || (cr.scope === 'item'   && {{ Auth::user()->can('approve po item changes') ? 'true' : 'false' }})
                                          || (cr.scope === 'mixed'  && {{ (Auth::user()->can('approve po header changes') && Auth::user()->can('approve po item changes')) ? 'true' : 'false' }});
                            if (canApprove) {
                                actionCell += '<button class="btn btn-success btn-xs btn-cr-approve" data-id="' + cr.id + '" style="margin-right:4px;"><i class="fa fa-check"></i> Setujui</button>'
                                    + '<button class="btn btn-danger btn-xs btn-cr-reject" data-id="' + cr.id + '"><i class="fa fa-times"></i> Tolak</button>';
                            }
                        }
                        @endif

                        tableHtml += '<tr>'
                            + '<td>' + statusBadge + '</td>'
                            + '<td>' + (cr.requested_by || '-') + '</td>'
                            + '<td>' + (cr.created_at || '-') + '</td>'
                            + '<td>' + (cr.reviewed_by || '-') + '</td>'
                            + '<td>' + (cr.reviewed_at || '-') + '</td>'
                            + '<td>' + actionCell + '</td>'
                            + '</tr>';

                        // Tambah ke dropdown picker
                        var statusIcon = { pending: '⏳', approved: '✅', rejected: '❌' }[cr.status] || '';
                        $picker.append('<option value="' + cr.id + '" data-cr=\'' + JSON.stringify(cr) + '\'>'
                            + statusIcon + ' ' + cr.scope.toUpperCase() + ' · ' + cr.requested_by + ' · ' + cr.created_at
                            + '</option>');
                    });

                    tableHtml += '</tbody></table>';

                    @if(Auth::user()->can('approve po header changes') || Auth::user()->can('approve po item changes'))
                    if (pendingCount > 1) {
                        tableHtml += '<button class="btn btn-success btn-sm" id="btn-approve-all" style="margin-bottom:8px;">'
                            + '<i class="fa fa-check-double"></i> Setujui Semua (' + pendingCount + ')</button>';
                    }
                    @endif

                    $list.html(tableHtml);

                    // Tampilkan picker
                    $('#cr-picker-wrap').show();
                });
        }

        // ── Inline diff via picker ────────────────────────────────────────────
        $('#cr-picker').on('change', function() {
            // Reset semua highlight dulu
            $('[data-field]').each(function() {
                var $td = $(this);
                var orig = $td.data('original-html');
                if (orig !== undefined) $td.html(orig);
            });
            $('[data-item-id] [data-field]').each(function() {
                var $td = $(this);
                var orig = $td.data('original-html');
                if (orig !== undefined) $td.html(orig);
            });

            var selected = $(this).find('option:selected');
            if (!selected.val()) {
                $('tr.cr-new-item-row').remove();
                return;
            }

            var cr;
            try { cr = JSON.parse(selected.attr('data-cr')); } catch(e) { return; }

            cr.details.forEach(function(d) {
                var newVal = (d.new_value !== null && d.new_value !== '') ? d.new_value : '—';
                var oldVal = (d.old_value !== null && d.old_value !== '') ? d.old_value : '—';

                if (d.scope === 'header') {
                    var $td = $('[data-field="' + d.field_name + '"]').not('[data-item-id] *');
                    if (!$td.length) return;
                    if ($td.data('original-html') === undefined) $td.data('original-html', $td.html());

                    var displayVal;
                    if (d.field_name === 'subtotal' || d.field_name === 'grand_total') {
                        var formatted = parseFloat(newVal).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        var color = d.field_name === 'grand_total' ? '#e74c3c' : '#27ae60';
                        displayVal = '<span style="color:' + color + ';font-weight:700;">IDR ' + formatted + '</span>';
                    } else if (d.field_name === 'note') {
                        displayVal = '<span style="color:#27ae60;font-weight:700;">' + escHtml(newVal) + '</span>'
                            + '<br><small class="text-muted" style="text-decoration:line-through;color:#e74c3c !important;">Sebelumnya: ' + escHtml(oldVal) + '</small>';
                    } else {
                        displayVal = '<span style="color:#27ae60;font-weight:700;">' + newVal + '</span>';
                    }
                    $td.html(displayVal);
                } else if (d.scope === 'item' && d.item_id) {
                    // Cek apakah ini penghapusan item
                    if (d.field_name === '_deleted' && d.new_value == true) {
                        var $row = $('tr[data-item-id="' + d.item_id + '"]');
                        if ($row.length) {
                            // Tandai row sebagai dihapus
                            $row.css({
                                'background': '#ffebee',
                                'text-decoration': 'line-through',
                                'opacity': '0.6',
                                'border': '2px solid #e74c3c'
                            });
                            // Tambahkan badge "DIHAPUS"
                            var $firstTd = $row.find('td:first');
                            if (!$firstTd.find('.badge-deleted').length) {
                                $firstTd.prepend('<span class="badge badge-danger badge-deleted" style="margin-right:5px;"><i class="fa fa-trash"></i> DIHAPUS</span><br>');
                            }
                        }
                        return;
                    }
                    
                    var $row = $('tr[data-item-id="' + d.item_id + '"]');
                    var $td = $row.find('[data-field="' + d.field_name + '"]');
                    if (!$td.length) return;
                    if ($td.data('original-html') === undefined) $td.data('original-html', $td.html());

                    var displayVal;
                    if (d.field_name === 'formula_id') {
                        var parts = newVal.split(' — ');
                        var formulaNo   = parts[0] || newVal;
                        var productName = parts[1] || '';
                        displayVal = (productName ? '<strong style="color:#27ae60;">' + productName + '</strong><br>' : '')
                            + '<small class="text-info" style="color:#27ae60 !important;font-weight:700;"><i class="fa fa-flask"></i> ' + formulaNo + '</small>';
                    } else if (d.field_name === 'description') {
                        var origHtml = $td.data('original-html');
                        var productPart = origHtml.includes(' - ') ? origHtml.substring(origHtml.indexOf(' - ')) : '';
                        displayVal = '<span style="color:#27ae60;font-weight:700;">' + newVal + '</span>' + productPart;
                    } else {
                        displayVal = '<span style="color:#27ae60;font-weight:700;">' + newVal + '</span>';
                    }
                    $td.html(displayVal);
                }
            });

            // Tampilkan item baru (item_id = null) sebagai baris tambahan di tabel items
            var newItemDetails = cr.details.filter(function(d) { return d.scope === 'item' && d.item_id === null; });
            $('tr.cr-new-item-row').remove();
            if (newItemDetails.length) {
                // Kelompokkan detail per item baru: pakai group_key bila ada, jika tidak
                // (data lama) mulai item baru setiap kali field yang sama muncul lagi.
                var newItemGroups = [];
                var newItemByKey = {};
                var currentNewItem = null;
                newItemDetails.forEach(function(d) {
                    if (d.group_key) {
                        if (!newItemByKey[d.group_key]) {
                            newItemByKey[d.group_key] = {};
                            newItemGroups.push(newItemByKey[d.group_key]);
                        }
                        newItemByKey[d.group_key][d.field_name] = d.new_value;
                    } else {
                        if (!currentNewItem || Object.prototype.hasOwnProperty.call(currentNewItem, d.field_name)) {
                            currentNewItem = {};
                            newItemGroups.push(currentNewItem);
                        }
                        currentNewItem[d.field_name] = d.new_value;
                    }
                });

                newItemGroups.forEach(function(newItemFields, newItemIndex) {

                var qty       = newItemFields['qty'] || '-';
                var price     = newItemFields['price_per_qty'] ? 'IDR ' + parseInt(newItemFields['price_per_qty']).toLocaleString('id-ID') : '-';
                var formulaId = newItemFields['formula_id'] || '';
                var productId = newItemFields['product_id'] || '';
                var netto     = newItemFields['netto'] || '-';
                var uomId     = newItemFields['uom_id'] || '-';

                var total = (newItemFields['qty'] && newItemFields['price_per_qty'])
                    ? 'IDR ' + (parseInt(newItemFields['qty']) * parseFloat(newItemFields['price_per_qty'])).toLocaleString('id-ID')
                    : '—';

                var formulaParts = String(formulaId).split(' — ');
                var formulaNo = formulaParts[0] || '';
                var formulaProduct = formulaParts[1] || '';
                var productCell = formulaId
                    ? (formulaProduct ? '<strong>' + escHtml(formulaProduct) + '</strong><br>' : '')
                      + '<small class="text-info"><i class="fa fa-flask"></i> ' + escHtml(formulaNo) + '</small>'
                    : (productId ? 'Produk #' + escHtml(productId) : '-');

                var newCells = '';
                PO_ITEM_COLUMNS.forEach(function(col) {
                    switch (col) {
                        case 'deskripsi':
                            newCells += '<td><small class="text-success"><i class="fa fa-plus-circle"></i> Item Baru (menunggu persetujuan)</small></td>';
                            break;
                        case 'product':
                            newCells += '<td>' + productCell + '</td>';
                            break;
                        case 'netto':
                            newCells += '<td>' + netto + '</td>';
                            break;
                        case 'satuan':
                            newCells += '<td>UOM #' + uomId + '</td>';
                            break;
                        case 'formulasi':
                            newCells += '<td>' + (formulaId ? '<small class="text-info"><i class="fa fa-flask"></i> ' + escHtml(formulaNo) + '</small>' : '-') + '</td>';
                            break;
                        case 'qty':
                            newCells += '<td>' + qty + '</td>';
                            break;
                        case 'surat_jalan':
                            newCells += '<td><span class="label label-default">Belum ada</span></td>';
                            break;
                        case 'price':
                            newCells += '<td>' + price + '</td>';
                            break;
                        case 'total':
                            newCells += '<td>' + total + '</td>';
                            break;
                        default:
                            newCells += '<td>-</td>';
                    }
                });

                var $tbody = $('#items-table tbody');
                $tbody.append(
                    '<tr class="cr-new-item-row" style="background:#eafaf1;border:2px dashed #27ae60;">'
                    + '<td class="text-center"><span class="label label-success"><i class="fa fa-plus"></i> ' + (newItemIndex + 1) + '</span></td>'
                    + newCells
                    + '</tr>'
                );
                });
            }
        });

        loadChangeRequests();

        // ── Lihat Perubahan dari tabel ────────────────────────────────────────
        $(document).on('click', '.btn-cr-view', function() {
            var id = $(this).data('id');
            var $picker = $('#cr-picker');
            $picker.val(id).trigger('change');
            $('html, body').animate({ scrollTop: 0 }, 400);

            // Show detail modal
            $.get('{{ url("portal/po-change-requests") }}/' + id)
                .done(function(cr) {
                    var html = '<table class="table table-bordered table-condensed" style="font-size:13px;">'
                        + '<thead><tr><th>Field</th><th class="text-danger">Nilai Lama</th><th class="text-success">Nilai Baru</th></tr></thead><tbody>';

                    if (!cr.details || !cr.details.length) {
                        html += '<tr><td colspan="3" class="text-center text-muted">Tidak ada detail perubahan</td></tr>';
                    } else {
                        var newItemNo = 0;
                        var seenNewKeys = {};
                        var currentNewFields = {};
                        cr.details.forEach(function(d) {
                            // Beri judul grup untuk item baru agar tidak tercampur antar item.
                            if (d.scope === 'item' && d.item_id === null) {
                                var startNewItem = false;
                                if (d.group_key) {
                                    if (!seenNewKeys[d.group_key]) { seenNewKeys[d.group_key] = true; startNewItem = true; }
                                } else if (Object.prototype.hasOwnProperty.call(currentNewFields, d.field_name)) {
                                    startNewItem = true;
                                }
                                if (startNewItem) {
                                    newItemNo++;
                                    currentNewFields = {};
                                    html += '<tr><td colspan="3" style="background:#eafaf1;"><strong><i class="fa fa-plus-circle text-success"></i> Item Baru #' + newItemNo + '</strong></td></tr>';
                                }
                                currentNewFields[d.field_name] = d.new_value;
                            }

                            var oldVal = (d.old_value !== null && d.old_value !== '') ? escHtml(d.old_value) : '<em class="text-muted">(kosong)</em>';
                            var newVal = (d.new_value !== null && d.new_value !== '') ? escHtml(d.new_value) : '<em class="text-muted">(kosong)</em>';
                            html += '<tr>'
                                + '<td><strong>' + (d.field_label || d.field_name) + '</strong></td>'
                                + '<td class="text-danger" style="text-decoration:line-through;">' + oldVal + '</td>'
                                + '<td class="text-success" style="font-weight:600;">' + newVal + '</td>'
                                + '</tr>';
                        });
                    }

                    html += '</tbody></table>';
                    $('#crDetailBody').html(html);
                    $('#crDetailModal').modal('show');
                })
                .fail(function() {
                    $('#crDetailBody').html('<p class="text-danger text-center">Gagal memuat detail perubahan.</p>');
                    $('#crDetailModal').modal('show');
                });
        });

        // ── Approve All ───────────────────────────────────────────────────────
        $(document).on('click', '#btn-approve-all', function() {
            Swal.fire({ title: 'Setujui semua perubahan pending?', icon: 'question', showCancelButton: true,
                confirmButtonText: 'Ya, Setujui Semua', cancelButtonText: 'Batal' })
            .then(function(r) {
                if (!r.isConfirmed) return;
                $.post('{{ url("portal/po-change-requests/approve-all") }}',
                    { _token: CSRF, purchase_order_id: PO_ID })
                    .done(function(res) {
                        Swal.fire('Berhasil', res.message, 'success').then(function() { location.reload(); });
                    })
                    .fail(function(xhr) { Swal.fire('Error', xhr.responseJSON?.message || 'Gagal', 'error'); });
            });
        });

        // ── Approve ───────────────────────────────────────────────────────────
        $(document).on('click', '.btn-cr-approve', function() {
            var id = $(this).data('id');
            Swal.fire({ title: 'Setujui perubahan ini?', icon: 'question', showCancelButton: true,
                confirmButtonText: 'Ya, Setujui', cancelButtonText: 'Batal' })
            .then(function(r) {
                if (!r.isConfirmed) return;
                $.post('{{ url("portal/po-change-requests") }}/' + id + '/approve', { _token: CSRF })
                    .done(function(res) {
                        Swal.fire('Berhasil', res.message, 'success').then(function() { location.reload(); });
                    })
                    .fail(function(xhr) { Swal.fire('Error', xhr.responseJSON?.message || 'Gagal', 'error'); });
            });
        });

        // ── Reject ────────────────────────────────────────────────────────────
        $(document).on('click', '.btn-cr-reject', function() {
            var id = $(this).data('id');
            Swal.fire({ title: 'Tolak perubahan', input: 'textarea', inputLabel: 'Alasan penolakan',
                inputPlaceholder: 'Tulis alasan...', inputAttributes: { required: true },
                showCancelButton: true, confirmButtonText: 'Tolak', confirmButtonColor: '#e74c3c',
                cancelButtonText: 'Batal', preConfirm: function(val) {
                    if (!val) Swal.showValidationMessage('Alasan wajib diisi');
                    return val;
                }
            }).then(function(r) {
                if (!r.isConfirmed) return;
                $.post('{{ url("portal/po-change-requests") }}/' + id + '/reject',
                    { _token: CSRF, notes: r.value })
                    .done(function(res) {
                        Swal.fire('Ditolak', res.message, 'info').then(function() { location.reload(); });
                    })
                    .fail(function(xhr) { Swal.fire('Error', xhr.responseJSON?.message || 'Gagal', 'error'); });
            });
        });

        $('.btn-ajukan').on('click', function() {
            const id = $(this).data('id');
            const type = $(this).data('type');
            $('#req_po_id').val(id);
            $('#req_type').val(type);
            $('#requestModalLabel').text('Ajukan ' + (type === 'edit' ? 'Edit' : 'Cancel') + ' PO');
            $('#reason').val('');
            $('#requestModal').modal('show');
        });

        $('#requestForm').on('submit', function(e) {
            e.preventDefault();
            const btn = $('#btnSubmitRequest');
            btn.prop('disabled', true).text('Submitting...');

            $.ajax({
                url: "{{ route($routePrefix . '.requests.store') }}",
                type: "POST",
                data: $(this).serialize(),
                success: function(response) {
                    $('#requestModal').modal('hide');
                    Swal.fire('Success', response.success, 'success').then(() => {
                        location.reload();
                    });
                },
                error: function(xhr) {
                    Swal.fire('Error', xhr.responseJSON.message || 'Something went wrong', 'error');
                },
                complete: function() {
                    btn.prop('disabled', false).text('Submit Request');
                }
            });
        });
    });

    function deleteData(id) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, cancel it!'
        }).then((result) => {
            if (result.isConfirmed) {
                
                $.ajax({
                    url: "{{ url('portal/purchase-orders/internal') }}/" + id,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        window.location.href = "{{ route($routePrefix . '.index') }}";
                    },
                    error: function(xhr) {
                        Swal.fire('Error!', 'Something went wrong.', 'error');
                    }
                });
            }
        })
    }
</script>

<script>
// QR sudah digenerate server-side (QRGenerateHelper) — tanpa CDN/API remote
$(document).on('click', '.qr-signoff-box', function() {
    const code = $(this).data('code');
    window.open('/verify/' + code, '_blank');
});

// PO Signoff
$(document).on('click', '.btn-sign', function() {
    const signoffId = $(this).data('signoff-id');
    const poId      = $(this).data('po-id');
    const role      = $(this).data('role');

    $('#sign_signoff_id').val(signoffId);
    $('#sign_po_id').val(poId);
    $('#sign_role').val(role);
    $('#sign_note').val('');
    $('#sign_customer_name').val('');

    if (role === 'customer') {
        $('#customer_name_group').show();
        $('#sign_customer_name').prop('required', true);
        $('#sign_customer_name').val($(this).data('customer-name') || '');
    } else {
        $('#customer_name_group').hide();
        $('#sign_customer_name').prop('required', false);
    }

    if (!signoffId) {
        $.post('/portal/purchase-orders-in/' + poId + '/signoffs/0/sign', {
            _token: '{{ csrf_token() }}',
            action: 'approve'
        }).done(function(res) {
            if (res.success) location.reload();
            else alert(res.message);
        });
        return;
    }

    $('#signModal').modal('show');
});

$('#btnSignApprove').on('click', function() {
    const signoffId    = $('#sign_signoff_id').val();
    const poId         = $('#sign_po_id').val();
    const role         = $('#sign_role').val();
    const customerName = $('#sign_customer_name').val().trim();

    if (role === 'customer' && !customerName) {
        alert('Nama customer harus diisi');
        return;
    }

    $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

    $.post('/portal/purchase-orders-in/' + poId + '/signoffs/' + signoffId + '/sign', {
        _token: '{{ csrf_token() }}',
        action: 'approve',
        note: $('#sign_note').val(),
        customer_name: customerName
    }).done(function(res) {
        if (res.success) { $('#signModal').modal('hide'); location.reload(); }
        else { alert(res.message); $('#btnSignApprove').prop('disabled', false).html('<i class="fa fa-check"></i> Setuju & Tanda Tangan'); }
    });
});

$('#btnSignReject').on('click', function() {
    const note = $('#sign_note').val().trim();
    if (!note) { alert('Catatan penolakan harus diisi'); return; }
    if (!confirm('Yakin ingin menolak?')) return;

    const signoffId = $('#sign_signoff_id').val();
    const poId      = $('#sign_po_id').val();

    $.post('/portal/purchase-orders-in/' + poId + '/signoffs/' + signoffId + '/sign', {
        _token: '{{ csrf_token() }}',
        action: 'reject',
        note: note
    }).done(function(res) {
        if (res.success) { $('#signModal').modal('hide'); location.reload(); }
        else alert(res.message);
    });
});

$('#btnGenerateCustomerLink').on('click', function() {
    const poId = $(this).data('po-id');
    $.get('/portal/purchase-orders-in/' + poId + '/generate-customer-link')
        .done(function(res) {
            if (res.success) {
                $('#customerLinkInput').val(res.link);
                $('#customerLinkContainer').show();
            }
        });
});

$('#btnCopyLink').on('click', function() {
    const input = document.getElementById('customerLinkInput');
    input.select();
    document.execCommand('copy');
    $(this).html('<i class="fa fa-check"></i>');
    setTimeout(() => $(this).html('<i class="fa fa-copy"></i>'), 2000);
});

// ── Edit Keterangan ──────────────────────────────────────────────
$('#btn-edit-note').on('click', function() {
    $('#noteModal').modal('show');
});

$('#btnSaveNote').on('click', function() {
    const note = $('#note-input').val();
    const btn = $(this);
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

    $.ajax({
        url: '{{ route("purchase-orders-in.update-note", $purchaseOrder->id) }}',
        type: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            note: note
        },
        success: function(res) {
            if (res.success) {
                $('#note-display').text(note || '-');
                $('#noteModal').modal('hide');
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, showConfirmButton: false, timer: 1500 });
            }
        },
        error: function(xhr) {
            Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Terjadi kesalahan' });
        },
        complete: function() {
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
        }
    });
});

$('#noteModal').on('hidden.bs.modal', function() {
    $('#note-input').val('{{ $purchaseOrder->note }}');
});

// ── Set Pending dengan Modal ─────────────────────────────────────
var pendingUrl = null;

$(document).on('click', '.btn-open-pending', function() {
    pendingUrl = $(this).data('url');
    $('#pendingForm')[0].reset();
    $('#pending-note').val('{{ $purchaseOrder->note }}');
    $('#pendingModal').modal('show');
});

$('#pendingForm').on('submit', function(e) {
    e.preventDefault();
    if (!pendingUrl) return;
    var note = $('#pending-note').val();
    var btn = $('#btnSetPending');
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

    $.post(pendingUrl, {
        _token: '{{ csrf_token() }}',
        note: note
    }).done(function(res) {
        $('#pendingModal').modal('hide');
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: res.message || 'PO berhasil di-set ke Pending.',
            showConfirmButton: false,
            timer: 1500
        }).then(function() {
            window.location.reload();
        });
    }).fail(function(xhr) {
        var msg = xhr.responseJSON?.message || xhr.responseJSON?.error || 'Terjadi kesalahan saat meng-set Pending.';
        Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
    }).always(function() {
        btn.prop('disabled', false).html('<i class="fa fa-clock-o"></i> Set Pending');
    });
});
</script>
@endpush
