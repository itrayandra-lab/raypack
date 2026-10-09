@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-shopping-cart"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">

                {{-- Filter --}}
                <div class="panel panel-default" style="margin-bottom:15px;">
                    <div class="panel-body" style="padding:12px 15px;">
                        <div style="margin-bottom:10px; padding-bottom:8px; border-bottom:1px solid #eee;">
                            <h4 class="panel-title" style="font-size:13px; font-weight:600;">
                                <i class="fa fa-filter"></i> Filter Laporan
                            </h4>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Dari Tanggal</label>
                                <input type="date" id="filter-start" class="form-control input-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Sampai Tanggal</label>
                                <input type="date" id="filter-end" class="form-control input-sm">
                            </div>
                            <div class="col-md-6">
                                <label class="control-label" style="font-size:11px;">Supplier (opsional)</label>
                                <select id="filter-supplier" class="form-control input-sm" style="width:100%;">
                                    <option value="all">Semua Supplier</option>
                                </select>
                            </div>
                        </div>
                        <div class="row" style="margin-top:8px;">
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">No PO</label>
                                <input type="text" id="filter-po-number" class="form-control input-sm" placeholder="Cari nomor PO...">
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Item Nama</label>
                                <input type="text" id="filter-item-name" class="form-control input-sm" placeholder="Cari nama item / BB...">
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Status</label>
                                <select id="filter-status" class="form-control input-sm">
                                    <option value="all">Semua Status</option>
                                    @foreach ($statusOptions as $st)
                                        <option value="{{ $st }}">{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Tipe Item</label>
                                <select id="filter-item-type" class="form-control input-sm">
                                    <option value="all">Semua Tipe</option>
                                    <option value="INGREDIENT">Bahan Baku</option>
                                    <option value="PACKAGING">Kemasan</option>
                                    <option value="OTHER">Lainnya</option>
                                </select>
                            </div>
                        </div>
                        <div class="row" style="margin-top:8px;">
                            <div class="col-md-12 text-right">
                                <button id="btn-filter" class="btn btn-primary btn-sm">
                                    <i class="fa fa-search"></i> Filter
                                </button>
                                <button id="btn-reset" class="btn btn-default btn-sm">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                                @can('export report purchasing')
                                    <button id="btn-export-excel" class="btn btn-success btn-sm">
                                        <i class="fa fa-file-excel-o"></i> Export
                                    </button>
                                @endcan
                                <span style="border-left:1px solid #ccc; margin:0 8px; height:28px; display:inline-block; vertical-align:middle;"></span>
                                <div class="btn-group">
                                    <button id="btn-view-list" class="btn btn-sm btn-primary active">
                                        <i class="fa fa-list"></i> List
                                    </button>
                                    <button id="btn-view-chart" class="btn btn-sm btn-default">
                                        <i class="fa fa-bar-chart"></i> Grafik
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- VIEW: LIST --}}
                <div id="view-list">
                    <div style="margin-bottom:10px;">
                        <div class="btn-group">
                            <button id="btn-tab-header" class="btn btn-sm btn-primary active">
                                <i class="fa fa-list"></i> List Header
                            </button>
                            <button id="btn-tab-item" class="btn btn-sm btn-default">
                                <i class="fa fa-th-list"></i> List Item
                            </button>
                        </div>
                    </div>

                    <div id="table-header-wrap">
                        <table id="report-table" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th width="4%">No</th>
                                    <th>PO Number</th>
                                    <th>Tanggal PO</th>
                                    <th>Supplier</th>
                                    <th>Status</th>
                                    <th>PPN</th>
                                    <th>Biaya Tambahan</th>
                                    <th>Grand Total</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                    <div id="table-item-wrap" style="display:none;">
                        <table id="report-item-table" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th width="4%">No</th>
                                    <th>PO Number</th>
                                    <th>Tanggal PO</th>
                                    <th>Item Nama</th>
                                    <th>Tipe</th>
                                    <th>Supplier</th>
                                    <th>Qty</th>
                                    <th>Harga Satuan</th>
                                    <th>Total</th>
                                    <th>PPN</th>
                                    <th>Biaya Tambahan</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>

                {{-- VIEW: GRAFIK --}}
                <div id="view-chart" style="display:none;">

                    {{-- Summary Cards --}}
                    <div class="row" id="summary-cards" style="margin-bottom:20px;"></div>

                    <div class="row">
                        <div class="col-md-7">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-line-chart text-success"></i>
                                            Tren Nominal Pembelian per Bulan
                                        </h4>
                                        <button id="btn-download-monthly" class="btn btn-primary btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-monthly-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-monthly" height="170"></canvas>
                                    <p class="text-muted text-center" style="font-size:10px; margin:4px 0 0;">
                                        <i class="fa fa-info-circle"></i> Total grand total PO per bulan (diluar PO dibatalkan)
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-pie-chart text-info"></i>
                                            Distribusi Tipe Item (by Qty)
                                        </h4>
                                        <button id="btn-download-type" class="btn btn-info btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-type-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body" style="text-align:center;">
                                    <div style="max-width:240px; margin:0 auto;">
                                        <canvas id="chart-type" height="170"></canvas>
                                    </div>
                                    <div id="type-legend" style="margin-top:12px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row" style="margin-top:20px;">
                        <div class="col-md-6">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-cube text-warning"></i>
                                            Top 10 Barang Paling Sering Dibeli
                                        </h4>
                                        <button id="btn-download-top-items" class="btn btn-warning btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-top-items-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-top-items" height="190"></canvas>
                                    <p class="text-muted text-center" style="font-size:10px; margin:4px 0 0;">
                                        <i class="fa fa-info-circle"></i> Barang dengan total quantity terbanyak
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-truck text-primary"></i>
                                            Top 10 Supplier (by Jumlah PO)
                                        </h4>
                                        <button id="btn-download-top-suppliers" class="btn btn-primary btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-top-suppliers-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-top-suppliers" height="190"></canvas>
                                    <p class="text-muted text-center" style="font-size:10px; margin:4px 0 0;">
                                        <i class="fa fa-info-circle"></i> Supplier dengan jumlah PO terbanyak
                                    </p>
                                </div>
                            </div>
                    </div>
                </div>

                <div class="row" style="margin-top:20px;">
                    <div class="col-md-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <div style="display:flex; align-items:center; justify-content:space-between;">
                                    <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                        <i class="fa fa-money text-success"></i>
                                        Top 10 Barang Berdasarkan Total Nilai Pembelian
                                    </h4>
                                    <button id="btn-download-top-price" class="btn btn-success btn-xs btn-download-chart">
                                        <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                    </button>
                                </div>
                                <small class="text-muted" id="chart-top-price-period-label" style="font-weight:400;"></small>
                            </div>
                            <div class="panel-body">
                                <canvas id="chart-top-price" height="150"></canvas>
                                <p class="text-muted text-center" style="font-size:10px; margin:4px 0 0;">
                                    <i class="fa fa-info-circle"></i> Barang dengan total nilai pembelian terbesar
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row" style="margin-top:20px;">
                    <div class="col-md-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <div style="display:flex; align-items:center; justify-content:space-between;">
                                    <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                        <i class="fa fa-bank text-primary"></i>
                                        Top 10 Supplier Berdasarkan Total Nilai Pembelian
                                    </h4>
                                    <button id="btn-download-top-suppliers-price" class="btn btn-primary btn-xs btn-download-chart">
                                        <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                    </button>
                                </div>
                                <small class="text-muted" id="chart-top-suppliers-price-period-label" style="font-weight:400;"></small>
                            </div>
                            <div class="panel-body">
                                <canvas id="chart-top-suppliers-price" height="150"></canvas>
                                <p class="text-muted text-center" style="font-size:10px; margin:4px 0 0;">
                                    <i class="fa fa-info-circle"></i> Supplier dengan total nilai pembelian terbesar
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">
<style>
.summary-card {
    border-radius: 8px;
    padding: 14px 16px;
    color: #fff;
    margin-bottom: 10px;
}
.summary-card .card-value { font-size: 26px; font-weight: 700; line-height: 1.1; }
.summary-card .card-label { font-size: 12px; opacity: .85; margin-top: 4px; }
.summary-card .card-icon  { font-size: 32px; opacity: .3; float: right; margin-top: -10px; }
.btn-download-chart { white-space: nowrap; overflow: hidden; }
.btn-download-chart .btn-download-label {
    display: inline-block;
    max-width: 0;
    overflow: hidden;
    white-space: nowrap;
    vertical-align: middle;
    opacity: 0;
    transition: max-width .3s ease, opacity .3s ease, margin-left .3s ease;
}
.btn-download-chart:hover .btn-download-label {
    max-width: 150px;
    opacity: 1;
    margin-left: 5px;
}
</style>
@endpush

@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css" />
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script src="{{ asset('js/driver-report-tour.js') }}"></script>
<script>initReportTour('purchasing', 'purchasing_report_tour_seen');</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(document).ready(function() {

    $('#filter-supplier').select2({
        placeholder: 'Ketik untuk mencari...',
        allowClear: true,
        minimumInputLength: 0,
        ajax: {
            url: '{{ route("report.purchasing.search-suppliers") }}',
            delay: 250,
            dataType: 'json',
            cache: true,
            data: function(params) {
                return { q: params.term };
            },
            processResults: function(data) {
                var results = [{ id: 'all', text: 'Semua Supplier' }];
                if (data.results) {
                    data.results.forEach(function(item) {
                        results.push(item);
                    });
                }
                return { results: results };
            }
        }
    });

    // ── Periode default (tahun berjalan) ─────────────────────────────────────
    const currentYear = new Date().getFullYear();
    $('#filter-start').val(currentYear + '-01-01');
    $('#filter-end').val(currentYear + '-12-31');

    $('#filter-start, #filter-end').on('change', function() {
        $(this).data('manual', true);
    });

    function daysBetween(a, b) {
        const d1 = new Date(a), d2 = new Date(b);
        return Math.abs((d2 - d1) / (1000*60*60*24));
    }

    function getParams() {
        return {
            supplier_id: $('#filter-supplier').val() || 'all',
            item_name:   $('#filter-item-name').val(),
            po_number:   $('#filter-po-number').val(),
            status:      $('#filter-status').val(),
            item_type:   $('#filter-item-type').val(),
            date_from:   $('#filter-start').val(),
            date_to:     $('#filter-end').val(),
        };
    }

    // ── DataTable ────────────────────────────────────────────────────────────
    const table = $('#report-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('report.purchasing.index') }}",
            data: d => { Object.assign(d, getParams()); }
        },
        columns: [
            { data: 'DT_RowIndex',         name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'po_number_link',      name: 'po_number', orderable: true },
            { data: 'po_date_display',     name: 'po_date', orderable: true },
            { data: 'supplier_name',       name: 'supplier_id', orderable: false, searchable: false },
            { data: 'status_badge',        name: 'status', orderable: true },
            { data: 'ppn_display',         name: 'tax_amount', orderable: true },
            { data: 'biaya_tambahan_display', name: 'biaya_tambahan', orderable: true },
            { data: 'grand_total_display', name: 'grand_total', orderable: true },
        ],
        order: [[2, 'desc']],
        pageLength: 25,
        language: { processing: "Memuat...", zeroRecords: "Tidak ada data", emptyTable: "Tidak ada data" }
    });

    $.fn.dataTable.ext.errMode = 'none';
    table.on('error.dt', function(e, settings, techNote, message) {
        try {
            const err = JSON.parse(message);
            if (err.error) alert(err.error);
        } catch(_) {}
    });

    // ── Item DataTable ─────────────────────────────────────────────────────
    const itemTable = $('#report-item-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('report.purchasing.index') }}",
            data: d => { Object.assign(d, getParams(), { tab: 'item' }); }
        },
        columns: [
            { data: 'DT_RowIndex',      name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'po_number_link',   name: 'po_hdr.po_number', orderable: true },
            { data: 'po_date_display',  name: 'po_hdr.po_date', orderable: true },
            { data: 'item_name_display', name: 't_procurement_order_item.item_name', orderable: true },
            { data: 'type_label',       name: 't_procurement_order_item.item_type', orderable: true },
            { data: 'supplier_name',    name: 'po_hdr.supplier_id', orderable: false, searchable: false },
            { data: 'qty_unit',         name: 't_procurement_order_item.quantity', orderable: true },
            { data: 'price_disp',       name: 't_procurement_order_item.idr_result', orderable: true },
            { data: 'total_disp',       name: 't_procurement_order_item.total_price', orderable: true },
            { data: 'ppn_display',      name: 'po_hdr.tax_amount', orderable: true },
            { data: 'biaya_tambahan_display', name: 'po_hdr.biaya_tambahan', orderable: true },
        ],
        order: [[2, 'desc']],
        pageLength: 25,
        language: { processing: "Memuat...", zeroRecords: "Tidak ada data", emptyTable: "Tidak ada data" }
    });
    itemTable.on('error.dt', function(e, settings, techNote, message) {
        try {
            const err = JSON.parse(message);
            if (err.error) alert(err.error);
        } catch(_) {}
    });

    // ── Toggle List Header / List Item ─────────────────────────────────────
    function reloadActiveList() {
        if ($('#table-header-wrap').is(':visible')) table.ajax.reload();
        else itemTable.ajax.reload();
    }

    $('#btn-tab-header').on('click', function() {
        $(this).addClass('btn-primary active').removeClass('btn-default');
        $('#btn-tab-item').addClass('btn-default').removeClass('btn-primary active');
        $('#table-header-wrap').show();
        $('#table-item-wrap').hide();
        table.ajax.reload();
    });

    $('#btn-tab-item').on('click', function() {
        $(this).addClass('btn-primary active').removeClass('btn-default');
        $('#btn-tab-header').addClass('btn-default').removeClass('btn-primary active');
        $('#table-item-wrap').show();
        $('#table-header-wrap').hide();
        itemTable.ajax.reload();
    });

    // ── Chart instances ──────────────────────────────────────────────────────
    let monthlyChart    = null;
    let typeChart       = null;
    let topItemsChart   = null;
    let topSuppliersChart = null;
    let topPriceChart   = null;
    let topSuppliersPriceChart = null;

    const monthLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

    function formatDateId(dateStr) {
        if (!dateStr) return '';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        const d = parseInt(parts[2], 10);
        const m = parseInt(parts[1], 10) - 1;
        return d + ' ' + monthLabels[m] + ' ' + parts[0];
    }

    function formatCurrency(val) {
        return 'Rp ' + Number(val).toLocaleString('id-ID');
    }

    // Label nilai di ujung setiap batang horizontal (Chart.js inline plugin)
    const hBarValueLabels = {
        id: 'hBarValueLabels',
        afterDatasetsDraw(chart, args, opts) {
            const ctx = chart.ctx;
            const meta = chart.getDatasetMeta(0);
            if (!meta || meta.hidden) return;
            const values = chart.data.datasets[0].data;

            ctx.save();
            ctx.font = '600 11px "Helvetica Neue", Arial, sans-serif';
            ctx.fillStyle = opts.color || '#2c3e50';
            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';

            meta.data.forEach((bar, i) => {
                const v = values[i];
                if (v === undefined || v === null) return;
                const label = (opts.formatter ? opts.formatter(v) : v);
                ctx.fillText(label, bar.x + 6, bar.y);
            });

            ctx.restore();
        }
    };

    function quantityLabel(val) {
        return Number(val).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    }

    function loadCharts() {
        $.get("{{ route('report.purchasing.index') }}", { ...getParams(), monthly: 1 })
            .done(function(res) {

            const s = $('#filter-start').val(), e = $('#filter-end').val();
            const periodText = s && e ? ' — ' + formatDateId(s) + ' s/d ' + formatDateId(e) : '';
             ['#chart-monthly-period-label', '#chart-type-period-label',
              '#chart-top-items-period-label', '#chart-top-suppliers-period-label',
              '#chart-top-price-period-label', '#chart-top-suppliers-price-period-label'].forEach(function(id) {
                $(id).text(periodText);
            });

            // ── Summary Cards ────────────────────────────────────────────────
            const sum = res.summary || {};
            const cardDefs = [
                { color: '#27ae60', icon: 'fa-money',
                  value: formatCurrency(sum.total_nominal || 0), label: 'Total Nominal Pembelian' },
                { color: '#2c3e50', icon: 'fa-inbox',
                  value: Number(sum.total_po || 0).toLocaleString('id-ID'), label: 'Jumlah PO' },
                { color: '#3498db', icon: 'fa-cubes',
                  value: Number(sum.total_items || 0).toLocaleString('id-ID'), label: 'Jumlah Baris Item' },
            ];
            let cardHtml = '';
            cardDefs.forEach(c => {
                cardHtml += `
                    <div class="col-md-4 col-sm-6">
                        <div class="summary-card" style="background:${c.color};">
                            <i class="fa ${c.icon} card-icon"></i>
                            <div class="card-value">${c.value}</div>
                            <div class="card-label">${c.label}</div>
                        </div>
                    </div>`;
            });
            $('#summary-cards').html(cardHtml);

            // ── Tren Nominal per Bulan ───────────────────────────────────────
            const nominal = res.monthly.map(r => r.nominal);
            const hasVal = nominal.some(v => v > 0);
            if (monthlyChart) monthlyChart.destroy();
            if (hasVal) {
                monthlyChart = new Chart(document.getElementById('chart-monthly'), {
                    type: 'line',
                    data: {
                        labels: monthLabels,
                        datasets: [{
                            label: 'Nominal (Rp)',
                            data: nominal,
                            borderColor: '#27ae60',
                            backgroundColor: 'rgba(39,174,96,0.12)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3,
                            pointBackgroundColor: '#27ae60',
                            pointRadius: 4,
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: ctx => ' ' + formatCurrency(ctx.parsed.y)
                                }
                            }
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { font: { size: 10 }, callback: v => formatCurrency(v) }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                        }
                    }
                });
            } else {
                const ctx = document.getElementById('chart-monthly').getContext('2d');
                ctx.clearRect(0, 0, ctx.canvas.width, ctx.canvas.height);
                ctx.font = '12px sans-serif';
                ctx.fillStyle = '#999';
                ctx.textAlign = 'center';
                ctx.fillText('Belum ada data nominal', ctx.canvas.width / 2, ctx.canvas.height / 2);
            }

            // ── Distribusi Tipe Item ─────────────────────────────────────────
            const typeColors = ['#27ae60', '#3498db', '#f39c12'];
            const typeData = res.type_dist || [];
            if (typeChart) typeChart.destroy();
            if (typeData.length > 0) {
                typeChart = new Chart(document.getElementById('chart-type'), {
                    type: 'doughnut',
                    data: {
                        labels: typeData.map(t => t.type_label),
                        datasets: [{ data: typeData.map(t => t.qty), backgroundColor: typeColors, borderWidth: 2 }]
                    },
                    options: {
                        responsive: true,
                        cutout: '60%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: ctx => ' ' + ctx.label + ': ' + quantityLabel(ctx.parsed) +
                                        ' (' + (ctx.dataset.data.reduce((a,b)=>a+b,0) > 0
                                            ? Math.round(ctx.parsed / ctx.dataset.data.reduce((a,b)=>a+b,0) * 100) : 0) + '%)'
                                }
                            }
                        }
                    }
                });
                let legendHtml = '<div style="display:flex;flex-wrap:wrap;gap:6px;">';
                const totalQty = typeData.reduce((a,b)=>a+b.qty,0);
                typeData.forEach((t,i) => {
                    const pct = totalQty > 0 ? Math.round(t.qty/totalQty*100) : 0;
                    legendHtml += `<span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;background:#f5f5f5;padding:3px 8px;border-radius:12px;">
                        <span style="width:10px;height:10px;border-radius:50%;background:${typeColors[i] || '#95a5a6'};display:inline-block;"></span>
                        ${t.type_label}: <strong>${quantityLabel(t.qty)}</strong> <span class="text-muted">(${pct}%)</span>
                    </span>`;
                });
                legendHtml += '</div>';
                $('#type-legend').html(legendHtml);
            } else {
                $('#type-legend').html('<p class="text-muted">Belum ada data</p>');
            }

            // ── Top 10 Barang Paling Sering Dibeli ───────────────────────────
            if (topItemsChart) topItemsChart.destroy();
            if (res.top_items && res.top_items.length > 0) {
                const labels = res.top_items.map(i => i.name).reverse();
                const values = res.top_items.map(i => i.qty).reverse();
                const colors = values.map((v, i) => 'hsla(' + (150 - i * 9) + ', 60%, 50%, 0.8)').reverse();
                topItemsChart = new Chart(document.getElementById('chart-top-items'), {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{ data: values, backgroundColor: colors, borderWidth: 1 }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { label: ctx => ' Qty: ' + quantityLabel(ctx.parsed.x) } }
                        },
                        scales: {
                            x: { beginAtZero: true, ticks: { font: { size: 10 } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            y: { grid: { display: false }, ticks: { font: { size: 10 } } }
                        }
                    }
                });
            } else {
                const ctx = document.getElementById('chart-top-items').getContext('2d');
                ctx.font = '12px sans-serif'; ctx.fillStyle = '#999'; ctx.textAlign = 'center';
                ctx.clearRect(0, 0, ctx.canvas.width, ctx.canvas.height);
                ctx.fillText('Belum ada data', ctx.canvas.width / 2, ctx.canvas.height / 2);
            }

            // ── Top 10 Barang Berdasarkan Total Nilai Pembelian ─────────────
            if (topPriceChart) topPriceChart.destroy();
            if (res.top_items_price && res.top_items_price.length > 0) {
                const labels = res.top_items_price.map(i => i.name).reverse();
                const values = res.top_items_price.map(i => i.value).reverse();
                const colors = values.map((v, i) => 'hsla(' + (260 - i * 10) + ', 60%, 50%, 0.8)').reverse();
                topPriceChart = new Chart(document.getElementById('chart-top-price'), {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{ data: values, backgroundColor: colors, borderWidth: 1 }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        layout: { padding: { right: 90 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { label: ctx => ' ' + formatCurrency(ctx.parsed.x) } },
                            hBarValueLabels: { color: '#2c3e50', formatter: function(v) { return formatCurrency(v); } }
                        },
                        scales: {
                            x: { beginAtZero: true, ticks: { font: { size: 10 }, callback: function(v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            y: { grid: { display: false }, ticks: { font: { size: 10 } } }
                        }
                    },
                    plugins: [hBarValueLabels]
                });
            } else {
                const ctx = document.getElementById('chart-top-price').getContext('2d');
                ctx.font = '12px sans-serif'; ctx.fillStyle = '#999'; ctx.textAlign = 'center';
                ctx.clearRect(0, 0, ctx.canvas.width, ctx.canvas.height);
                ctx.fillText('Belum ada data', ctx.canvas.width / 2, ctx.canvas.height / 2);
            }

            // ── Top 10 Supplier Berdasarkan Total Nilai Pembelian ───────────
            if (topSuppliersPriceChart) topSuppliersPriceChart.destroy();
            if (res.top_suppliers_price && res.top_suppliers_price.length > 0) {
                const sLabels = res.top_suppliers_price.map(s => s.supplier).reverse();
                const sValues = res.top_suppliers_price.map(s => s.nominal).reverse();
                const sColors = sValues.map((v, i) => 'hsla(' + (200 - i * 10) + ', 60%, 45%, 0.8)').reverse();
                topSuppliersPriceChart = new Chart(document.getElementById('chart-top-suppliers-price'), {
                    type: 'bar',
                    data: {
                        labels: sLabels,
                        datasets: [{ data: sValues, backgroundColor: sColors, borderWidth: 1 }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        layout: { padding: { right: 90 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { label: ctx => ' ' + formatCurrency(ctx.parsed.x) } },
                            hBarValueLabels: { color: '#2c3e50', formatter: function(v) { return formatCurrency(v); } }
                        },
                        scales: {
                            x: { beginAtZero: true, ticks: { font: { size: 10 }, callback: function(v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            y: { grid: { display: false }, ticks: { font: { size: 10 } } }
                        }
                    },
                    plugins: [hBarValueLabels]
                });
            } else {
                const ctx2 = document.getElementById('chart-top-suppliers-price').getContext('2d');
                ctx2.font = '12px sans-serif'; ctx2.fillStyle = '#999'; ctx2.textAlign = 'center';
                ctx2.clearRect(0, 0, ctx2.canvas.width, ctx2.canvas.height);
                ctx2.fillText('Belum ada data', ctx2.canvas.width / 2, ctx2.canvas.height / 2);
            }

            // ── Top 10 Supplier ──────────────────────────────────────────────
            if (topSuppliersChart) topSuppliersChart.destroy();
            if (res.top_suppliers && res.top_suppliers.length > 0) {
                const labels = res.top_suppliers.map(s => s.supplier).reverse();
                const values = res.top_suppliers.map(s => s.po).reverse();
                const colors = values.map((v, i) => 'hsla(' + (210 - i * 12) + ', 65%, 50%, 0.8)').reverse();
                topSuppliersChart = new Chart(document.getElementById('chart-top-suppliers'), {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{ data: values, backgroundColor: colors, borderWidth: 1 }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { label: ctx => ' PO: ' + ctx.parsed.x } }
                        },
                        scales: {
                            x: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 10 } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            y: { grid: { display: false }, ticks: { font: { size: 10 } } }
                        }
                    }
                });
            } else {
                const ctx = document.getElementById('chart-top-suppliers').getContext('2d');
                ctx.font = '12px sans-serif'; ctx.fillStyle = '#999'; ctx.textAlign = 'center';
                ctx.clearRect(0, 0, ctx.canvas.width, ctx.canvas.height);
                ctx.fillText('Belum ada data', ctx.canvas.width / 2, ctx.canvas.height / 2);
            }

        })
        .fail(function(xhr) {
            if (xhr.status === 422 && xhr.responseJSON?.error) {
                alert(xhr.responseJSON.error);
            }
        });
    }

    // ── Download panel as PNG ────────────────────────────────────────────────
    function downloadPanel(button, fileName) {
        const panel = $(button).closest('.panel');
        const btn   = $(button);
        const originalHtml = btn.html();
        btn.html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...').prop('disabled', true);
        html2canvas(panel[0], {
            backgroundColor: '#fff',
            scale: 2,
            ignoreElements: function(el) { return el === btn[0]; }
        }).then(function(canvas) {
            const a = document.createElement('a');
            a.href = canvas.toDataURL('image/png');
            a.download = fileName;
            a.click();
            btn.html(originalHtml).prop('disabled', false);
        }).catch(function() {
            btn.html(originalHtml).prop('disabled', false);
        });
    }

    $('#btn-download-monthly').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'tren-nominal-pembelian-per-bulan.png');
    });
    $('#btn-download-type').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'distribusi-tipe-item.png');
    });
    $('#btn-download-top-items').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'top-10-barang-paling-sering-dibeli.png');
    });
    $('#btn-download-top-suppliers').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'top-10-supplier-po.png');
    });
    $('#btn-download-top-price').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'top-10-barang-nilai-pembelian.png');
    });
    $('#btn-download-top-suppliers-price').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'top-10-supplier-nilai-pembelian.png');
    });
    // ── Toggle view ──────────────────────────────────────────────────────────
    $('#btn-view-list').on('click', function() {
        $(this).addClass('btn-primary active').removeClass('btn-default');
        $('#btn-view-chart').addClass('btn-default').removeClass('btn-primary active');
        $('#view-list').show();
        $('#view-chart').hide();
    });

    $('#btn-view-chart').on('click', function() {
        $(this).addClass('btn-primary active').removeClass('btn-default');
        $('#btn-view-list').addClass('btn-default').removeClass('btn-primary active');
        $('#view-list').hide();
        $('#view-chart').show();
        loadCharts();
    });

    // ── Filter ───────────────────────────────────────────────────────────────
    $('#btn-filter').on('click', function() {
        const s = $('#filter-start').val(), e = $('#filter-end').val();
        if (s && e && daysBetween(s, e) > 366) {
            alert('Rentang tanggal maksimal 1 tahun (366 hari).');
            return;
        }
        if ($('#view-chart').is(':visible')) loadCharts();
        else reloadActiveList();
    });

    $('#btn-reset').on('click', function() {
        $('#filter-start').val(currentYear + '-01-01');
        $('#filter-end').val(currentYear + '-12-31');
        $('#filter-supplier').val('all').trigger('change');
        $('#filter-po-number').val('');
        $('#filter-item-name').val('');
        $('#filter-status').val('all');
        $('#filter-item-type').val('all');
        if ($('#view-chart').is(':visible')) loadCharts();
        else reloadActiveList();
    });

    $('#btn-export-excel').on('click', function() {
        const s = $('#filter-start').val(), e = $('#filter-end').val();
        if (s && e && daysBetween(s, e) > 366) {
            alert('Rentang tanggal maksimal 1 tahun (366 hari).');
            return;
        }
        const params = new URLSearchParams();
        params.set('supplier_id', $('#filter-supplier').val() || 'all');
        params.set('item_name',   $('#filter-item-name').val());
        params.set('po_number',   $('#filter-po-number').val());
        params.set('status',      $('#filter-status').val());
        params.set('item_type',   $('#filter-item-type').val());
        if (s) params.set('date_from', s);
        if (e) params.set('date_to', e);
        window.location.href = "{{ route('report.purchasing.export-excel') }}?" + params.toString();
    });

});
</script>
@endpush