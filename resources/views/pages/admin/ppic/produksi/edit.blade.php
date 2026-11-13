@extends('layouts.admin.app')
@section('title', $page)
@php
    $fmtNum = function($v) {
        $v = (float) $v;
        if ($v == (int)$v) return number_format($v, 0, '.', '');
        return rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.');
    };
@endphp
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <form id="form-produksi" method="POST" action="{{ route('ppic.produksi.update', $production->id) }}">
                    @csrf
                    @method('PUT')
                    @if(isset($isSample) && $isSample)
                        <input type="hidden" name="category" value="{{ \App\Enums\ProductionCategory::Sample->value }}">
                    @endif

                    <div class="alert alert-info" style="padding:8px 12px;margin-bottom:10px;">
                        <strong>No. Produksi:</strong> {{ $production->production_no }} —
                        <strong>Total Qty:</strong> <span id="header-total-qty">{{ $fmtNum($production->qty_production) }}</span> {{ $uomSymbol }}
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Pilih PO <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" id="po_display" class="form-control" readonly style="cursor:pointer;background:#fff;" value="{{ $production->poItems->groupBy('check_id')->map(fn($g) => $g->first()->check->purchaseOrder->po_number ?? '-')->unique()->implode(', ') }}">
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-primary" id="btn-pilih-po"><i class="fa fa-search"></i> Pilih PO</button>
                                    </span>
                                </div>
                                <small class="text-muted">Pilih 1 atau lebih PO dengan produk & formula yang sama.</small>
                            </div>
                        </div>
                    </div>

                    <div id="po-cards">
                        @php $ci = 0; @endphp
                        @foreach($poItemsData as $pidx => $pd)
                        @php
                            $pdNetto = $pd['netto'] ?? 0;
                            $pdTotal = $pd['qty_remaining'] * $pdNetto;
                            $pdOhType = $pd['overhead_type'] ?? 'None';
                            $pdOhVal = (float)($pd['overhead_value'] ?? 0);
                            if ($pdOhType === 'Persentase') $pdTotal = $pdTotal * (1 + $pdOhVal / 100);
                            elseif ($pdOhType === 'Nominal') $pdTotal = $pdTotal + $pdOhVal;
                        @endphp
                        <div class="po-card" id="po-card-{{ $pd['id'] }}" data-netto="{{ $pdNetto }}" data-overhead-type="{{ $pdOhType }}" data-overhead-value="{{ $pdOhVal }}">
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                                <div>
                                    <div class="po-number">{{ $pd['po'] }}</div>
                                    <div class="po-info">{{ $pd['product'] }} — {{ $pd['formula'] }}</div>
                                    <div class="po-info">Qty: {{ $fmtNum($pd['qty_remaining']) }} {{ $uomSymbol }} | Netto: {{ $fmtNum($pdNetto) }} gr | Total: {{ $fmtNum($pdTotal) }} gr | Overhead: {{ $pdOhType !== 'None' ? $pdOhType.' '.$pdOhVal : '-' }} | Bahan: {{ $pd['bb_cukup'] ?? 0 }} Cukup{{ ($pd['bb_kurang'] ?? 0) > 0 ? ', '.$pd['bb_kurang'].' Kurang' : '' }} | Booking: {{ $pd['bb_booking'] ?? 0 }}</div>
                                </div>
                                <div style="display:flex;align-items:center;gap:6px;">
                                    <label style="margin:0;font-size:12px;white-space:nowrap;">Qty:</label>
                                    <input type="number" step="0.001" class="form-control input-sm po-qty-input" data-check-id="{{ $pd['id'] }}" value="{{ $fmtNum($pd['qty_remaining']) }}" min="0" max="{{ $fmtNum($pd['qty_remaining']) }}">
                                    <span style="font-size:12px;color:#666;">{{ $uomSymbol }}</span>
                                    <input type="hidden" name="po_items[{{ $ci }}][check_id]" value="{{ $pd['id'] }}">
                                    <input type="hidden" name="po_items[{{ $ci }}][po_id]" value="{{ $pd['po_id'] }}">
                                    <input type="hidden" name="po_items[{{ $ci }}][po_item_id]" value="{{ $pd['po_item_id'] }}">
                                    <input type="hidden" name="po_items[{{ $ci }}][qty]" class="po-qty-hidden" value="{{ $fmtNum($pd['qty_remaining']) }}">
                                </div>
                            </div>
                        </div>
                        @php $ci++; @endphp
                        @endforeach
                    </div>

                    <div id="detail-form" @if($poItemsData->isEmpty()) style="display:none;" @endif>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label style="font-weight:700;">Total Qty Produksi</label>
                                    <div class="input-group">
                                        <input type="text" id="total_qty_display" class="form-control" readonly style="font-weight:700;" value="{{ $fmtNum($production->qty_production) }}">
                                        <span class="input-group-addon" id="total_uom_label">{{ $uomSymbol }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label style="font-weight:700;color:#27ae60;">Total Produksi (gr)</label>
                                    <div class="input-group">
                                        <input type="text" id="total_production_display" class="form-control" readonly style="font-weight:700;color:#27ae60;" value="0">
                                        <span class="input-group-addon" id="total_uom" style="font-weight:700;color:#27ae60;">gr</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label style="font-weight:700;color:#2980b9;">Total Produksi (kg)</label>
                                    <div class="input-group">
                                        <input type="text" id="total_kg_display" class="form-control" readonly style="font-weight:700;color:#2980b9;" value="{{ $fmtNum($production->qty_production * $production->netto * $kgFactor) }}">
                                        <span class="input-group-addon" style="font-weight:700;color:#2980b9;">kg</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Total Lot</label>
                                    <input type="number" id="total_lot_display" class="form-control" min="1" value="{{ $production->total_lot }}">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Mesin (acuan hitung lot)</label>
                                    <select name="machine_id" id="machine_id" class="form-control">
                                        <option value="">-- Pilih Mesin --</option>
                                        @foreach($machines as $m)
                                            <option value="{{ $m->id }}" data-cap="{{ $fmtNum($m->max_cap_kg) }}" {{ $production->machine_id == $m->id ? 'selected' : '' }}>
                                                {{ $m->machine_name }} ({{ $fmtNum($m->max_cap_kg) }} kg - {{ $m->process_type }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div id="batch-section" @if($production->items->isEmpty()) style="display:none;" @endif>
                            <hr>
                            <h4>Batch / Item Produksi</h4>
                            <div id="calc-loading" style="display:none;padding:20px;text-align:center;color:#666;">
                                <i class="fa fa-spinner fa-spin"></i> Sedang menghitung batch...
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="batch-table">
                                    <thead>
                                        <tr>
                                            <th style="width:30px;">#</th>
                                            <th>No Batch</th>
                                            <th>Expired Date</th>
                                            <th>Qty (kg)</th>
                                            <th>Qty (<span class="batch-uom">{{ $uomSymbol }}</span>)</th>
                                            <th>Mesin</th>
                                            <th>Tgl Produksi</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody id="batch-body">
                                        @forelse($production->items as $idx => $pi)
                                        <tr>
                                            <td class="text-center">{{ $idx + 1 }}</td>
                                            <td>
                                                <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $pi->id }}">
                                                <input type="hidden" name="items[{{ $idx }}][status]" value="{{ $pi->status }}">
                                                <input type="text" name="items[{{ $idx }}][batch_no]" class="form-control input-sm batch-no" value="{{ $pi->batch_no }}">
                                            </td>
                                            <td><input type="text" name="items[{{ $idx }}][expired_date]" class="form-control input-sm batch-expired-display" value="{{ $pi->expired_date ? date('my', strtotime($pi->expired_date)) : '' }}" placeholder="MMYY"></td>
                                            <td><input type="number" step="0.001" name="items[{{ $idx }}][qty]" class="form-control input-sm batch-kg" value="{{ $fmtNum($pi->qty) }}" min="0"></td>
                                            <td><input type="text" class="form-control input-sm batch-unit" value="{{ $fmtNum($pi->qty / ($production->netto * $kgFactor)) }}" readonly></td>
                                            <td>
                                                <select name="items[{{ $idx }}][machine_id]" class="form-control input-sm machine-select">
                                                    <option value="">-- Pilih Mesin --</option>
                                                    @foreach($machines as $m)
                                                        <option value="{{ $m->id }}" {{ $pi->machine_id == $m->id ? 'selected' : '' }}>{{ $m->machine_name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td><input type="date" name="items[{{ $idx }}][production_date]" class="form-control input-sm" value="{{ $pi->production_date }}"></td>
                                            <td><textarea name="items[{{ $idx }}][notes]" class="form-control input-sm" placeholder="Catatan batch" style="width:100%;min-height:32px;" data-height="100">{{ $pi->notes }}</textarea></td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="8" class="text-center">Tidak ada item produksi</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="product_id" id="product_id" value="{{ $production->product_id }}">
                    <input type="hidden" name="formula_id" id="formula_id" value="{{ $production->formula_id }}">
                    <input type="hidden" name="netto" id="netto" value="{{ $fmtNum($production->netto) }}">
                    <input type="hidden" name="uom_id" id="uom_id" value="{{ $production->uom_id }}">
                    <input type="hidden" name="qty_production" id="qty_production" value="{{ $production->qty_production }}">
                    <input type="hidden" name="total_production" id="total_production_hidden" value="{{ $production->qty_production }}">
                    <input type="hidden" name="total_lot" id="total_lot_hidden" value="{{ $production->total_lot }}">
                    @php
                        $firstCheck = $production->poItems->first()?->check ?? $production->check;
                    @endphp
                    <input type="hidden" id="overhead_type_hidden" value="{{ $firstCheck?->overhead_type ?? 'None' }}">
                    <input type="hidden" id="overhead_value_display" value="{{ $fmtNum($firstCheck?->overhead_value ?? 0) }}">
                    <input type="hidden" id="original_qty_production" value="{{ $production->qty_production }}">

                    <hr>
                    <div class="row">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                            <a href="{{ route('ppic.produksi.index') }}" class="btn btn-default">Batal</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-pilih-po" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Pilih PO</h4>
            </div>
            <div class="modal-body">
                <div class="form-group" style="position:relative;">
                    <input type="text" id="modal-search" class="form-control" placeholder="Cari PO, produk, atau formula...">
                    <span id="modal-search-spinner" style="display:none;position:absolute;right:10px;top:8px;color:#999;"><i class="fa fa-spinner fa-pulse"></i></span>
                </div>
                <div id="modal-loading" style="display:none;padding:20px;text-align:center;color:#666;">
                    <i class="fa fa-spinner fa-spin"></i> Memuat data...
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="modal-table">
                        <thead>
                            <tr>
                                <th style="width:40px;text-align:center;"><input type="checkbox" id="check-all"></th>
                                <th>No. PO</th>
                                <th>Produk</th>
                                <th>Formula</th>
                                <th>Sisa Qty</th>
                                <th>Total Produksi</th>
                                <th>Overhead</th>
                                <th>Bahan</th>
                                <th>Booking</th>
                            </tr>
                        </thead>
                        <tbody id="modal-body"></tbody>
                    </table>
                </div>
                <div id="modal-pagination" class="text-center" style="padding:10px 0;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="btn-gabungkan" style="display:none;"><i class="fa fa-object-group"></i> Gabungkan</button>
                <button type="button" class="btn btn-success" id="btn-mulai" style="display:none;"><i class="fa fa-play"></i> Mulai</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.is-invalid { border-color: #dc3545 !important; }
.invalid-feedback { display: block; width: 100%; margin-top: 5px; font-size: 80%; color: #dc3545; }
.po-card { border: 1px solid #ddd; border-radius: 4px; padding: 12px; margin-bottom: 8px; background: #fafafa; }
.po-card .po-number { font-weight: 600; font-size: 13px; }
.po-card .po-info { font-size: 11px; color: #666; }
.po-card .po-qty-input { width: 120px; display: inline-block; }
.modal-lg { width: 95%; max-width: 1300px; }
.check-item:checked, #check-all:checked { background-color: #03a9f4 !important; border-color: #03a9f4 !important; position: relative; }
.check-item:checked::after, #check-all:checked::after { content: "\f00c"; font-family: 'FontAwesome'; position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%); font-size: 11px; color: #fff; }
#modal-body tr { cursor: pointer; transition: background-color 0.15s ease; }
#modal-body tr:hover { background-color: #e8f4fd !important; }
#modal-body tr.row-checked { background-color: #d9edf7 !important; }
#modal-body tr.row-checked:hover { background-color: #c4e4f5 !important; }
#modal-body tr.row-exhausted { background-color: #f4f4f4 !important; color: #999; cursor: default; }
#modal-body tr.row-exhausted:hover { background-color: #f4f4f4 !important; }
#modal-body tr.row-exhausted .check-item { opacity: .35; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {

    var selectedChecks = {};
    var checkDataMap = {};
    var kgFactor = {{ $kgFactor }};
    var uomSymbol = '{{ $uomSymbol }}';
    var formulaExpiredYears = @json($expiredYears);
    var uomSatuan = 'gr';
    var currentPage = 1;
    var lastPage = 1;
    var totalItems = 0;
    var searchTerm = '';

    $('.po-qty-input').each(function () {
        var id = $(this).data('check-id').toString();
        var val = parseFloat($(this).val()) || 0;
        selectedChecks[id] = val;
    });

    $('.po-card').each(function () {
        var $card = $(this);
        var id = $card.find('.po-qty-input').data('check-id').toString();
        checkDataMap[id] = {
            netto: parseFloat($card.data('netto')) || 0,
            overhead_type: $card.data('overhead-type') || 'None',
            overhead_value: parseFloat($card.data('overhead-value')) || 0,
        };
    });

    $('#machine_id').select2({ placeholder: '-- Pilih Mesin --', allowClear: true, width: '100%' });
    $('.machine-select').select2({ placeholder: '-- Pilih Mesin --', allowClear: true, width: '100%' });

    function fmt(v) {
        var n = parseFloat(v);
        if (isNaN(n)) return '0';
        return n === Math.floor(n) ? n.toString() : parseFloat(n.toFixed(3)).toString();
    }

    $('#btn-pilih-po, #po_display').on('click', function () {
        $('#modal-pilih-po').modal('show');
        if ($('#modal-body').children().length === 0) loadModalData(1);
    });

    function loadModalData(page) {
        $('#modal-loading').show();
        currentPage = page;
        $.ajax({
            url: '{{ route("ppic.produksi.api.checks") }}',
            data: { search: searchTerm, page: page },
            dataType: 'json',
            success: function (res) {
                $('#modal-search-spinner').hide();
                $('#modal-loading').hide();
                var tbody = $('#modal-body');
                tbody.empty();
                currentPage = (res.pagination && res.pagination.current_page) ? res.pagination.current_page : page;
                lastPage = (res.pagination && res.pagination.last_page) ? res.pagination.last_page : 1;
                totalItems = (res.pagination && res.pagination.total) ? res.pagination.total : 0;

                if (!res.results || res.results.length === 0) {
                    tbody.html('<tr><td colspan="9" class="text-center">Tidak ada data pengecekan tersedia.</td></tr>');
                    $('#modal-pagination').empty();
                    return;
                }

                $.each(res.results, function (i, d) {
                    var exhausted = (typeof d.remaining !== 'undefined' && d.remaining <= 0) || parseFloat(d.qty_remaining || 0) <= 0;
                    var isChecked = selectedChecks[d.id] !== undefined && !exhausted;
                    var checked = isChecked ? 'checked' : '';
                    var rowClass = exhausted ? 'row-exhausted' : (isChecked ? 'row-checked' : '');
                    rowClass = rowClass ? ' class="' + rowClass + '"' : '';
                    var disabled = exhausted ? ' disabled' : '';
                    var oh = (d.overhead_type && d.overhead_type !== 'None') ? d.overhead_type + ' ' + d.overhead_value : '-';
                    var bahan = (d.bb_cukup || 0) + ' cukup' + (d.bb_kurang > 0 ? ', ' + d.bb_kurang + ' kurang' : '');
                    var prodUomRow = (d.uom === 'kg' || d.uom === 'L') ? d.uom : 'gr';
                    var totalProd = d.total_produksi
                        ? '<strong class="text-primary">' + d.total_produksi.toLocaleString('id-ID') + '</strong> <small class="text-muted">' + prodUomRow + '</small>'
                        : '-';
                    var sisaBadge = exhausted
                        ? ' <span class="label label-default" style="font-size:10px;">Sisa 0</span> <span class="label label-info" style="font-size:10px;">Sudah diproduksi</span>'
                        : '';
                    var row = '<tr' + rowClass + '>' +
                        '<td class="text-center"><input type="checkbox" class="check-item" value="' + d.id + '" ' + checked + disabled + ' style="-webkit-appearance:none;appearance:none;width:17px;height:17px;border:1px solid #ccc;border-radius:3px;background:#fff;cursor:pointer;vertical-align:middle;margin:0;outline:none;"></td>' +
                        '<td><strong>' + (d.po || '-') + '</strong></td>' +
                        '<td>' + (d.product || '-') + '</td>' +
                        '<td>' + (d.formula || '-') + '</td>' +
                        '<td>' + (d.qty_remaining || '0') + ' ' + (d.uom || '') + sisaBadge + '</td>' +
                        '<td><i class="fa fa-flask text-primary" style="margin-right:3px;"></i>' + totalProd + '</td>' +
                        '<td>' + oh + '</td>' +
                        '<td>' + bahan + '</td>' +
                        '<td>' + (d.bb_booking || '0') + '</td>' +
                        '</tr>';
                    tbody.append(row);

                    var cb = tbody.find('.check-item:last');
                    cb.data('po', d.po || '-')
                        .data('product', d.product || '-')
                        .data('formula', d.formula || '-')
                        .data('netto', d.netto || 0)
                        .data('uom', d.uom || 'pcs')
                        .data('uom_id', d.uom_id || '')
                        .data('product_id', d.product_id || '')
                        .data('formula_id', d.formula_id || '')
                        .data('po_id', d.po_id || '')
                        .data('po_item_id', d.po_item_id || '')
                        .data('qty_remaining', d.qty_remaining || 0)
                        .data('overhead_type', d.overhead_type || 'None')
                        .data('overhead_value', d.overhead_value || 0)
                        .data('bb_cukup', d.bb_cukup || 0)
                        .data('bb_kurang', d.bb_kurang || 0)
                        .data('bb_booking', d.bb_booking || 0)
                        .data('total_produksi', d.total_produksi || 0)
                        .data('uom_satuan', d.uom_satuan || 'gr');
                });

                updateModalButtons();
                renderPagination();
            },
            error: function () {
                $('#modal-search-spinner').hide();
                $('#modal-loading').hide();
                $('#modal-body').html('<tr><td colspan="9" class="text-center">Gagal memuat data.</td></tr>');
            }
        });
    }

    function pageNumbers(current, last) {
        var delta = 2, range = [], result = [], prev;
        for (var i = 1; i <= last; i++) {
            if (i === 1 || i === last || (i >= current - delta && i <= current + delta)) range.push(i);
        }
        range.forEach(function (i) {
            if (prev) {
                if (i - prev === 2) result.push(prev + 1);
                else if (i - prev > 2) result.push('...');
            }
            result.push(i);
            prev = i;
        });
        return result;
    }

    function renderPagination() {
        var $p = $('#modal-pagination');
        $p.empty();
        if (totalItems === 0) return;

        var html = '<div style="font-size:12px;color:#666;margin-bottom:6px;">Halaman ' + currentPage + ' dari ' + lastPage + ' &middot; Total ' + totalItems.toLocaleString('id-ID') + ' data</div>';
        html += '<ul class="pagination pagination-sm" style="margin:0;">';
        html += '<li class="' + (currentPage <= 1 ? 'disabled' : '') + '"><a href="javascript:void(0);"' + (currentPage <= 1 ? '' : ' class="page-btn" data-page="' + (currentPage - 1) + '"') + '>&laquo;</a></li>';
        pageNumbers(currentPage, lastPage).forEach(function (pg) {
            if (pg === '...') {
                html += '<li class="disabled"><span>&hellip;</span></li>';
            } else {
                html += '<li class="' + (pg === currentPage ? 'active' : '') + '"><a href="javascript:void(0);" class="page-btn" data-page="' + pg + '">' + pg + '</a></li>';
            }
        });
        html += '<li class="' + (currentPage >= lastPage ? 'disabled' : '') + '"><a href="javascript:void(0);"' + (currentPage >= lastPage ? '' : ' class="page-btn" data-page="' + (currentPage + 1) + '"') + '">&raquo;</a></li>';
        html += '</ul>';
        $p.html(html);
    }

    $(document).on('click', '.page-btn', function () {
        loadModalData($(this).data('page'));
    });

    $('#modal-search').on('keyup', function () {
        searchTerm = $(this).val();
        $('#modal-search-spinner').show();
        $('#modal-pagination').empty();
        $('#btn-gabungkan, #btn-mulai').hide();
        if (window._searchTimer) clearTimeout(window._searchTimer);
        window._searchTimer = setTimeout(function () { loadModalData(1); }, 600);
    });

    $('#check-all').on('change', function () {
        var checked = $(this).is(':checked');
        $('#modal-body .check-item').not(':disabled').prop('checked', checked);
        $('#modal-body tr:not(.row-exhausted)').toggleClass('row-checked', checked);
        updateModalButtons();
    });

    $(document).on('change', '.check-item', function () {
        $(this).closest('tr').toggleClass('row-checked', $(this).is(':checked'));
        updateModalButtons();
    });

    $(document).on('click', '#modal-body tr', function (e) {
        if ($(e.target).closest('input, a, button, select').length) return;
        var cb = $(this).find('.check-item');
        if (cb.is(':disabled')) return;
        cb.prop('checked', !cb.is(':checked')).trigger('change');
    });

    function updateModalButtons() {
        var count = $('#modal-body .check-item:checked').length;
        if (count === 0) {
            $('#btn-gabungkan, #btn-mulai').hide();
        } else if (count === 1) {
            $('#btn-gabungkan').hide();
            $('#btn-mulai').show();
        } else {
            $('#btn-gabungkan').show();
            $('#btn-mulai').hide();
        }
    }

    function doReplacePoItems() {
        var checked = $('#modal-body .check-item:checked');
        if (checked.length === 0) return;

        var first = checked.first();
        var valid = true;
        checked.each(function () {
            if ($(this).data('product') !== first.data('product') || $(this).data('formula') !== first.data('formula')) {
                valid = false;
                return false;
            }
        });
        if (!valid) {
            alert('Produk dan/atau formula tidak sama.');
            return;
        }

        var checkIds = [];
        checked.each(function () { checkIds.push($(this).val()); });

        var $btn = checked.length > 1 ? $('#btn-gabungkan') : $('#btn-mulai');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Proses...');

        $.ajax({
            url: '{{ route("ppic.produksi.replace-po-items", $production->id) }}',
            method: 'POST',
            data: {
                check_ids: checkIds,
                _token: '{{ csrf_token() }}'
            },
            success: function (res) {
                $btn.prop('disabled', false).html(checked.length > 1 ? '<i class="fa fa-object-group"></i> Gabungkan' : '<i class="fa fa-play"></i> Mulai');
                $('#modal-pilih-po').modal('hide');

                uomSymbol = res.uomSymbol;
                kgFactor = res.kgFactor;
                var prodUom = (uomSymbol === 'kg' || uomSymbol === 'L') ? uomSymbol : 'gr';
                $('#total_uom_label').text(uomSymbol);
                $('#total_uom_label2').text(prodUom);
                $('#total_uom').text(prodUom);
                $('.batch-uom').text(uomSymbol);
                $('#product_id').val(res.product_id);
                $('#formula_id').val(res.formula_id);
                $('#netto').val(fmt(res.netto));
                $('#uom_id').val(res.uom_id);
                $('#overhead_type_hidden').val(res.overhead_type || 'None');
                $('#overhead_value_display').val(fmt(res.overhead_value || 0));

                selectedChecks = {};
                checkDataMap = {};
                var $cards = $('#po-cards');
                $cards.empty();

                if (res.poItemsData.length === 0) {
                    $('#detail-form').hide();
                    $('#po_display').val('');
                    return;
                }

                var names = [];
                var cardIdx = 0;
                $.each(res.poItemsData, function (i, d) {
                    names.push(d.po);
                    selectedChecks[d.id.toString()] = d.qty_remaining;
                    var netto = d.netto || 0;
                    var ohType = d.overhead_type || 'None';
                    var ohVal = d.overhead_value || 0;
                    var cardBase = d.qty_remaining * netto;
                    var cardTotal = cardBase;
                    if (ohType === 'Persentase') cardTotal = cardBase * (1 + ohVal / 100);
                    else if (ohType === 'Nominal') cardTotal = cardBase + ohVal;
                    var ohDisplay = (ohType !== 'None') ? ohType + ' ' + ohVal : '-';

                    checkDataMap[d.id.toString()] = { netto: netto, overhead_type: ohType, overhead_value: ohVal };

                    var card = '<div class="po-card" id="po-card-' + d.id + '" data-netto="' + netto + '" data-overhead-type="' + ohType + '" data-overhead-value="' + ohVal + '">' +
                        '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">' +
                            '<div>' +
                                '<div class="po-number">' + d.po + '</div>' +
                                '<div class="po-info">' + d.product + ' — ' + d.formula + '</div>' +
                                '<div class="po-info">Qty: ' + fmt(d.qty_remaining) + ' ' + uomSymbol + ' | Netto: ' + fmt(netto) + ' gr | Total: ' + fmt(cardTotal) + ' gr | Overhead: ' + ohDisplay + '</div>' +
                            '</div>' +
                            '<div style="display:flex;align-items:center;gap:6px;">' +
                                '<label style="margin:0;font-size:12px;white-space:nowrap;">Qty:</label>' +
                                '<input type="number" step="0.001" class="form-control input-sm po-qty-input" data-check-id="' + d.id + '" value="' + fmt(d.qty_remaining) + '" min="0" max="' + fmt(d.qty_remaining) + '">' +
                                '<span style="font-size:12px;color:#666;">' + uomSymbol + '</span>' +
                                '<button type="button" class="btn btn-xs btn-danger btn-remove-po" data-check-id="' + d.id + '" title="Hapus PO"><i class="fa fa-times"></i></button>';
                    $.each(d.checks_detail, function (j, ch) {
                        card += '<input type="hidden" name="po_items[' + cardIdx + '][check_id]" value="' + ch.id + '">' +
                            '<input type="hidden" name="po_items[' + cardIdx + '][po_id]" value="' + (ch.po_id || d.po_id || '') + '">' +
                            '<input type="hidden" name="po_items[' + cardIdx + '][po_item_id]" value="' + (ch.po_item_id || d.po_item_id || '') + '">' +
                            '<input type="hidden" name="po_items[' + cardIdx + '][qty]" class="po-qty-hidden" value="' + fmt(d.qty_remaining) + '">';
                        cardIdx++;
                    });
                    card += '</div></div></div>';
                    $cards.append(card);
                });

                $('#po_display').val(names.join(', '));
                $('#detail-form').show();
                $('#total_uom_label2').text(prodUom);
                $('#total_uom').text(prodUom);
                $('#batch-body').empty();
                $('#batch-section').hide();
                updateTotals();
            },
            error: function () {
                $btn.prop('disabled', false).html(checked.length > 1 ? '<i class="fa fa-object-group"></i> Gabungkan' : '<i class="fa fa-play"></i> Mulai');
                alert('Gagal mengganti PO. Silakan coba lagi.');
            }
        });
    }

    $('#btn-gabungkan').on('click', doReplacePoItems);
    $('#btn-mulai').on('click', doReplacePoItems);

    $(document).on('input', '.po-qty-input', function () {
        var id = $(this).data('check-id').toString();
        var val = parseFloat($(this).val()) || 0;
        $(this).closest('.po-card').find('.po-qty-hidden').val(val);
        selectedChecks[id] = val;
        updateTotals();
    });

    function updateTotals() {
        var totalQty = getTotalQty();
        $('#total_qty_display').val(fmt(totalQty));
        $('#qty_production').val(totalQty);
        $('#header-total-qty').text(fmt(totalQty));

        var totalWithOH = 0;
        var totalBase = 0;
        var perCardNettos = [];

        $('.po-qty-input').each(function () {
            var checkId = $(this).data('check-id').toString();
            var cardQty = parseFloat($(this).val()) || 0;
            var cd = checkDataMap[checkId];
            if (!cd) return;
            var cardBase = cardQty * cd.netto;
            var cardTotal = cardBase;
            if (cd.overhead_type === 'Nominal') cardTotal = cardBase + cd.overhead_value;
            else if (cd.overhead_type === 'Persentase') cardTotal = cardBase * (1 + cd.overhead_value / 100);
            totalWithOH += cardTotal;
            totalBase += cardBase;
            perCardNettos.push({ qty: cardQty, netto: cd.netto });
        });

        var totalKg = totalWithOH * kgFactor;

        $('#total_production_display').val(fmt(totalWithOH));
        $('#total_production_hidden').val(totalWithOH);
        $('#total_kg_display').val(fmt(totalKg));

        autoSelectMachine(totalKg);
        calculateTotal();
    }

    function autoSelectMachine(totalKg) {
        if (!totalKg || totalKg <= 0) return;
        var best = null, bestDiff = Infinity;
        $('#machine_id option').each(function () {
            var cap = parseFloat($(this).data('cap')) || 0;
            if (cap <= 0) return;
            var diff = cap - totalKg;
            if (diff >= 0 && diff < bestDiff) { bestDiff = diff; best = $(this).val(); }
        });
        if (!best) {
            $('#machine_id option').each(function () {
                var cap = parseFloat($(this).data('cap')) || 0;
                if (cap > parseFloat(best || 0)) { best = $(this).val(); }
            });
        }
        if (best) {
            $('#machine_id').val(best);
            $('#machine_id').trigger('change.select2');
        }
    }

    $('#machine_id').on('change', function () { if ($('#qty_production').val() > 0) updateTotals(); });

    $('#total_lot_display').on('input', function () {
        var lot = parseInt($(this).val()) || 0;
        if (lot > 0 && $('#qty_production').val() > 0) {
            calculateTotal(lot);
        }
    });

    function getTotalQty() {
        var total = 0;
        $('.po-qty-input').each(function () { total += parseFloat($(this).val()) || 0; });
        return total;
    }

    function calculateTotal(manualLot) {
        var qtyProd = getTotalQty();

        var totalWithOH = 0;
        var perCardNettos = [];

        $('.po-qty-input').each(function () {
            var checkId = $(this).data('check-id').toString();
            var cardQty = parseFloat($(this).val()) || 0;
            var cd = checkDataMap[checkId];
            if (!cd) return;
            var cardBase = cardQty * cd.netto;
            var cardTotal = cardBase;
            if (cd.overhead_type === 'Nominal') cardTotal = cardBase + cd.overhead_value;
            else if (cd.overhead_type === 'Persentase') cardTotal = cardBase * (1 + cd.overhead_value / 100);
            totalWithOH += cardTotal;
            perCardNettos.push({ qty: cardQty, netto: cd.netto });
        });

        var avgNetto = perCardNettos.length > 0
            ? perCardNettos.reduce(function (s, c) { return s + c.netto * c.qty; }, 0) / perCardNettos.reduce(function (s, c) { return s + c.qty; }, 0)
            : 0;

        var totalKg = totalWithOH * kgFactor;

        $('#total_production_display').val(fmt(totalWithOH));
        $('#total_production_hidden').val(totalWithOH);
        $('#total_kg_display').val(fmt(totalKg));

        var machineId = $('#machine_id').val();
        var productId = $('#product_id').val();

        if (totalKg > 0 && machineId && productId) {
            $('#calc-loading').show();
            var postData = {
                product_id: productId, total_qty: qtyProd, netto: avgNetto,
                formula_id: $('#formula_id').val(),
                machine_id: machineId, uom: uomSymbol,
                overhead_type: $('#overhead_type_hidden').val(),
                overhead_value: parseFloat($('#overhead_value_display').val()) || 0,
                total_production: totalWithOH,
                _token: '{{ csrf_token() }}'
            };
            if (manualLot && manualLot > 0) {
                postData.total_lot = manualLot;
            }
            $.ajax({
                url: '{{ route("ppic.produksi.calculate-batches") }}',
                method: 'POST',
                data: postData,
                success: function (res) {
                    $('#calc-loading').hide();
                    $('#total_lot_display').val(fmt(res.total_lot));
                    $('#total_lot_hidden').val(res.total_lot);
                    renderBatches(res.items, machineId, res.expired_years);
                },
                error: function () {
                    $('#calc-loading').hide();
                    $('#total_lot_display').val('0');
                    $('#total_lot_hidden').val('0');
                    $('#batch-section').hide();
                }
            });
        } else {
            $('#total_lot_display').val('0');
            $('#total_lot_hidden').val('0');
            $('#calc-loading').hide();
            $('#batch-section').hide();
        }
    }

    function captureExistingBatches() {
        var data = {};
        $('#batch-body tr').each(function(i) {
            var idx = i + 1;  // match API 1-based index
            var $inputs = $(this).find('input, select, textarea');
            data[idx] = {};
            $inputs.each(function() {
                var name = $(this).attr('name') || '';
                var field = name.replace(/items\[\d+\]\[(\w+)\]/, '$1');
                data[idx][field] = $(this).val();
            });
        });
        return data;
    }

    function formatBatchExpiry(batchNo) {
        var match = String(batchNo || '').trim().match(/^(\d{2})(\d{2})\s+(\d{3})/);
        var years = parseInt(formulaExpiredYears, 10);
        if (!match || !Number.isInteger(years)) return '';

        var month = parseInt(match[1], 10);
        if (month < 1 || month > 12 || years < 0) return '';

        var expiryYear = (parseInt(match[2], 10) + years) % 100;
        return match[1] + ('0' + expiryYear).slice(-2);
    }

    function updateBatchExpiry($row) {
        var calculated = formatBatchExpiry($row.find('.batch-no').val());
        if (calculated) $row.find('.batch-expired-display').val(calculated);
    }

    function renderBatches(items, defaultMachineId, expiredYears) {
        if (!items || items.length === 0) { $('#calc-loading').hide(); $('#batch-section').hide(); return; }
        formulaExpiredYears = expiredYears;
        var existingData = captureExistingBatches();
        $('#batch-section').show();
        var tbody = $('#batch-body');
        tbody.empty();

        var machineOptions = '<option value="">-- Pilih Mesin --</option>';
        @foreach($machines as $m)
            machineOptions += '<option value="{{ $m->id }}" data-cap="{{ $fmtNum($m->max_cap_kg) }}">{{ $m->machine_name }} ({{ $fmtNum($m->max_cap_kg) }} kg - {{ $m->process_type }})</option>';
        @endforeach

        $.each(items, function (i, item) {
            var idx = item.index;
            var saved = existingData[idx] || {};
            var idHtml = saved.id ? '<input type="hidden" name="items[' + idx + '][id]" value="' + saved.id + '">' : '';
            var prodDate = saved.production_date || '';
            var savedNotes = saved.notes || '';
            var savedStatus = saved.status || '';
            var qtyUnit = item.qty_unit !== undefined ? item.qty_unit : (item.qty_kg / (kgFactor * (parseFloat($('#netto').val()) || 1)));
            var machineSelect = '<select name="items[' + idx + '][machine_id]" class="form-control input-sm machine-select">' +
                machineOptions.replace('value="' + defaultMachineId + '"', 'value="' + defaultMachineId + '" selected') +
                '</select>';
            var notesVal = savedNotes || '';
            var statusHtml = savedStatus ? '<input type="hidden" name="items[' + idx + '][status]" value="' + savedStatus + '">' : '';
            var batchVal = (saved.batch_no !== undefined && saved.batch_no !== '') ? saved.batch_no : item.batch_no;
            var row = '<tr>' +
                '<td class="text-center">' + idx + '</td>' +
                '<td>' + idHtml + statusHtml + '<input type="text" name="items[' + idx + '][batch_no]" class="form-control input-sm batch-no" value="' + batchVal + '"></td>' +
                '<td><input type="text" name="items[' + idx + '][expired_date]" class="form-control input-sm batch-expired-display" value="' + (saved.expired_date || formatBatchExpiry(batchVal)) + '" placeholder="MMYY"></td>' +
                '<td><input type="number" step="0.001" name="items[' + idx + '][qty]" class="form-control input-sm batch-kg" value="' + fmt(item.qty_kg) + '" min="0"></td>' +
                '<td><input type="text" class="form-control input-sm batch-unit" value="' + fmt(qtyUnit) + '" readonly></td>' +
                '<td>' + machineSelect + '</td>' +
                '<td><input type="date" name="items[' + idx + '][production_date]" class="form-control input-sm" value="' + prodDate + '"></td>' +
                '<td><textarea name="items[' + idx + '][notes]" class="form-control input-sm" placeholder="Catatan batch" style="width:100%;min-height:32px;" data-height="100">' + notesVal + '</textarea></td>' +
                '</tr>';
            tbody.append(row);
        });
        $('#batch-body .machine-select').select2({ placeholder: '-- Pilih Mesin --', allowClear: true, width: '100%' });
    }

    $('#batch-body').on('input', '.batch-no', function () {
        updateBatchExpiry($(this).closest('tr'));
    });

    $('#batch-body').on('input', '.batch-kg', function () {
        var kg = parseFloat($(this).val()) || 0;
        var netto = parseFloat($('#netto').val()) || 1;
        $(this).closest('tr').find('.batch-unit').val(parseFloat((kg / (netto * kgFactor)).toFixed(3)));
    });

    $('#form-produksi').on('submit', function () {
        var totalQty = getTotalQty();
        var originalQty = parseFloat($('#original_qty_production').val()) || 0;
        if (totalQty < originalQty) {
            alert('Total qty produksi (' + fmt(totalQty) + ') kurang dari qty asli (' + fmt(originalQty) + '). Harap isi minimal ' + fmt(originalQty) + ' ' + uomSymbol + '.');
            return false;
        }
        var btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
    });

    // Initial calculation — pass existing total_lot so it's preserved
    if (Object.keys(selectedChecks).length > 0) {
        var existingLot = parseInt($('#total_lot_display').val()) || 0;
        // Skip calculateTotal inside updateTotals by passing a flag
        calculateTotal(existingLot > 0 ? existingLot : undefined);
    }

});
</script>
@endpush
