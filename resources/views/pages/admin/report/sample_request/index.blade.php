@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-bar-chart"></i> {{ $page }}</h3>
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
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Company</label>
                                <select id="filter-company" class="form-control input-sm">
                                    @if($hasMultipleCompanies)
                                        <option value="all" {{ $activeCompanyId === 'all' ? 'selected' : '' }}>All Company</option>
                                    @endif
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}" {{ $activeCompanyId == $company->id ? 'selected' : '' }}>
                                            {{ $company->nama }}@if(!$isExcludedRole && isset($company->pivot) && $company->pivot->is_primary) (Primary)@endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Sumber</label>
                                <select id="filter-type" class="form-control input-sm">
                                    <option value="all">Semua</option>
                                    <option value="sumber">Marketing</option>
                                    <option value="rnd">RND (Request Marketing)</option>
                                    <option value="inovasi">RND (Produk Inovasi)</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Status</label>
                                <select id="filter-status" class="form-control input-sm">
                                    <option value="all">Semua Status</option>
                                    <option value="new">Baru</option>
                                    <option value="pending">Menunggu Review</option>
                                    <option value="release">Disetujui</option>
                                    <option value="reject">Ditolak</option>
                                    <option value="cancel">Dibatalkan</option>
                                    <option value="hold">Hold</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Pembuat Sample</label>
                                <select id="filter-creator" class="form-control input-sm select2-filter" style="width:100%">
                                    <option value="all" selected>Semua Pembuat</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Dari Tanggal</label>
                                <input type="date" id="filter-start" class="form-control input-sm">
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Sampai Tanggal</label>
                                <input type="date" id="filter-end" class="form-control input-sm">
                            </div>
                        </div>
                        <div class="row" style="margin-top:8px;">
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Customer</label>
                                <select id="filter-customer" class="form-control input-sm filter-select2" style="width:100%;">
                                    <option value="all" selected>Semua Customer</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Brand</label>
                                <select id="filter-brand" class="form-control input-sm filter-select2" style="width:100%;">
                                    <option value="all" selected>Semua Brand</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Kategori</label>
                                <select id="filter-category" class="form-control input-sm filter-select2" style="width:100%;">
                                    <option value="all" selected>Semua Kategori</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Sales PIC</label>
                                <select id="filter-sales-pic" class="form-control input-sm filter-select2" style="width:100%;">
                                    <option value="all" selected>Semua Sales PIC</option>
                                </select>
                            </div>
                        </div>
                        <div class="row" style="margin-top:8px;">
                            <div class="col-md-12">
                                <button id="btn-filter" class="btn btn-primary btn-sm">
                                    <i class="fa fa-search"></i> Filter
                                </button>
                                <button id="btn-reset" class="btn btn-default btn-sm">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                                @can('export report sample request')
                                    <button id="btn-export-excel" class="btn btn-success btn-sm">
                                        <i class="fa fa-file-excel-o"></i> Export
                                    </button>
                                @endcan
                            </div>
                        </div>
                        <div class="row" style="margin-top:10px; border-top:1px solid #eee; padding-top:10px;">
                            <div class="col-md-12 text-right">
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
                    <table id="report-sr-table" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th width="4%">No</th>
                                <th>No. Request</th>
                                <th>Nama Produk</th>
                                <th>Customer</th>
                                <th>Sales PIC</th>
                                <th>Brand</th>
                                <th>Kategori</th>
                                <th>Dibuat Oleh</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                    </table>
                </div>

                {{-- VIEW: GRAFIK --}}
                <div id="view-chart" style="display:none;">

                    {{-- Summary Cards --}}
                    <div class="row" id="summary-cards" style="margin-bottom:20px;"></div>

                    {{-- 2 Grafik --}}
                    <div class="row">
                        {{-- Grafik 1: Tren per Bulan --}}
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-line-chart text-primary"></i>
                                            Tren Request per Bulan
                                        </h4>
                                        <button id="btn-download-bar" class="btn btn-primary btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-bar" height="120"></canvas>
                                    <p class="text-muted text-center" style="font-size:11px; margin-top:8px;">
                                        <i class="fa fa-info-circle"></i> Menampilkan total permintaan sampel per bulan dalam periode yang dipilih
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Grafik 2: Distribusi Status --}}
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-pie-chart text-success"></i>
                                            Distribusi Berdasarkan Status
                                        </h4>
                                        <button id="btn-download-doughnut" class="btn btn-success btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-doughnut-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <div style="max-width:220px; margin:0 auto;">
                                        <div style="max-width: 500px; margin: 0 auto;"><canvas id="chart-doughnut"></canvas></div>
                                    </div>
                                    <div id="status-legend" style="margin-top:12px;"></div>
                                    <p class="text-muted text-center" style="font-size:11px; margin-top:8px;">
                                        <i class="fa fa-info-circle"></i> Proporsi status dari total permintaan sampel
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
<style>
.summary-card {
    border-radius: 8px;
    padding: 14px 16px;
    color: #fff;
    margin-bottom: 10px;
}
.summary-card .card-value { font-size: 28px; font-weight: 700; line-height: 1; }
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
</style>
@endpush

@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css" />
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script src="{{ asset('js/driver-sample-request-report.js') }}"></script>
<button id="btn-tour-filter" class="btn btn-info" style="position: fixed; bottom: 24px; right: 24px; z-index: 999; border-radius: 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.3);">
    <i class="fa fa-question-circle"></i> Panduan Report
</button>
<style>
@keyframes tourBounce {
    0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
    40% { transform: translateY(-14px); }
    60% { transform: translateY(-7px); }
}
.tour-bounce { animation: tourBounce 1.2s ease-in-out 3; }
</style>
<script>
    document.getElementById('btn-tour-filter').addEventListener('click', function () {
        startSampleRequestTour();
    });

    (function () {
        var KEY = 'sr_report_tour_seen';
        var btn = document.getElementById('btn-tour-filter');
        try {
            if (!localStorage.getItem(KEY)) {
                btn.classList.add('tour-bounce');
                setTimeout(function () { btn.classList.remove('tour-bounce'); }, 4000);
                setTimeout(function () { startSampleRequestTour(); }, 800);
                localStorage.setItem(KEY, '1');
            }
        } catch (e) {}
    })();
</script>
<script>
$(document).ready(function() {

    function initFilterSelect(selector, type, allText) {
        $(selector).select2({
            placeholder: 'Ketik untuk mencari...',
            allowClear: true,
            minimumInputLength: 0,
            ajax: {
                url: '{{ route("report.sample-request.search-filter-options") }}',
                delay: 250,
                dataType: 'json',
                cache: true,
                data: function(params) {
                    return { type: type, q: params.term, page: params.page || 1 };
                },
                processResults: function(data, params) {
                    var results = [];
                    if (!params.page || params.page === 1) {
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

    initFilterSelect('#filter-customer', 'customer', 'Semua Customer');
    initFilterSelect('#filter-brand', 'brand', 'Semua Brand');
    initFilterSelect('#filter-category', 'category', 'Semua Kategori');
    initFilterSelect('#filter-sales-pic', 'sales_pic', 'Semua Sales PIC');
    initFilterSelect('#filter-creator', 'creator', 'Semua Pembuat');

    $('#filter-company, #filter-type, #filter-status').select2({
        width: '100%',
        minimumResultsForSearch: Infinity
    });

    const year = new Date().getFullYear();
    $('#filter-start').val(year + '-01-01');
    $('#filter-end').val(year + '-06-30');

    // ── DataTable ────────────────────────────────────────────────────────────
    const table = $('#report-sr-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('report.sample-request.index') }}",
            data: d => {
                d.company_id  = $('#filter-company').val();
                d.request_type = $('#filter-type').val();
                d.status      = $('#filter-status').val();
                d.creator_id  = $('#filter-creator').val();
                d.customer_id = $('#filter-customer').val();
                d.brand_id    = $('#filter-brand').val();
                d.category_id = $('#filter-category').val();
                d.sales_pic_id = $('#filter-sales-pic').val();
                d.start_date  = $('#filter-start').val();
                d.end_date    = $('#filter-end').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex',   name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'no_request',    name: 'no_request' },
            { data: 'product_name',  name: 'product_name' },
            { data: 'customer_name', name: 'customer_name', orderable: false, searchable: false },
            { data: 'sales_pic',     name: 'sales_pic', orderable: false, searchable: false },
            { data: 'brand_name',    name: 'brand_name', orderable: false, searchable: false },
            { data: 'category_name', name: 'category_name', orderable: false, searchable: false },
            { data: 'creator_name',  name: 'creator_name', orderable: false },
            { data: 'status_badge',  name: 'status', orderable: false },
            { data: 'created_date',  name: 'created_at' },
        ],
        order: [[9, 'desc']],
        pageLength: 25,
        searching: false,
        language: { processing: "Memuat...", zeroRecords: "Tidak ada data", emptyTable: "Tidak ada data" }
    });

    // ── Error handler ───────────────────────────────────────────────────────
    $.fn.dataTable.ext.errMode = 'none';
    table.on('error.dt', function(e, settings, techNote, message) {
        try {
            const err = JSON.parse(message);
            if (err.error) alert(err.error);
        } catch(_) { /* ignore */ }
    });

    // ── Chart instances ──────────────────────────────────────────────────────
    let barChart      = null;
    let doughnutChart = null;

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
        new:     { label: 'Baru',         color: '#3498db' },
        pending: { label: 'Menunggu',     color: '#f39c12' },
        release: { label: 'Disetujui',    color: '#27ae60' },
        reject:  { label: 'Ditolak',      color: '#e74c3c' },
        cancel:  { label: 'Dibatalkan',   color: '#95a5a6' },
        hold:    { label: 'Hold',         color: '#9b59b6' },
    };

    // Label angka di atas batang (Chart.js inline plugin, tanpa CDN tambahan)
    const barValueLabels = {
        id: 'barValueLabels',
        afterDatasetsDraw(chart, args, opts) {
            const ctx = chart.ctx;
            const meta = chart.getDatasetMeta(0);
            if (!meta || meta.hidden) return;
            const values = chart.data.datasets[0].data;

            ctx.save();
            ctx.font = '600 11px "Helvetica Neue", Arial, sans-serif';
            ctx.fillStyle = opts.color || '#2c3e50';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';

            meta.data.forEach((bar, i) => {
                const v = values[i];
                if (!v) return;
                ctx.fillText(v, bar.x, bar.y - 4);
            });

            ctx.restore();
        }
    };

    // Label angka di atas titik (Chart.js inline plugin, tanpa CDN tambahan)
    const lineValueLabels = {
        id: 'lineValueLabels',
        afterDatasetsDraw(chart, args, opts) {
            const ctx = chart.ctx;
            ctx.save();
            ctx.font = '600 11px "Helvetica Neue", Arial, sans-serif';
            ctx.fillStyle = opts.color || '#2c3e50';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';

            chart.data.datasets.forEach((dataset, di) => {
                const meta = chart.getDatasetMeta(di);
                if (!meta || meta.hidden) return;
                meta.data.forEach((point, i) => {
                    const v = dataset.data[i];
                    if (!v) return;
                    ctx.fillText(v, point.x, point.y - 6);
                });
            });

            ctx.restore();
        }
    };

    // Label jumlah di dalam slice doughnut (hanya slice >= minPercent)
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
        const params = {
            monthly:      1,
            company_id:    $('#filter-company').val(),
            request_type:  $('#filter-type').val(),
            status:        $('#filter-status').val(),
            creator_id:    $('#filter-creator').val(),
            customer_id:   $('#filter-customer').val(),
            brand_id:      $('#filter-brand').val(),
            category_id:   $('#filter-category').val(),
            sales_pic_id:  $('#filter-sales-pic').val(),
            start_date:    $('#filter-start').val(),
            end_date:      $('#filter-end').val(),
        };

        $.get("{{ route('report.sample-request.index') }}", params)
            .done(function(res) {
            const totals   = res.data.map(r => r.total);
            const grandTotal = totals.reduce((a,b) => a+b, 0);

            // Period label
            const s = $('#filter-start').val(), e = $('#filter-end').val();
            const periodText = s && e ? ' — ' + formatDateId(s) + ' s/d ' + formatDateId(e) : '';
            $('#chart-period-label').text(periodText);
            $('#chart-doughnut-period-label').text(periodText);

            // ── Summary Cards ────────────────────────────────────────────────
            const cardDefs = [
                { key: 'total',   label: 'Total Request',  color: '#2c3e50', icon: 'fa-inbox' },
                { key: 'release', label: 'Disetujui',      color: '#27ae60', icon: 'fa-check-circle' },
                { key: 'pending', label: 'Menunggu Review',color: '#f39c12', icon: 'fa-clock-o' },
                { key: 'reject',  label: 'Ditolak',        color: '#e74c3c', icon: 'fa-times-circle' },
            ];
            let cardHtml = '';
            cardDefs.forEach(c => {
                const val = c.key === 'total'
                    ? grandTotal
                    : res.data.reduce((a,r) => a + (r[c.key]||0), 0);
                cardHtml += `
                    <div class="col-md-3 col-sm-6">
                        <div class="summary-card" style="background:${c.color};">
                            <i class="fa ${c.icon} card-icon"></i>
                            <div class="card-value">${val}</div>
                            <div class="card-label">${c.label}</div>
                        </div>
                    </div>`;
            });
            $('#summary-cards').html(cardHtml);

            // ── Bar Chart: per bulan berdasarkan sumber ──────────────────────
            const bySource = res.by_source || [];
            const marketingData = bySource.map(r => r.marketing);
            const rndData       = bySource.map(r => r.rnd);
            const inovasiData   = bySource.map(r => r.inovasi);

            if (barChart) barChart.destroy();
            barChart = new Chart(document.getElementById('chart-bar'), {
                type: 'line',
                data: {
                    labels: monthLabels,
                    datasets: [
                        { label: 'Marketing', data: marketingData, borderColor: '#3498db', backgroundColor: 'rgba(52,152,219,0.15)', fill: true, tension: 0.3, pointRadius: 4, clip: false },
                        { label: 'RND (Request Marketing)', data: rndData, borderColor: '#f39c12', backgroundColor: 'rgba(243,156,18,0.15)', fill: true, tension: 0.3, pointRadius: 4, clip: false },
                        { label: 'RND (Produk Inovasi)', data: inovasiData, borderColor: '#27ae60', backgroundColor: 'rgba(39,174,96,0.15)', fill: true, tension: 0.3, pointRadius: 4, clip: false },
                    ]
                },
                options: {
                    responsive: true,
                    layout: { padding: { top: 40 } },
                    plugins: {
                        legend: { display: true, position: 'top' },
                        tooltip: { mode: 'index', intersect: false },
                        lineValueLabels: { color: '#2c3e50' }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.05)' } }
                    }
                },
                plugins: [lineValueLabels]
            });

            // ── Doughnut Chart: by status ────────────────────────────────────
            const statusKeys   = Object.keys(statusConfig);
            const statusTotals = statusKeys.map(s => res.data.reduce((a,r) => a+(r[s]||0), 0));
            const statusColors = statusKeys.map(s => statusConfig[s].color);
            const statusLabels = statusKeys.map(s => statusConfig[s].label);

            if (doughnutChart) doughnutChart.destroy();
            doughnutChart = new Chart(document.getElementById('chart-doughnut'), {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{ data: statusTotals, backgroundColor: statusColors, borderWidth: 2 }]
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
                const pct = grandTotal > 0 ? Math.round(statusTotals[i]/grandTotal*100) : 0;
                legendHtml += `<span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;background:#f5f5f5;padding:3px 8px;border-radius:12px;">
                    <span style="width:10px;height:10px;border-radius:50%;background:${statusColors[i]};display:inline-block;"></span>
                    ${statusLabels[i]}: <strong>${statusTotals[i]}</strong> <span class="text-muted">(${pct}%)</span>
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
        downloadPanel(this, 'tren-request-per-bulan.png');
    });

    $('#btn-download-doughnut').on('click', function() {
        if (!doughnutChart) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'distribusi-status.png');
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
    function daysBetween(a, b) {
        const d1 = new Date(a), d2 = new Date(b);
        return Math.abs((d2 - d1) / (1000*60*60*24));
    }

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
        $('#filter-status').val('all').trigger('change');
        $('#filter-creator').val('all').trigger('change');
        $('#filter-customer').val('all').trigger('change');
        $('#filter-brand').val('all').trigger('change');
        $('#filter-category').val('all').trigger('change');
        $('#filter-sales-pic').val('all').trigger('change');
        $('#filter-start').val(y + '-01-01');
        $('#filter-end').val(y + '-06-30');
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
        params.set('company_id', $('#filter-company').val());
        params.set('request_type', $('#filter-type').val());
        params.set('status',      $('#filter-status').val());
        params.set('creator_id',  $('#filter-creator').val());
        params.set('customer_id', $('#filter-customer').val());
        params.set('brand_id',    $('#filter-brand').val());
        params.set('category_id', $('#filter-category').val());
        params.set('sales_pic_id', $('#filter-sales-pic').val());
        if (s) params.set('start_date', s);
        if (e) params.set('end_date', e);
        window.location.href = "{{ route('report.sample-request.export-excel') }}?" + params.toString();
    });

});
</script>
@endpush
