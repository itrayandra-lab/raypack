@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <form id="form-produksi" method="POST" action="{{ route('ppic.produksi.store') }}">
                    @csrf

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Pilih PO <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" id="po_display" class="form-control" placeholder="Klik untuk pilih PO..." readonly style="cursor:pointer;background:#fff;">
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-primary" id="btn-pilih-po"><i class="fa fa-search"></i> Pilih PO</button>
                                    </span>
                                </div>
                                <small class="text-muted">Pilih 1 atau lebih PO dengan produk & formula yang sama.</small>
                            </div>
                        </div>
                    </div>

                    {{-- Kartu PO yang dipilih --}}
                    <div id="po-cards"></div>

                    <div id="detail-form" style="display:none;">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label style="font-weight:700;">Total Qty Produksi</label>
                                    <div class="input-group">
                                        <input type="text" id="total_qty_display" class="form-control" readonly style="font-weight:700;">
                                        <span class="input-group-addon" id="total_uom_label"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label style="font-weight:700;color:#27ae60;">Total Produksi (<span id="total_uom_label2"></span>)</label>
                                    <div class="input-group">
                                        <input type="text" id="total_production_display" class="form-control" readonly style="font-weight:700;color:#27ae60;">
                                        <span class="input-group-addon" id="total_uom" style="font-weight:700;color:#27ae60;"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label style="font-weight:700;color:#2980b9;">Total Produksi (kg)</label>
                                    <div class="input-group">
                                        <input type="text" id="total_kg_display" class="form-control" readonly style="font-weight:700;color:#2980b9;">
                                        <span class="input-group-addon" style="font-weight:700;color:#2980b9;">kg</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Total Lot</label>
                                    <input type="number" id="total_lot_display" class="form-control" min="1" value="0">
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
                                            <option value="{{ $m->id }}" data-cap="{{ rtrim(rtrim(number_format($m->max_cap_kg, 3, '.', ''), '0'), '.') }}">
                                                {{ $m->machine_name }} ({{ rtrim(rtrim(number_format($m->max_cap_kg, 3, '.', ''), '0'), '.') }} kg - {{ $m->process_type }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Batch Items Table --}}
                        <div id="batch-section" style="display:none;">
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
                                            <th>Qty (<span class="batch-uom"></span>)</th>
                                            <th>Mesin</th>
                                            <th>Tgl Produksi</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody id="batch-body">
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>

                    {{-- Hidden fields --}}
                    <input type="hidden" name="product_id" id="product_id" value="">
                    <input type="hidden" name="formula_id" id="formula_id" value="">
                    <input type="hidden" name="netto" id="netto" value="">
                    <input type="hidden" name="uom_id" id="uom_id" value="">
                    <input type="hidden" name="qty_production" id="qty_production" value="0">
                    <input type="hidden" name="total_production" id="total_production_hidden" value="0">
                    <input type="hidden" name="total_lot" id="total_lot_hidden" value="0">
                    <input type="hidden" id="overhead_type_hidden" value="">
                    <input type="hidden" id="overhead_value_display" value="0">
                    @if(isset($isSample) && $isSample)
                        <input type="hidden" name="category" value="{{ \App\Enums\ProductionCategory::Sample->value }}">
                    @endif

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

{{-- Modal Pilih PO --}}
<div class="modal fade" id="modal-pilih-po" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Pilih PO</h4>
            </div>
            <div class="modal-body">
                <div class="row" style="margin-bottom:10px;">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label style="font-weight:600;font-size:12px;">Cari PO / Produk / Formula</label>
                            <input type="text" id="modal-search" class="form-control" placeholder="Cari PO, produk, atau formula...">
                            <span id="modal-search-spinner" style="display:none;position:absolute;right:10px;top:8px;color:#999;"><i class="fa fa-spinner fa-pulse"></i></span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label style="font-weight:600;font-size:12px;">Filter Kesiapan Produksi</label>
                            <select id="filter-booking-pct" class="form-control">
                                <option value="0">0% (Semua)</option>
                                <option value="10">10%</option>
                                <option value="20" selected>20% (Default)</option>
                                <option value="30">30%</option>
                                <option value="40">40%</option>
                                <option value="50">50%</option>
                                <option value="60">60%</option>
                                <option value="70">70%</option>
                                <option value="80">80%</option>
                                <option value="90">90%</option>
                                <option value="100">100%</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div id="modal-loading" style="display:none;padding:20px;text-align:center;color:#666;">
                    <i class="fa fa-spinner fa-spin"></i> Memuat data...
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="modal-table">
                        <thead>
                            <tr>
                            <th style="width:40px;text-align:center;">
                                <input type="checkbox" id="check-all">
                            </th>
                            <th><i class="fa fa-file-text-o"></i> No. PO</th>
                            <th><i class="fa fa-cube"></i> Produk</th>
                            <th><i class="fa fa-flask"></i> Formula</th>
                            <th><i class="fa fa-balance-scale"></i> Sisa Qty</th>
                            <th><i class="fa fa-calculator"></i> Total Produksi</th>
                            <th><i class="fa fa-plus-circle"></i> Overhead</th>
                            <th><i class="fa fa-cubes"></i> Bahan</th>
                            <th><i class="fa fa-bookmark"></i> Booking</th>
                        </tr>
                    </thead>
                    <tbody id="modal-body"></tbody>
                </table>
                <div id="modal-lazy-loader" style="display:none;padding:8px;text-align:center;background:#f9f9f9;border:1px solid #ddd;border-top:0;">
                    <i class="fa fa-spinner fa-pulse" style="color:#999;"></i> <span style="font-size:12px;color:#999;">memuat...</span>
                </div>
            </div>
            <div id="modal-pagination" class="text-center" style="padding:10px 0;"></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-success" id="btn-gabungkan" style="display:none;"><i class="fa fa-compress"></i> Gabungkan</button>
            <button type="button" class="btn btn-primary" id="btn-mulai" style="display:none;"><i class="fa fa-play"></i> Mulai</button>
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
.check-item, #check-all {
  -webkit-appearance: none; appearance: none;
  width: 17px; height: 17px; border: 1px solid #ccc; border-radius: 3px;
  background: #fff; cursor: pointer; vertical-align: middle; margin: 0;
  position: relative; outline: none !important;
}
.check-item:checked, #check-all:checked {
  background-color: #03a9f4; border-color: #03a9f4;
}
.check-item:checked::after, #check-all:checked::after {
  content: "\f00c"; font-family: 'FontAwesome';
  position: absolute; top: 50%; left: 50%;
  transform: translate(-50%,-50%); font-size: 11px; color: #fff;
}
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
    var kgFactor = 0.001;
    var uomSymbol = '';
    var uomSatuan = 'gr';
    var prodUom = 'gr';
    var currentPage = 1;
    var lastPage = 1;
    var totalItems = 0;
    var searchTerm = '';
    var bookingPctFilter = 20; // default

    $('#machine_id').select2({ placeholder: '-- Pilih Mesin --', allowClear: true, width: '100%' });

    function fmt(v) {
        var n = parseFloat(v);
        if (isNaN(n)) return '0';
        return n === Math.floor(n) ? n.toString() : parseFloat(n.toFixed(3)).toString();
    }

    function getTotalQty() {
        var total = 0;
        $('.po-qty-input').each(function () {
            total += parseFloat($(this).val()) || 0;
        });
        return total;
    }

    // Open modal
    function openModal() {
        $('#modal-pilih-po').modal('show');
        if ($('#modal-body').children().length === 0) loadModalData(1);
    }

    $('#btn-pilih-po').on('click', openModal);
    $('#po_display').on('click', openModal);

    // Filter booking % change -> reload modal data
    $('#filter-booking-pct').on('change', function () {
        if ($('#modal-pilih-po').hasClass('in')) {
            loadModalData(1);
        }
    });

    function loadModalData(page) {
        $('#modal-loading').show();
        currentPage = page;
        bookingPctFilter = $('#filter-booking-pct').val();
        $.ajax({
            url: '{{ route("ppic.produksi.api.checks") }}',
            data: { search: searchTerm, page: page, booking_pct: bookingPctFilter },
            dataType: 'json',
            success: function (res) {
                hideLazyLoading();
                $('#modal-loading').hide();
                var tbody = $('#modal-body');
                tbody.empty();
                currentPage = (res.pagination && res.pagination.current_page) ? res.pagination.current_page : page;
                lastPage = (res.pagination && res.pagination.last_page) ? res.pagination.last_page : 1;
                totalItems = (res.pagination && res.pagination.total) ? res.pagination.total : 0;

                if (!res.results || res.results.length === 0) {
                    tbody.html('<tr><td colspan="9" class="text-center">Tidak ada data pengecekan tersedia.</td></tr>');
                    $('#modal-pagination').empty();
                    $('#btn-gabungkan, #btn-mulai').hide();
                    return;
                }

                $.each(res.results, function (i, d) {
                    var exhausted = (typeof d.remaining !== 'undefined' && d.remaining <= 0) || parseFloat(d.qty_remaining || 0) <= 0;
                    var isChecked = !!selectedChecks[d.id] && !exhausted;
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
                        '<td class="text-center">' +
                            '<input type="checkbox" class="check-item" value="' + d.id + '" id="check-' + d.id + '" ' + checked + disabled + '>' +
                        '</td>' +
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

                    // store extra data as data attributes on checkbox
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
                hideLazyLoading();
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
        html += '<li class="' + (currentPage >= lastPage ? 'disabled' : '') + '"><a href="javascript:void(0);"' + (currentPage >= lastPage ? '' : ' class="page-btn" data-page="' + (currentPage + 1) + '"') + '>&raquo;</a></li>';
        html += '</ul>';
        $p.html(html);
    }

    $(document).on('click', '.page-btn', function () {
        loadModalData($(this).data('page'));
    });

    $('#modal-search').on('keyup', function () {
        searchTerm = $(this).val();
        showLazyLoading();
        debouncedSearch();
    });

    function debouncedSearch() {
        if (window._searchTimer) clearTimeout(window._searchTimer);
        window._searchTimer = setTimeout(function () {
            loadModalData(1);
        }, 600);
    }

    function showLazyLoading() {
        $('#modal-search-spinner').show();
        $('#modal-pagination').empty();
        $('#btn-gabungkan, #btn-mulai').hide();
    }

    function hideLazyLoading() {
        $('#modal-search-spinner').hide();
    }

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
        var checked = $('#modal-body .check-item:checked');
        var count = checked.length;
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

    // Gabungkan / Mulai
    function confirmSelection() {
        var checked = $('#modal-body .check-item:checked');
        if (checked.length === 0) return;

        // Validate same product & formula
        var first = checked.first();
        var valid = true;
        checked.each(function () {
            if ($(this).data('product') !== first.data('product') || $(this).data('formula') !== first.data('formula')) {
                valid = false;
                return false;
            }
        });
        if (!valid) {
            alert('Produk dan/atau formula tidak sama. Pilih PO dengan produk & formula yang sama.');
            return false;
        }

        // Build selectedChecks & checkDataMap
        selectedChecks = {};
        checkDataMap = {};
        checked.each(function () {
            var id = $(this).val();
            var remaining = parseFloat($(this).data('qty_remaining')) || 0;
            selectedChecks[id] = remaining;
            checkDataMap[id] = {
                netto: parseFloat($(this).data('netto')) || 0,
                overhead_type: $(this).data('overhead_type') || 'None',
                overhead_value: parseFloat($(this).data('overhead_value')) || 0,
                uom_satuan: $(this).data('uom_satuan') || 'gr',
            };
        });

        var d = $(checked[0]).data();

        // Update display text
        var names = [];
        checked.each(function () { names.push($(this).data('po')); });
        $('#po_display').val(names.join(', '));

        // Update all fields
        uomSymbol = d.uom || 'pcs';
        uomSatuan = d.uom_satuan || 'gr';
        kgFactor = (uomSymbol === 'kg' || uomSymbol === 'L') ? 1 : 0.001;
        prodUom = (uomSymbol === 'kg' || uomSymbol === 'L') ? uomSymbol : 'gr';
        $('#total_uom_label').text(uomSymbol);
        $('#total_uom_label2').text(prodUom);
        $('#total_uom').text(prodUom);
        $('.batch-uom').text(uomSymbol);
        $('#product_id').val(d.product_id);
        $('#formula_id').val(d.formula_id);
        $('#netto').val(fmt(d.netto));
        $('#uom_id').val(d.uom_id);
        $('#overhead_type_hidden').val(d.overhead_type || 'None');
        $('#overhead_value_display').val(fmt(d.overhead_value || 0));

        // Render PO cards
        renderPOCards();
        $('#modal-pilih-po').modal('hide');
        return true;
    }

    $('#btn-gabungkan').on('click', confirmSelection);
    $('#btn-mulai').on('click', confirmSelection);

    function renderPOCards() {
        var $container = $('#po-cards');
        $container.empty();

        var ids = Object.keys(selectedChecks);
        if (ids.length === 0) {
            $('#detail-form').hide();
            $('#po_display').val('');
            return;
        }

        // Rebuild data by fetching from checkbox data (still in modal)
        var checked = $('#modal-body .check-item:checked');
        if (checked.length === 0) {
            // fallback: reload modal
            $('#detail-form').hide();
            return;
        }

        var $container = $('#po-cards');
        $container.empty();

        checked.each(function (i) {
            var d = $(this).data();
            var id = $(this).val();
            var cardId = 'po-card-' + id;
            var qtyVal = selectedChecks[id] || d.qty_remaining;
            var card = '<div class="po-card" id="' + cardId + '">' +
                '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">' +
                    '<div>' +
                        '<div class="po-number">' + (d.po || '-') + '</div>' +
                        '<div class="po-info">' + (d.product || '-') + ' — ' + (d.formula || '-') + '</div>' +
                        '<div class="po-info">Qty: ' + (d.qty_remaining || '0') + ' ' + uomSymbol + ' | Netto: ' + fmt(d.netto) + ' ' + (d.uom_satuan || 'gr') + ' | Total: ' + (d.total_produksi || '0').toLocaleString('id-ID') + ' ' + prodUom + ' | Overhead: ' + ((d.overhead_type && d.overhead_type !== 'None') ? d.overhead_type + ' ' + d.overhead_value : '-') + ' | Bahan: ' + (d.bb_cukup || '0') + ' Cukup' + (d.bb_kurang > 0 ? ', ' + d.bb_kurang + ' Kurang' : '') + ' | Booking: ' + (d.bb_booking || '0') + '</div>' +
                    '</div>' +
                    '<div style="display:flex;align-items:center;gap:6px;">' +
                        '<label style="margin:0;font-size:12px;white-space:nowrap;">Qty:</label>' +
                        '<input type="number" step="0.001" class="form-control input-sm po-qty-input" data-check-id="' + id + '" value="' + qtyVal + '" min="0" max="' + d.qty_remaining + '">' +
                        '<span style="font-size:12px;color:#666;">' + uomSymbol + '</span>' +
                        '<input type="hidden" name="po_items[' + i + '][check_id]" value="' + id + '">' +
                        '<input type="hidden" name="po_items[' + i + '][po_id]" value="' + (d.po_id || '') + '">' +
                        '<input type="hidden" name="po_items[' + i + '][po_item_id]" value="' + (d.po_item_id || '') + '">' +
                        '<input type="hidden" name="po_items[' + i + '][qty]" class="po-qty-hidden" value="' + qtyVal + '">' +
                    '</div>' +
                '</div>' +
            '</div>';
            $container.append(card);
            selectedChecks[id] = qtyVal;
        });

        $('#detail-form').show();
        updateTotals();
    }

    $(document).on('input', '.po-qty-input', function () {
        var checkId = $(this).data('check-id');
        var val = parseFloat($(this).val()) || 0;
        var max = parseFloat($(this).attr('max')) || 0;
        if (val > max) { val = max; $(this).val(max); }
        $(this).closest('.po-card').find('.po-qty-hidden').val(val);
        selectedChecks[checkId] = val;
        updateTotals();
    });

    function updateTotals() {
        var totalQty = getTotalQty();
        $('#total_qty_display').val(fmt(totalQty));
        $('#qty_production').val(totalQty);

        // Hitung total produksi per-kartu (overhead masing-masing PO) untuk auto-pilih mesin
        var totalWithOH = 0;
        $('.po-qty-input').each(function () {
            var checkId = $(this).data('check-id');
            var cardQty = parseFloat($(this).val()) || 0;
            var cd = checkDataMap[checkId];
            if (!cd) return;
            var cardBase = cardQty * cd.netto;
            var cardTotal = cardBase;
            if (cd.overhead_type === 'Nominal') cardTotal = cardBase + cd.overhead_value;
            else if (cd.overhead_type === 'Persentase') cardTotal = cardBase * (1 + cd.overhead_value / 100);
            totalWithOH += cardTotal;
        });

        autoSelectMachine(totalWithOH * kgFactor);
        calculateTotal();
    }

    function autoSelectMachine(totalKg) {
        if (!totalKg || totalKg <= 0) return;
        var best = null, bestDiff = Infinity;
        $('#machine_id option').each(function () {
            var cap = parseFloat($(this).data('cap')) || 0;
            if (cap <= 0) return;
            var diff = cap - totalKg;
            if (diff >= 0 && diff < bestDiff) {
                bestDiff = diff;
                best = $(this).val();
            }
        });
        if (!best) {
            var maxCap = 0;
            $('#machine_id option').each(function () {
                var cap = parseFloat($(this).data('cap')) || 0;
                if (cap > maxCap) { maxCap = cap; best = $(this).val(); }
            });
        }
        if (best) {
            $('#machine_id').val(best);
            $('#machine_id').trigger('change.select2');
        }
    }

    $('#machine_id').on('change', function () {
        if ($('#qty_production').val() > 0) calculateTotal();
    });

    $('#total_lot_display').on('input', function () {
        var lot = parseInt($(this).val()) || 0;
        if (lot > 0 && $('#qty_production').val() > 0) {
            calculateTotal(lot);
        }
    });

    $('#form-produksi').on('submit', function (e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('button[type="submit"]');

        if (Object.keys(selectedChecks).length === 0) {
            $('#po_display').addClass('is-invalid');
            return;
        }
        if (getTotalQty() <= 0) {
            alert('Total qty produksi harus lebih dari 0.');
            return;
        }
        if ($('#batch-body tr').length === 0) {
            alert('Silakan pilih mesin dan generate batch terlebih dahulu.');
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
            return;
        }
        var batchMissingMachine = false;
        $('#batch-body .machine-select').each(function () {
            if (!$(this).val()) {
                $(this).addClass('is-invalid');
                batchMissingMachine = true;
            }
        });
        if (batchMissingMachine) {
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
            return;
        }
        var batchEmptyNo = false;
        $('#batch-body input[name$="[batch_no]"]').each(function () {
            if (!$.trim($(this).val())) {
                $(this).addClass('is-invalid');
                batchEmptyNo = true;
            }
        });
        if (batchEmptyNo) {
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
            Swal.fire({ icon: 'warning', title: 'No Batch Kosong', text: 'Isi No Batch pada setiap baris terlebih dahulu.', confirmButtonText: 'OK' });
            return;
        }

        form.find('.is-invalid').removeClass('is-invalid');
        form.find('.invalid-feedback').remove();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function (response) {
                window.location.href = response.redirect || response.url || '{{ route("ppic.produksi.index") }}';
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
                if (xhr.status === 422) {
                    var errors = xhr.responseJSON.errors;
                    form.find('.is-invalid').removeClass('is-invalid');
                    form.find('.invalid-feedback').remove();
                    var msgHtml = '';
                    $.each(errors, function (field, messages) {
                        msgHtml += '<p style="margin:0 0 4px">' + messages[0] + '</p>';
                        var input = form.find('[name="' + field + '"]');
                        if (input.length) {
                            input.addClass('is-invalid');
                            input.after('<div class="invalid-feedback" style="display:block">' + messages[0] + '</div>');
                        } else {
                            var m = field.match(/items\.(\d+)\.(.+)/);
                            if (m) {
                                var el = form.find('[name="items[' + m[1] + '][' + m[2] + ']"]');
                                if (el.length) {
                                    el.addClass('is-invalid');
                                    el.after('<div class="invalid-feedback" style="display:block">' + messages[0] + '</div>');
                                }
                            }
                        }
                    });
                    if (msgHtml) {
                        Swal.fire({ icon: 'error', title: 'Kesalahan Validasi', html: msgHtml, confirmButtonText: 'OK' });
                    }
                } else {
                    Swal.fire({ icon: 'error', title: 'Terjadi Kesalahan', text: 'Terjadi kesalahan server. Silakan coba lagi.', confirmButtonText: 'OK' });
                }
            }
        });
    });

    function calculateTotal(manualLot) {
        var qtyProd = getTotalQty();

        var totalWithOH = 0;
        var totalBase = 0;
        var perCardNettos = [];

        $('.po-qty-input').each(function () {
            var checkId = $(this).data('check-id');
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
                product_id: productId,
                formula_id: $('#formula_id').val(),
                total_qty: qtyProd,
                netto: avgNetto,
                machine_id: machineId,
                uom: uomSymbol,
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

    var IS_SAMPLE = @json(isset($isSample) && $isSample);
    var formulaExpiredYears = null;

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
        $('#batch-section').show();
        var tbody = $('#batch-body');
        tbody.empty();

        var machineOptions = '<option value="">-- Pilih Mesin --</option>';
        @foreach($machines as $m)
            machineOptions += '<option value="{{ $m->id }}" data-cap="{{ rtrim(rtrim(number_format($m->max_cap_kg, 3, '.', ''), '0'), '.') }}">{{ $m->machine_name }} ({{ rtrim(rtrim(number_format($m->max_cap_kg, 3, '.', ''), '0'), '.') }} kg - {{ $m->process_type }})</option>';
        @endforeach

        $.each(items, function (i, item) {
            var qtyUnit = item.qty_unit !== undefined ? item.qty_unit : (item.qty_kg / (kgFactor * (parseFloat($('#netto').val()) || 1)));
            var selectedAttr = defaultMachineId ? ' selected' : '';
            var machineSelect = '<select name="items[' + item.index + '][machine_id]" class="form-control input-sm machine-select">' +
                machineOptions.replace('value="' + defaultMachineId + '"', 'value="' + defaultMachineId + '"' + selectedAttr) +
                '</select>';

            var batchNo = IS_SAMPLE ? '' : item.batch_no;
            var row = '<tr>' +
                '<td class="text-center">' + item.index + '</td>' +
                '<td><input type="text" name="items[' + item.index + '][batch_no]" class="form-control input-sm batch-no" value="' + batchNo + '"></td>' +
                '<td><input type="text" name="items[' + item.index + '][expired_date]" class="form-control input-sm batch-expired-display" value="' + formatBatchExpiry(batchNo) + '" placeholder="MMYY"></td>' +
                '<td><input type="number" step="0.001" name="items[' + item.index + '][qty]" class="form-control input-sm batch-kg" value="' + fmt(item.qty_kg) + '" min="0" style="width:90px"></td>' +
                '<td><input type="text" class="form-control input-sm batch-unit" value="' + fmt(qtyUnit) + '" readonly style="width:80px"></td>' +
                '<td>' + machineSelect + '</td>' +
                '<td><input type="date" name="items[' + item.index + '][production_date]" class="form-control input-sm" value=""></td>' +
                '<td><textarea name="items[' + item.index + '][notes]" class="form-control input-sm" placeholder="Catatan batch" style="width:100%" data-height="100"></textarea></td>' +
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

    // === Draft persistence + beforeunload ===
    function saveDraft() {
        if (Object.keys(selectedChecks).length === 0) {
            sessionStorage.removeItem('ppic_produksi_draft');
            return;
        }
        sessionStorage.setItem('ppic_produksi_draft', JSON.stringify({
            selectedChecks: selectedChecks,
            uomSymbol: uomSymbol,
            kgFactor: kgFactor,
        }));
    }

    function loadDraft() {
        var raw = sessionStorage.getItem('ppic_produksi_draft');
        if (!raw) return;
        try {
            var draft = JSON.parse(raw);
            if (!draft.selectedChecks || Object.keys(draft.selectedChecks).length === 0) {
                sessionStorage.removeItem('ppic_produksi_draft');
                return;
            }
            uomSymbol = draft.uomSymbol || uomSymbol;
            kgFactor = draft.kgFactor || kgFactor;
            selectedChecks = draft.selectedChecks;
            var notice = '<div class="alert alert-info" style="margin-bottom:10px;padding:8px 12px;" id="draft-notice">' +
                '<i class="fa fa-info-circle"></i> Ditemukan draft produksi yang belum disimpan.' +
                ' <button type="button" class="btn btn-sm btn-primary" id="btn-restore-draft"><i class="fa fa-refresh"></i> Lanjutkan</button>' +
                ' <button type="button" class="btn btn-sm btn-default" id="btn-discard-draft">Hapus Draft</button>' +
                '</div>';
            $(notice).insertBefore('#form-produksi');
        } catch(e) {
            sessionStorage.removeItem('ppic_produksi_draft');
        }
    }

    $(document).on('click', '#btn-restore-draft', function () {
        $('#draft-notice').remove();
        openModal();
        var wait = setInterval(function () {
            if ($('#modal-body .check-item').length > 0 && !$('#modal-loading').is(':visible')) {
                clearInterval(wait);
                $('#modal-body .check-item').not(':disabled').each(function () {
                    $(this).prop('checked', selectedChecks[$(this).val()] !== undefined);
                });
                setTimeout(function () {
                    var btn = $('#modal-body .check-item:checked').length > 1 ? '#btn-gabungkan' : '#btn-mulai';
                    $(btn).click();
                    sessionStorage.removeItem('ppic_produksi_draft');
                }, 50);
            }
        }, 200);
    });

    $(document).on('click', '#btn-discard-draft', function () {
        sessionStorage.removeItem('ppic_produksi_draft');
        selectedChecks = {};
        $('#draft-notice').remove();
    });

    $(window).on('beforeunload', function () {
        if (Object.keys(selectedChecks).length > 0) {
            return 'Ada data produksi yang belum disimpan. Yakin ingin meninggalkan halaman?';
        }
    });

    var _origConfirmSelection = confirmSelection;
    confirmSelection = function () {
        var r = _origConfirmSelection.apply(this, arguments);
        if (r) saveDraft();
        return r;
    };
    $(document).on('change', '.po-qty-input', function () { setTimeout(saveDraft, 50); });

    // Load draft on page load
    loadDraft();

    // Clear draft on submit success
    var _origSubmitDone = false;
    $(document).ajaxSuccess(function (e, xhr, settings) {
        if (settings.url.indexOf('produksi/store') > -1 || settings.url.indexOf('produksi') && settings.type === 'POST') {
            if (xhr.status === 200) {
                sessionStorage.removeItem('ppic_produksi_draft');
                $(window).off('beforeunload');
            }
        }
    });

});
</script>
@endpush