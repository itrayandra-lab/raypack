@extends('layouts.admin.app')
@section('title', 'View Purchase Order Internal')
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
                                                case 'BULK':
                                                    $categoryBadgeClass = 'badge-info';
                                                    break;
                                                case 'SERVICE':
                                                    $categoryBadgeClass = 'badge-warning';
                                                    break;
                                                case 'LEGAL':
                                                    $categoryBadgeClass = 'badge-success';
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

                <hr>
                <h4>Items</h4>
                @php
                    $isBulkOrFG = $purchaseOrder->category && in_array($purchaseOrder->category->code, ['FG', 'BULK']);
                    $isService = $purchaseOrder->category && in_array($purchaseOrder->category->code, ['SERVICE', 'LEGAL']);
                    
                    if (!function_exists('formatIndo')) {
                        function formatIndo($value) {
                            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
                        }
                    }
                @endphp
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th width="4%">No</th>
                            @if($isBulkOrFG)
                                <th>Product</th>
                                <th>Netto</th>
                                <th>QTY</th>
                                @can('view purchase order prices')
                                <th>Price</th>
                                <th>Total</th>
                                @endcan
                            @elseif($isService)
                                <th>Description</th>
                                <th>QTY</th>
                                @can('view purchase order prices')
                                <th>Price</th>
                                <th>Subtotal</th>
                                @endcan
                            @else
                                <th>Product / Description</th>
                                <th>Qty</th>
                                @can('view purchase order prices')
                                <th>Price</th>
                                <th>Subtotal</th>
                                @endcan
                                <th>Notes</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchaseOrder->items as $index => $item)
                        <tr data-item-id="{{ $item->id }}">
                            <td class="text-center">{{ $index + 1 }}</td>
                            @if($isBulkOrFG)
                                <td data-field="formula_id">
                                    @if($item->product)
                                        @php
                                            $prodName = ($item->product->status == 'Proses BPOM' || empty($item->product->name))
                                                ? ($item->product->formulation->product_name ?? $item->product->name ?? '-')
                                                : $item->product->name;
                                        @endphp
                                        <strong>{{ strtoupper($item->product->brand->brand_name ?? '') }} {{ $prodName }}</strong>
                                        @if($item->product->no_bpom)
                                            <br><small class="text-muted">{{ $item->product->no_bpom }}</small>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                    @if($item->formula)
                                        <br><small class="text-info"><i class="fa fa-flask"></i> {{ $item->formula->formula_no }}</small>
                                    @endif
                                </td>
                                <td data-field="netto">{{ $item->netto ? formatIndo($item->netto) : '-' }} {{ $item->uom->symbol ?? '' }}</td>
                                <td data-field="qty">{{ formatIndo($item->qty) }}</td>
                                @can('view purchase order prices')
                                <td data-field="price_per_qty">{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                                @endcan
                            @elseif($isService)
                                <td data-field="formula_id">
                                    @if($item->product)
                                        @php
                                            $prodName = ($item->product->status == 'Proses BPOM' || empty($item->product->name))
                                                ? ($item->product->formulation->product_name ?? $item->product->name ?? '-')
                                                : $item->product->name;
                                        @endphp
                                        {{ strtoupper($item->product->brand->brand_name ?? '') }} {{ $prodName }}
                                    @elseif($item->description)
                                        {{ $item->description }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                    @if($item->formula)
                                        <br><small class="text-info"><i class="fa fa-flask"></i> {{ $item->formula->formula_no }}</small>
                                    @endif
                                </td>
                                <td data-field="qty">{{ formatIndo($item->qty) }}</td>
                                @can('view purchase order prices')
                                <td data-field="price_per_qty">{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                                @endcan
                            @else
                                <td>
                                    @if($item->product)
                                        @php
                                            $prodName = ($item->product->status == 'Proses BPOM' || empty($item->product->name))
                                                ? ($item->product->formulation->product_name ?? $item->product->name ?? '-')
                                                : $item->product->name;
                                        @endphp
                                        <strong>{{ strtoupper($item->product->brand->brand_name ?? '') }} {{ $prodName }}</strong>
                                        @if($item->product->no_bpom)
                                            <br><small class="text-muted">{{ $item->product->no_bpom }}</small>
                                        @endif
                                    @elseif($item->description)
                                        <strong>{{ $item->description }}</strong>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                    @if($item->formula)
                                        <br><small class="text-info"><i class="fa fa-flask"></i> {{ $item->formula->formula_no }}</small>
                                    @endif
                                </td>
                                <td>{{ formatIndo($item->qty) }}</td>
                                @can('view purchase order prices')
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                                @endcan
                                <td>{{ $item->notes }}</td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                    @can('view purchase order prices')
                    <tfoot>
                        <tr>
                            <th colspan="{{ ($isBulkOrFG || $isService) ? ($isBulkOrFG ? 5 : 4) : 4 }}" class="text-right">Subtotal</th>
                            <th>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->subtotal, 2, ',', '.') }}</th>
                            @if(!$isBulkOrFG && !$isService)
                                <td></td>
                            @endif
                        </tr>
                        <tr>
                            <th colspan="{{ ($isBulkOrFG || $isService) ? ($isBulkOrFG ? 5 : 4) : 4 }}" class="text-right">Tax ({{ $purchaseOrder->tax_status ? 'Yes' : 'No' }})</th>
                            <th>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->tax, 2, ',', '.') }}</th>
                            @if(!$isBulkOrFG && !$isService)
                                <td></td>
                            @endif
                        </tr>
                        <tr class="bg-primary" style="background-color: #f0f8ff;">
                            <th colspan="{{ ($isBulkOrFG || $isService) ? ($isBulkOrFG ? 5 : 4) : 4 }}" class="text-right">Grand Total</th>
                            <th style="font-size: 16px;">{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->grand_total, 2, ',', '.') }}</th>
                            @if(!$isBulkOrFG && !$isService)
                                <td></td>
                            @endif
                        </tr>
                    </tfoot>
                    @endcan
                </table>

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
                        
                    @elseif($status === 'CONFIRM_PO')
                        {{-- Marketing can Edit if request approved --}}
                        @if($canEditPO && $isApprovedEdit)
                            <a href="{{ route($routePrefix . '.edit', $purchaseOrder->id) }}" class="btn btn-primary">Edit (Approved)</a>
                        @endif
                        
                        {{-- PPIC can set to Pending --}}
                        @can('set pending purchase orders')
                            <form action="{{ route($routePrefix . '.set-pending', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Set Purchase Order ini ke Pending?')">Set Pending</button>
                            </form>
                        @endcan
                        
                        {{-- PPIC/Regis can Process (Confirmed → Process) --}}
                        @if($canProcessPO && !$hasPendingRequest)
                            <form action="{{ route($routePrefix . '.process', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-info" onclick="return confirm('Proses Purchase Order ini?')">Proses</button>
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
                            <form action="{{ route($routePrefix . '.set-pending', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Set Purchase Order ini ke Pending?')">Set Pending</button>
                            </form>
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
                        @can('send purchase orders')
                            <form action="{{ route($routePrefix . '.send', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Kirim Purchase Order ini?')"><i class="fa fa-truck"></i> Kirim</button>
                            </form>
                        @endcan
                    @endif

                </div>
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
    $(document).ready(function() {
        // ── Load change requests untuk PO ini ─────────────────────────────────
        var PO_ID = {{ $purchaseOrder->id }};
        var CSRF  = '{{ csrf_token() }}';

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
            if (!selected.val()) return;

            var cr;
            try { cr = JSON.parse(selected.attr('data-cr')); } catch(e) { return; }

            cr.details.forEach(function(d) {
                var newVal = (d.new_value !== null && d.new_value !== '') ? d.new_value : '—';
                var oldVal = (d.old_value !== null && d.old_value !== '') ? d.old_value : '—';

                if (d.scope === 'header') {
                    var $td = $('[data-field="' + d.field_name + '"]').not('[data-item-id] *');
                    if (!$td.length) return;
                    if ($td.data('original-html') === undefined) $td.data('original-html', $td.html());
                    $td.html('<span style="color:#27ae60;font-weight:700;">' + newVal + '</span>');
                } else if (d.scope === 'item' && d.item_id) {
                    var $row = $('tr[data-item-id="' + d.item_id + '"]');
                    var $td = $row.find('[data-field="' + d.field_name + '"]');
                    if (!$td.length) return;
                    if ($td.data('original-html') === undefined) $td.data('original-html', $td.html());

                    var displayVal;
                    if (d.field_name === 'formula_id') {
                        // Tampilkan seperti di blade: nama produk + formula_no
                        // new_value sudah berisi "formula_no — product_name" dari controller
                        var parts = newVal.split(' — ');
                        var formulaNo   = parts[0] || newVal;
                        var productName = parts[1] || '';
                        displayVal = (productName ? '<strong style="color:#27ae60;">' + productName + '</strong><br>' : '')
                            + '<small class="text-info" style="color:#27ae60 !important;font-weight:700;"><i class="fa fa-flask"></i> ' + formulaNo + '</small>';
                    } else {
                        displayVal = '<span style="color:#27ae60;font-weight:700;">' + newVal + '</span>';
                    }
                    $td.html(displayVal);
                }
            });
        });

        loadChangeRequests();

        // ── Lihat Perubahan dari tabel ────────────────────────────────────────
        $(document).on('click', '.btn-cr-view', function() {
            var id = $(this).data('id');
            var $picker = $('#cr-picker');
            $picker.val(id).trigger('change');
            $('html, body').animate({ scrollTop: 0 }, 400);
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
@endpush
