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
                    <div class="panel-body report-filter-section" style="padding:12px 15px;">
                        <div style="margin-bottom:10px; padding-bottom:8px; border-bottom:1px solid #eee;">
                            <h4 class="panel-title" style="font-size:13px; font-weight:600;">
                                <i class="fa fa-filter"></i> Filter Laporan
                            </h4>
                        </div>
                        <div class="row">
                            <div class="col-lg-2 col-md-3 col-sm-6 col-xs-12 report-filter-col">
                                <label class="control-label" style="font-size:11px;">Company</label>
                                <select id="filter-company" class="form-control input-sm" style="width:100%;">
                                    @if ($hasMultipleCompanies)
                                        <option value="all" {{ $activeCompanyId === 'all' ? 'selected' : '' }}>All Company</option>
                                    @endif
                                    @foreach ($userCompanies as $c)
                                        <option value="{{ $c->id }}" {{ $activeCompanyId == $c->id ? 'selected' : '' }}>{{ $c->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-4 col-md-6 col-sm-12 col-xs-12 report-filter-col">
                                <label class="control-label" style="font-size:11px;">Customer</label>
                                <select id="filter-customer" class="form-control input-sm" multiple style="width:100%;"></select>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-6 col-xs-12 report-filter-col">
                                <label class="control-label" style="font-size:11px;">Status</label>
                                <select id="filter-status" class="form-control input-sm">
                                    <option value="all">Semua Status</option>
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending</option>
                                    <option value="confirmed">Confirmed</option>
                                    <option value="process">Process</option>
                                    <option value="cancel">Cancel</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-6 col-xs-12 report-filter-col">
                                <label class="control-label" style="font-size:11px;">Dari Tanggal</label>
                                <input type="date" id="filter-start" class="form-control input-sm">
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-6 col-xs-12 report-filter-col">
                                <label class="control-label" style="font-size:11px;">Sampai Tanggal</label>
                                <input type="date" id="filter-end" class="form-control input-sm">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-4 col-md-6 col-sm-12 col-xs-12 report-filter-col">
                                <label class="control-label" style="font-size:11px;">Brand</label>
                                <select id="filter-brand" class="form-control input-sm" multiple style="width:100%;"></select>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-6 col-xs-12 report-filter-col">
                                <label class="control-label" style="font-size:11px;">Sales PIC</label>
                                <select id="filter-sales-pic" class="form-control input-sm" style="width:100%;">
                                    <option value="all">Semua Sales PIC</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-6 col-xs-12 report-filter-col">
                                <label class="control-label" style="font-size:11px;">Dibuat Oleh</label>
                                <select id="filter-creator" class="form-control input-sm" style="width:100%;">
                                    <option value="all">Semua Pembuat</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-6 col-xs-12 report-filter-col">
                                <label class="control-label" style="font-size:11px;">Category</label>
                                <select id="filter-category" class="form-control input-sm" style="width:100%;">
                                    <option value="all">Semua Category</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-6 col-xs-12 report-filter-col">
                                <label class="control-label" style="font-size:11px;">No. PO</label>
                                <input type="text" id="filter-po-number" class="form-control input-sm" placeholder="Cari No PO...">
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
                                @can('export report purchase order')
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
                    <table id="report-table" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th width="4%">No</th>
                                <th>PO Number</th>
                                <th>PO Date</th>
                                <th>Customer</th>
                                <th>Brand</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Grand Total</th>
                            </tr>
                        </thead>
                    </table>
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
                                            <i class="fa fa-bar-chart text-primary"></i>
                                            Tren PO per Bulan
                                        </h4>
                                        <button id="btn-download-bar" class="btn btn-primary btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-bar" height="160"></canvas>
                                    <p class="text-muted text-center" style="font-size:10px; margin:4px 0 0;">
                                        <i class="fa fa-info-circle"></i> Dihitung dari jumlah PO per status tiap bulan
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-money text-success"></i>
                                            Total Nilai PO per Bulan
                                        </h4>
                                        <button id="btn-download-value" class="btn btn-success btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-value-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-total-value" height="140"></canvas>
                                    <p class="text-muted text-center" style="font-size:10px; margin:4px 0 0;">
                                        <i class="fa fa-info-circle"></i> Total grand total PO per bulan
                                    </p>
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
                                            <i class="fa fa-pie-chart text-success"></i>
                                            Distribusi Berdasarkan Status
                                        </h4>
                                        <button id="btn-download-doughnut" class="btn btn-info btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-doughnut-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body" style="text-align:center;">
                                    <div style="max-width:240px; margin:0 auto;">
                                        <canvas id="chart-doughnut" height="180"></canvas>
                                    </div>
                                    <div id="status-legend" style="margin-top:12px;"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-trophy text-warning"></i>
                                            Top 10 Customer (by Total Nilai)
                                        </h4>
                                        <button id="btn-download-top" class="btn btn-warning btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-top-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-top-customers" height="180"></canvas>
                                    <p class="text-muted text-center" style="font-size:10px; margin:4px 0 0;">
                                        <i class="fa fa-info-circle"></i> Customer dengan total nilai PO tertinggi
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
    position: relative;
    min-height: 80px;
    margin-bottom: 12px;
}
.summary-card .card-icon {
    position: absolute;
    top: 12px;
    right: 16px;
    font-size: 28px;
    opacity: 0.3;
}
.summary-card .card-value {
    font-size: 26px;
    font-weight: 700;
    line-height: 1.1;
}
.summary-card .card-label {
    font-size: 12px;
    opacity: 0.85;
    margin-top: 2px;
}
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
/* ── Uniform filter controls ─────────────────────────────────────────────── */
.report-filter-section .form-control.input-sm {
    height: 30px;
    padding: 5px 10px;
    font-size: 12px;
    border: 1px solid #d2d6de;
    border-radius: 3px;
    box-shadow: none;
}
.report-filter-section .select2-container {
    display: inline-block;
    width: 100% !important;
    font-size: 12px;
}
.report-filter-section .select2-container--default .select2-selection--single {
    height: 30px;
    background-color: #fff;
    border: 1px solid #d2d6de;
    border-radius: 3px;
    box-shadow: none;
}
.report-filter-section .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 28px;
    padding-left: 10px;
    padding-right: 24px;
    color: #555;
}
.report-filter-section .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 28px;
    right: 4px;
}
.report-filter-section .select2-container--default .select2-selection--single .select2-selection__placeholder {
    color: #999;
}
.report-filter-section .select2-container--default.select2-container--focus .select2-selection--single,
.report-filter-section .select2-container--default.select2-container--open .select2-selection--single {
    border-color: #3c8dbc;
}
.report-filter-section .report-filter-col {
    margin-bottom: 10px;
}
.report-filter-section .select2-container--default .select2-selection--multiple {
    min-height: 30px;
    height: 30px;
    background-color: #fff;
    border: 1px solid #d2d6de;
    border-radius: 3px;
    box-shadow: none;
    font-size: 12px;
}
.report-filter-section .select2-container--default .select2-selection--multiple .select2-selection__rendered {
    padding-left: 8px;
    padding-right: 24px;
    line-height: 28px;
    color: #555;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.report-filter-section .select2-container--default .select2-selection--multiple .select2-selection__choice {
    float: left;
    margin: 3px 6px 3px 0;
    padding: 0 6px 0 4px;
    font-size: 11px;
    line-height: 20px;
    background-color: #3c8dbc;
    border-color: #367fa9;
    color: #fff;
    border-radius: 3px;
}
.report-filter-section .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    color: #fff;
    margin-left: 4px;
    margin-right: 0;
    font-weight: bold;
}
.report-filter-section .select2-container--default .select2-selection--multiple .select2-search--inline {
    float: left;
}
.report-filter-section .select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field {
    height: 22px;
    line-height: 22px;
    margin-top: 4px;
    margin-right: 3px;
    padding-left: 2px;
    font-size: 12px;
}
.report-filter-section .select2-container--default.select2-container--focus .select2-selection--multiple,
.report-filter-section .select2-container--default.select2-container--open .select2-selection--multiple {
    border-color: #3c8dbc;
}
</style>
@endpush

@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css" />
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script src="{{ asset('js/driver-report-tour.js') }}"></script>
<script>initReportTour('purchase-order', 'purchase_order_report_tour_seen');</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(document).ready(function() {

    $('#filter-company').select2({
        placeholder: 'Ketik untuk mencari...',
        allowClear: true,
        minimumInputLength: 0
    });

    $('#filter-customer').select2({
        placeholder: 'Semua Customer',
        allowClear: true,
        closeOnSelect: false,
        minimumInputLength: 0,
        ajax: {
            url: '{{ route("report.purchase-order.search-customers") }}',
            delay: 250,
            dataType: 'json',
            cache: true,
            data: function(params) {
                return { q: params.term };
            },
            processResults: function(data) {
                return { results: data.results || [] };
            }
        }
    });

    $('#filter-category').select2({
        placeholder: 'Ketik untuk mencari...',
        allowClear: true,
        minimumInputLength: 0
    });

    function initFilterSelect(selector, type, allText, isMultiple) {
        $(selector).select2({
            placeholder: allText,
            allowClear: true,
            closeOnSelect: !isMultiple,
            minimumInputLength: 0,
            ajax: {
                url: '{{ route("report.purchase-order.search-filter-options") }}',
                delay: 250,
                dataType: 'json',
                cache: true,
                data: function(params) {
                    return { type: type, q: params.term, page: params.page || 1 };
                },
                processResults: function(data, params) {
                    var results = [];
                    if (!isMultiple && (!params.page || params.page === 1)) {
                        results.push({ id: 'all', text: allText });
                    }
                    if (data.results) {
                        results = results.concat(data.results);
                    }
                    return {
                        results: results,
                        pagination: { more: !!(data.pagination && data.pagination.more) }
                    };
                }
            }
        });
    }

    initFilterSelect('#filter-brand', 'brand', 'Semua Brand', true);
    initFilterSelect('#filter-sales-pic', 'sales_pic', 'Semua Sales PIC');
    initFilterSelect('#filter-creator', 'creator', 'Semua Pembuat');

    $('#filter-status').select2({
        width: '100%',
        minimumResultsForSearch: Infinity
    });

    const year = new Date().getFullYear();
    $('#filter-start').val(year + '-01-01');
    $('#filter-end').val(year + '-06-30');

    function daysBetween(a, b) {
        const d1 = new Date(a), d2 = new Date(b);
        return Math.floor((d2 - d1) / (1000 * 60 * 60 * 24));
    }

    const defaultCompanyId = '{{ $activeCompanyId }}';

    // ── DataTable ────────────────────────────────────────────────────────────
    const table = $('#report-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('report.purchase-order.index') }}",
            data: d => {
                d.company_id   = $('#filter-company').val();
                d.customer_id  = ($('#filter-customer').val() || []).join(',');
                d.status       = $('#filter-status').val();
                d.date_from    = $('#filter-start').val();
                d.date_to      = $('#filter-end').val();
                d.category_id  = $('#filter-category').val() || 'all';
                d.po_number    = $('#filter-po-number').val();
                d.brand_id     = ($('#filter-brand').val() || []).join(',');
                d.sales_pic_id = $('#filter-sales-pic').val();
                d.creator_id   = $('#filter-creator').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex',            name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'po_number_link',         name: 'po_number', orderable: true },
            { data: 'po_date_display',        name: 'po_date', orderable: true },
            { data: 'customer_name',          name: 'customer_name', orderable: false, searchable: false },
            { data: 'brand_name',             name: 'brand_name', orderable: false, searchable: false },
            { data: 'category_name',          name: 'category_name', orderable: false, searchable: false },
            { data: 'status_badge',           name: 'status_badge', orderable: false, searchable: false },
            { data: 'grand_total_display',    name: 'grand_total', orderable: false, searchable: false },
        ],
        order: [[2, 'desc']],
        pageLength: 25,
        searching: false,
        language: { processing: "Memuat...", zeroRecords: "Tidak ada data", emptyTable: "Tidak ada data" }
    });

    $.fn.dataTable.ext.errMode = 'none';
    table.on('error.dt', function(e, settings, techNote, message) {
        try {
            const err = JSON.parse(message);
            if (err.error) alert(err.error);
        } catch(_) {}
    });

    // ── Chart instances ──────────────────────────────────────────────────────
    let barChart  = null;
    let doughnutChart = null;
    let totalValueChart = null;
    let topChart = null;

    const monthLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

    function formatDateId(dateStr) {
        if (!dateStr) return '';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        const d = parseInt(parts[2], 10);
        const m = parseInt(parts[1], 10) - 1;
        return d + ' ' + monthLabels[m] + ' ' + parts[0];
    }

    const statusConfig = {
        draft:     { label: 'Draft',     color: '#95a5a6' },
        pending:   { label: 'Pending',   color: '#f39c12' },
        confirmed: { label: 'Confirmed', color: '#3498db' },
        process:   { label: 'Process',   color: '#2ecc71' },
        cancel:    { label: 'Cancel',    color: '#e74c3c' },
    };

    function formatCurrency(val) {
        return 'Rp ' + val.toLocaleString('id-ID');
    }

    const FONT = '600 11px "Helvetica Neue", Arial, sans-serif';

    // Rupiah ringkas untuk label: 1.250.000 -> "1,3jt", 850.000 -> "850rb"
    function compactRp(val) {
        const a = Math.abs(val);
        if (a >= 1e9) return (val / 1e9).toFixed(1).replace('.', ',') + 'M';
        if (a >= 1e6) return Math.round(val / 1e6) + 'jt';
        if (a >= 1e3) return Math.round(val / 1e3) + 'rb';
        return String(Math.round(val));
    }

    // ── Label nilai untuk bar chart (satu dataset) ─────────────────────────
    // Menghormati indexAxis: 'x' (vertikal, label di atas batang)
    //                            'y' (horizontal, label di kanan batang)
    const barValueLabels = {
        id: 'barValueLabels',
        afterDatasetsDraw(chart, args, opts) {
            const meta = chart.getDatasetMeta(0);
            if (!meta || meta.hidden) return;
            const values = chart.data.datasets[0].data;
            const horizontal = chart.options.indexAxis === 'y';
            const fmt = opts.formatter || (v => v);
            const minGap = opts.minGap || 0;

            const ctx = chart.ctx;
            ctx.save();
            ctx.font = FONT;
            ctx.fillStyle = opts.color || '#2c3e50';
            ctx.textAlign = horizontal ? 'left' : 'center';
            ctx.textBaseline = horizontal ? 'middle' : 'bottom';

            let last = null;
            meta.data.forEach((bar, i) => {
                const v = values[i];
                if (!v) return;
                const pos = horizontal ? { x: bar.x + 5, y: bar.y } : { x: bar.x, y: bar.y - 4 };
                if (minGap && last !== null && Math.abs(pos.y - last) < minGap) return;
                ctx.fillText(fmt(v), pos.x, pos.y);
                last = pos.y;
            });

            ctx.restore();
        }
    };

    // ── Label nilai untuk stacked bar chart (multi dataset) ─────────────────
    // Menggambar nilai tiap segmen di dalam batang, skip segmen terlalu tipis.
    const stackedBarValueLabels = {
        id: 'stackedBarValueLabels',
        afterDatasetsDraw(chart, args, opts) {
            const ctx = chart.ctx;
            const minHeight = opts.minHeight || 12;
            const horizontal = chart.options.indexAxis === 'y';

            chart.data.datasets.forEach((ds, d) => {
                const meta = chart.getDatasetMeta(d);
                if (!meta || meta.hidden) return;
                const values = ds.data;

                ctx.save();
                ctx.font = FONT;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = opts.segmentColor || '#ffffff';
                ctx.shadowColor = 'rgba(0,0,0,0.4)';
                ctx.shadowBlur = 2;

                meta.data.forEach((bar, i) => {
                    const v = values[i];
                    if (!v) return;

                    const size = horizontal ? (bar.x - bar.base) : (bar.base - bar.y);
                    if (size < minHeight) return;
                    const pos = bar.getCenterPoint();
                    ctx.fillText(v, pos.x, pos.y);
                });

                ctx.restore();
            });
        }
    };

    // ── Label nilai di atas titik line chart ────────────────────────────────
    const lineValueLabels = {
        id: 'lineValueLabels',
        afterDatasetsDraw(chart, args, opts) {
            const meta = chart.getDatasetMeta(0);
            if (!meta || meta.hidden) return;
            const values = chart.data.datasets[0].data;
            const fmt = opts.formatter || (v => v);
            const minGap = opts.minGap || 0;

            const ctx = chart.ctx;
            ctx.save();
            ctx.font = FONT;
            ctx.fillStyle = opts.color || '#2c3e50';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';

            let last = null;
            meta.data.forEach((point, i) => {
                const v = values[i];
                if (v === null || v === undefined || !v) return;
                if (minGap && last !== null && Math.abs(point.x - last) < minGap) return;
                ctx.fillText(fmt(v), point.x, point.y - 7);
                last = point.x;
            });

            ctx.restore();
        }
    };

    // ── Label jumlah di dalam slice doughnut (hanya slice >= minPercent) ────
    const doughnutValueLabels = {
        id: 'doughnutValueLabels',
        afterDatasetsDraw(chart, args, opts) {
            const meta = chart.getDatasetMeta(0);
            if (!meta || meta.hidden) return;

            const values = chart.data.datasets[0].data;
            const total  = values.reduce((a, b) => a + b, 0);
            if (!total) return;

            const minPercent = opts.minPercent || 5;
            const ctx = chart.ctx;
            ctx.save();
            ctx.font = '700 12px "Helvetica Neue", Arial, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = opts.color || '#ffffff';
            ctx.shadowColor = 'rgba(0,0,0,0.35)';
            ctx.shadowBlur = 3;

            meta.data.forEach((arc, i) => {
                const v = values[i];
                if (!v) return;
                if ((v / total) * 100 < minPercent) return;
                const pos = arc.getCenterPoint();
                ctx.fillText(v, pos.x, pos.y);
            });

            ctx.restore();
        }
    };

    function loadCharts() {
        const baseParams = {
            company_id:   $('#filter-company').val(),
            customer_id:  ($('#filter-customer').val() || []).join(','),
            status:       $('#filter-status').val(),
            date_from:    $('#filter-start').val(),
            date_to:      $('#filter-end').val(),
            category_id:  $('#filter-category').val() || 'all',
            po_number:    $('#filter-po-number').val(),
            brand_id:     ($('#filter-brand').val() || []).join(','),
            sales_pic_id: $('#filter-sales-pic').val(),
            creator_id:   $('#filter-creator').val(),
        };

        const params = { ...baseParams, monthly: 1 };

        $.get("{{ route('report.purchase-order.index') }}", params)
            .done(function(res) {
            const totals   = res.data.map(r => r.total);
            const grandTotal = totals.reduce((a,b) => a+b, 0);

            const s = $('#filter-start').val(), e = $('#filter-end').val();
            const periodText = s && e ? ' — ' + formatDateId(s) + ' s/d ' + formatDateId(e) : '';
            $('#chart-period-label').text(periodText);
            $('#chart-value-period-label').text(periodText);
            $('#chart-doughnut-period-label').text(periodText);
            $('#chart-top-period-label').text(periodText);

            const companyText = (function() {
                const sel = $('#filter-company').select2('data');
                if (sel.length && sel[0].id !== 'all') return sel[0].text;
                return '';
            })();
            const companyInfo = companyText ? ' — From: ' + companyText : '';

            // ── Summary Cards ────────────────────────────────────────────────
            const statusTotals = res.status_totals || {};
            const overallTotal = res.overall_total || 0;
            const cardDefs = [
                { key: 'total',     label: 'Total PO',       color: '#2c3e50', icon: 'fa-inbox',
                  val: grandTotal },
                { key: 'draft',     label: 'Draft',          color: '#95a5a6', icon: 'fa-file-o',
                  val: statusTotals.draft || 0 },
                { key: 'pending',   label: 'Pending',        color: '#f39c12', icon: 'fa-clock-o',
                  val: statusTotals.pending || 0 },
                { key: 'confirmed', label: 'Confirmed',      color: '#3498db', icon: 'fa-check',
                  val: statusTotals.confirmed || 0 },
                { key: 'process',   label: 'Process',        color: '#2ecc71', icon: 'fa-gears',
                  val: statusTotals.process || 0 },
                { key: 'cancel',    label: 'Cancel',         color: '#e74c3c', icon: 'fa-times-circle',
                  val: statusTotals.cancel || 0 },
            ];
            let cardHtml = '';
            cardDefs.forEach(c => {
                cardHtml += `
                    <div class="col-md-2 col-sm-4">
                        <div class="summary-card" style="background:${c.color};">
                            <i class="fa ${c.icon} card-icon"></i>
                            <div class="card-value">${c.val}</div>
                            <div class="card-label">${c.label}</div>
                        </div>
                    </div>`;
            });
            // Nilai total row
            cardHtml += `
                <div class="col-md-2 col-sm-4">
                    <div class="summary-card" style="background:#8e44ad;">
                        <i class="fa fa-money card-icon"></i>
                        <div class="card-value" style="font-size:20px;">${formatCurrency(overallTotal)}</div>
                        <div class="card-label">Total Nilai</div>
                    </div>
                </div>`;
            $('#summary-cards').html(cardHtml);

            // ── Stacked Bar Chart ────────────────────────────────────────────
            const statusKeys   = Object.keys(statusConfig);
            const statusColors = statusKeys.map(s => statusConfig[s].color);
            const statusLabels = statusKeys.map(s => statusConfig[s].label);

            if (barChart) barChart.destroy();
            barChart = new Chart(document.getElementById('chart-bar'), {
                type: 'bar',
                data: {
                    labels: monthLabels,
                    datasets: statusKeys.map((s, i) => ({
                        label: statusLabels[i],
                        data: res.data.map(r => r[s] || 0),
                        backgroundColor: statusColors[i],
                        borderWidth: 1,
                    }))
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 12, padding: 12, font: { size: 10 } }
                        },
                        tooltip: {
                            callbacks: {
                                label: ctx => ' ' + ctx.dataset.label + ': ' + ctx.parsed.y
                            }
                        },
                        stackedBarValueLabels: { segmentColor: '#ffffff', minHeight: 12 }
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.05)' } }
                    }
                },
                plugins: [stackedBarValueLabels]
            });

            // ── Total Value Line Chart ───────────────────────────────────────
            if (totalValueChart) totalValueChart.destroy();
            const monthlyTotals = res.monthly_totals || [];
            const hasValue = monthlyTotals.some(v => v > 0);
            if (hasValue) {
                totalValueChart = new Chart(document.getElementById('chart-total-value'), {
                    type: 'line',
                    data: {
                        labels: monthLabels,
                        datasets: [{
                            label: 'Total (Rp)',
                            data: monthlyTotals,
                            borderColor: '#8e44ad',
                            backgroundColor: 'rgba(142,68,173,0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3,
                            pointBackgroundColor: '#8e44ad',
                            pointRadius: 4,
                        }]
                    },
                    options: {
                        responsive: true,
                        layout: { padding: { top: 14 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: ctx => ' ' + formatCurrency(ctx.parsed.y)
                                }
                            },
                            lineValueLabels: { color: '#8e44ad', formatter: compactRp, minGap: 26 }
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { font: { size: 10 }, callback: function(v) { return formatCurrency(v); } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                        }
                    },
                    plugins: [lineValueLabels]
                });
            } else {
                const ctx = document.getElementById('chart-total-value').getContext('2d');
                ctx.clearRect(0, 0, ctx.canvas.width, ctx.canvas.height);
                ctx.font = '12px sans-serif';
                ctx.fillStyle = '#999';
                ctx.textAlign = 'center';
                ctx.fillText('Belum ada data nilai PO', ctx.canvas.width / 2, ctx.canvas.height / 2);
            }

            // ── Top 10 Customers ─────────────────────────────────────────────
            if (topChart) topChart.destroy();
            if (res.top_customers && res.top_customers.length > 0) {
                const labels = res.top_customers.map(c => c.customer).reverse();
                const values = res.top_customers.map(c => c.total_value).reverse();
                const colors = values.map((v, i) => {
                    const hue = 280 - i * 20;
                    return 'hsla(' + hue + ', 60%, 55%, 0.8)';
                }).reverse();

                topChart = new Chart(document.getElementById('chart-top-customers'), {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: values,
                            backgroundColor: colors,
                            borderWidth: 1,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        layout: { padding: { right: 34 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: ctx => ' ' + formatCurrency(ctx.parsed.x)
                                }
                            },
                            barValueLabels: { color: '#2c3e50', formatter: compactRp }
                        },
                        scales: {
                            x: { beginAtZero: true, ticks: { font: { size: 10 }, callback: function(v) { return formatCurrency(v); } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            y: { grid: { display: false }, ticks: { font: { size: 10 } } }
                        }
                    },
                    plugins: [barValueLabels]
                });
            } else {
                const ctx = document.getElementById('chart-top-customers').getContext('2d');
                ctx.clearRect(0, 0, ctx.canvas.width, ctx.canvas.height);
                ctx.font = '12px sans-serif';
                ctx.fillStyle = '#999';
                ctx.textAlign = 'center';
                ctx.fillText('Belum ada data', ctx.canvas.width / 2, ctx.canvas.height / 2);
            }

            // ── Doughnut Chart ───────────────────────────────────────────────
            const statTotals = statusKeys.map(s => statusTotals[s] || 0);

            if (doughnutChart) doughnutChart.destroy();
            doughnutChart = new Chart(document.getElementById('chart-doughnut'), {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{ data: statTotals, backgroundColor: statusColors, borderWidth: 2 }]
                },
                options: {
                    responsive: true,
                    cutout: '60%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: ctx => ' ' + ctx.label + ': ' + ctx.parsed + ' (' +
                                    (grandTotal > 0 ? Math.round(ctx.parsed/grandTotal*100) : 0) + '%)'
                            }
                        },
                        doughnutValueLabels: { color: '#ffffff', minPercent: 5 }
                    }
                },
                plugins: [doughnutValueLabels]
            });

            // Custom legend
            let legendHtml = '<div style="display:flex;flex-wrap:wrap;gap:6px;">';
            statusKeys.forEach((s,i) => {
                const val = statTotals[i];
                const pct = grandTotal > 0 ? Math.round(val/grandTotal*100) : 0;
                legendHtml += `<span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;background:#f5f5f5;padding:3px 8px;border-radius:12px;">
                    <span style="width:10px;height:10px;border-radius:50%;background:${statusColors[i]};display:inline-block;"></span>
                    ${statusLabels[i]}: <strong>${val}</strong> <span class="text-muted">(${pct}%)</span>
                </span>`;
            });
            legendHtml += '</div>';
            $('#status-legend').html(legendHtml);
        })
        .fail(function(xhr) {
            if (xhr.status === 422 && xhr.responseJSON?.error) {
                alert(xhr.responseJSON.error);
            }
        });
    }

    // ── Download card as PNG ─────────────────────────────────────────────────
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

    $('#btn-download-bar').on('click', function() {
        if (!barChart) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'tren-po-per-bulan.png');
    });

    $('#btn-download-value').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'total-nilai-po-per-bulan.png');
    });

    $('#btn-download-doughnut').on('click', function() {
        if (!doughnutChart) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'distribusi-status-po.png');
    });

    $('#btn-download-top').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'top-10-customer-po.png');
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
        if (s && e && daysBetween(s, e) > 365) {
            alert('Rentang tanggal maksimal 1 tahun (365 hari).');
            return;
        }
        if ($('#view-chart').is(':visible')) loadCharts();
        else table.ajax.reload();
    });

    $('#btn-reset').on('click', function() {
        const y = new Date().getFullYear();
        $('#filter-company').val(defaultCompanyId).trigger('change');
        $('#filter-customer').val(null).trigger('change');
        $('#filter-status').val('all').trigger('change');
        $('#filter-category').val('all').trigger('change');
        $('#filter-brand').val(null).trigger('change');
        $('#filter-sales-pic').val('all').trigger('change');
        $('#filter-creator').val('all').trigger('change');
        $('#filter-start').val(y + '-01-01');
        $('#filter-end').val(y + '-06-30');
        $('#filter-po-number').val('');
        if ($('#view-chart').is(':visible')) loadCharts();
        else table.ajax.reload();
    });

    $('#btn-export-excel').on('click', function() {
        const s = $('#filter-start').val(), e = $('#filter-end').val();
        if (s && e && daysBetween(s, e) > 365) {
            alert('Rentang tanggal maksimal 1 tahun (365 hari).');
            return;
        }
        const params = new URLSearchParams();
        params.set('company_id',   $('#filter-company').val());
        params.set('customer_id',  ($('#filter-customer').val() || []).join(','));
        params.set('status',       $('#filter-status').val());
        params.set('category_id',  $('#filter-category').val() || 'all');
        params.set('po_number',    $('#filter-po-number').val());
        params.set('brand_id',     ($('#filter-brand').val() || []).join(','));
        params.set('sales_pic_id', $('#filter-sales-pic').val());
        params.set('creator_id',   $('#filter-creator').val());
        if (s) params.set('date_from', s);
        if (e) params.set('date_to', e);
        window.location.href = "{{ route('report.purchase-order.export-excel') }}?" + params.toString();
    });

});
</script>
@endpush
