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
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Company</label>
                                <select id="filter-company" class="form-control input-sm select2-remote" style="width:100%;">
                                    @if ($hasMultipleCompanies)
                                        <option value="all" {{ $activeCompanyId === 'all' ? 'selected' : '' }}>All Company</option>
                                    @endif
                                    @foreach ($userCompanies as $c)
                                        <option value="{{ $c->id }}" {{ $activeCompanyId == $c->id ? 'selected' : '' }}>{{ $c->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">No. Formula</label>
                                <input type="text" id="filter-formula-no" class="form-control input-sm" placeholder="Cari no formula...">
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Customer</label>
                                <select id="filter-customer" class="form-control input-sm select2-remote" style="width:100%;">
                                    <option value="all">Semua Customer</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Status</label>
                                <select id="filter-status" class="form-control input-sm">
                                    <option value="all">Semua Status</option>
                                    <option value="draft">Draft</option>
                                    <option value="checking">Checking</option>
                                    <option value="release">Release</option>
                                    <option value="update">Update</option>
                                </select>
                            </div>
                        </div>
                        <div class="row" style="margin-top:8px;">
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Produk Inovasi</label>
                                <select id="filter-innovation" class="form-control input-sm">
                                    <option value="all">Semua</option>
                                    <option value="yes">Produk Inovasi</option>
                                    <option value="no">Bukan Inovasi</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Dari Tanggal</label>
                                <input type="date" id="filter-start" class="form-control input-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Sampai Tanggal</label>
                                <input type="date" id="filter-end" class="form-control input-sm">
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
                                @can('export report formulasi')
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
                    <table id="report-table" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th width="4%">No</th>
                                <th>No. Formula</th>
                                <th>Nama Produk</th>
                                <th>Customer</th>
                                <th>Trial Date</th>
                                <th>Netto</th>
                                <th>Total %</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                    </table>
                </div>

                {{-- VIEW: GRAFIK --}}
                <div id="view-chart" style="display:none;">

                    {{-- Summary Cards --}}
                    <div class="row" id="summary-cards" style="margin-bottom:20px; display:flex; flex-wrap:wrap;"></div>

                    {{-- 2 Grafik --}}
                    <div class="row">
                        <div class="col-md-7">
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <div style="display:flex; align-items:center; justify-content:space-between;">
                                            <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                                <i class="fa fa-line-chart text-primary"></i>
                                                Tren Formulasi per Bulan
                                            </h4>
                                            <button id="btn-download-bar" class="btn btn-primary btn-xs btn-download-chart">
                                                <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                            </button>
                                        </div>
                                        <small class="text-muted" id="chart-period-label" style="font-weight:400;"></small>
                                        <small class="text-muted" id="chart-bar-company-label" style="font-weight:400; margin-left:6px;"></small>
                                    </div>
                                    <div class="panel-body">
                                        <canvas id="chart-bar" height="120"></canvas>
                                        <p class="text-muted text-center" style="font-size:11px; margin-top:8px;">
                                            <i class="fa fa-info-circle"></i> <span id="chart-bar-info">Menampilkan total formulasi per bulan dalam periode yang dipilih</span>
                                        </p>
                                    </div>
                                </div>
                            </div>

                        <div class="col-md-5">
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
                                    <small class="text-muted" id="chart-doughnut-company-label" style="font-weight:400; margin-left:6px;"></small>
                                    <small class="text-muted" id="chart-doughnut-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <div style="max-width:220px; margin:0 auto;">
                                        <canvas id="chart-doughnut"></canvas>
                                    </div>
                                    <div id="status-legend" style="margin-top:12px;"></div>
                                    <p class="text-muted text-center" style="font-size:11px; margin-top:8px;">
                                        <i class="fa fa-info-circle"></i> <span id="chart-doughnut-info">Proporsi status dari total formulasi</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Grafik Produk Inovasi vs Bukan Inovasi --}}
                    <div class="row" style="margin-top:20px;">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-lightbulb-o text-success"></i>
                                            Produk Inovasi vs Bukan Inovasi per Bulan
                                        </h4>
                                        <button id="btn-download-innovation" class="btn btn-success btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-innovation-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-innovation" height="100"></canvas>
                                    <p class="text-muted text-center" style="font-size:11px; margin-top:8px;">
                                        <i class="fa fa-info-circle"></i> Perbandingan jumlah formulasi produk inovasi dan bukan inovasi per bulan
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Grafik Formula APPROVED_REG per Bulan --}}
                    <div class="row" style="margin-top:20px;">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-shield text-danger"></i>
                                            Jumlah Formula Approved Registration per Bulan
                                        </h4>
                                        <button id="btn-download-approved" class="btn btn-danger btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-approved-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-approved" height="90"></canvas>
                                    <p class="text-muted text-center" style="font-size:11px; margin-top:8px;">
                                        <i class="fa fa-info-circle"></i> <span id="chart-approved-info">Menampilkan jumlah item formula berstatus notifikasi Approved Registration (Diterima) per bulan berdasarkan tanggal PO (t_purchase_orders)</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Grafik Formula ACC Marketing tapi BELUM Approved Registration per Bulan --}}
                    <div class="row" style="margin-top:20px;">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-hourglass-half text-warning"></i>
                                            Formulasi ACC Marketing Belum Approved Registration per Bulan
                                        </h4>
                                        <button id="btn-download-pending-reg" class="btn btn-warning btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-pending-reg-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-pending-reg" height="90"></canvas>
                                    <p class="text-muted text-center" style="font-size:11px; margin-top:8px;">
                                        <i class="fa fa-info-circle"></i> <span id="chart-pending-reg-info">Jumlah formulasi yang sudah di-ACC oleh Marketing namun belum berstatus notifikasi Approved Registration (Diterima), per bulan berdasarkan tanggal PO (t_purchase_orders), khusus PO kategori registrasi (REG / HKI / ADMIN / UJI / HALAL / LEGAL)</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tabel Formulator per Bulan --}}
                    <div class="row" style="margin-top:20px;">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-table text-info"></i>
                                            Jumlah Formulasi per Formulator per Bulan
                                        </h4>
                                        <button id="btn-download-formulator" class="btn btn-info btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Tabel</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="panel-body" style="padding:10px; overflow-x:auto;">
                                    <div id="formulator-table-wrapper">
                                        <p class="text-muted text-center" style="padding:20px;">
                                            <i class="fa fa-spinner fa-spin"></i> Memuat data...
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tabel Operator per Bulan --}}
                    <div class="row" style="margin-top:20px;">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-user text-primary"></i>
                                            Jumlah Formulasi per Operator per Bulan
                                        </h4>
                                        <button id="btn-download-operator" class="btn btn-primary btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Tabel</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="panel-body" style="padding:10px; overflow-x:auto;">
                                    <div id="operator-table-wrapper">
                                        <p class="text-muted text-center" style="padding:20px;">
                                            <i class="fa fa-spinner fa-spin"></i> Memuat data...
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tabel Created By per Bulan --}}
                    <div class="row" style="margin-top:20px;">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-user-plus text-success"></i>
                                            Jumlah Formulasi per Pembuat per Bulan
                                        </h4>
                                        <button id="btn-download-creator" class="btn btn-success btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Tabel</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="panel-body" style="padding:10px; overflow-x:auto;">
                                    <div id="creator-table-wrapper">
                                        <p class="text-muted text-center" style="padding:20px;">
                                            <i class="fa fa-spinner fa-spin"></i> Memuat data...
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script src="{{ asset('js/driver-formulasi-report.js') }}"></script>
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
        startFormulasiTour();
    });

    (function () {
        var KEY = 'formulasi_report_tour_seen';
        var btn = document.getElementById('btn-tour-filter');
        try {
            if (!localStorage.getItem(KEY)) {
                btn.classList.add('tour-bounce');
                setTimeout(function () { btn.classList.remove('tour-bounce'); }, 4000);
                setTimeout(function () { startFormulasiTour(); }, 800);
                localStorage.setItem(KEY, '1');
            }
        } catch (e) {}
    })();
</script>
<script>
$(document).ready(function() {

    $('#filter-company').select2({
        placeholder: 'Ketik untuk mencari...',
        allowClear: true,
        minimumInputLength: 0
    });

    $('#filter-customer').select2({
        placeholder: 'Ketik untuk mencari...',
        allowClear: true,
        minimumInputLength: 0,
        ajax: {
            url: '{{ route("report.formulasi.search-customers") }}',
            delay: 250,
            dataType: 'json',
            cache: true,
            data: function(params) {
                return { q: params.term };
            },
            processResults: function(data) {
                var results = [{ id: 'all', text: 'Semua Customer' }];
                if (data.results) {
                    data.results.forEach(function(item) {
                        results.push(item);
                    });
                }
                return { results: results };
            }
        }
    });

    $('#filter-status, #filter-innovation').select2({
        width: '100%',
        minimumResultsForSearch: Infinity
    });

    const year = new Date().getFullYear();
    $('#filter-start').val(year + '-01-01');
    $('#filter-end').val(year + '-06-30');

    function daysBetween(a, b) {
        const d1 = new Date(a), d2 = new Date(b);
        return Math.abs((d2 - d1) / (1000*60*60*24));
    }

    // ── DataTable ────────────────────────────────────────────────────────────
    const table = $('#report-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('report.formulasi.index') }}",
            data: d => {
                d.company_id   = $('#filter-company').val();
                d.formula_no   = $('#filter-formula-no').val();
                d.customer_id  = $('#filter-customer').val();
                d.status       = $('#filter-status').val();
                d.innovation   = $('#filter-innovation').val();
                d.start_date   = $('#filter-start').val();
                d.end_date     = $('#filter-end').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex',   name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'formula_no',     name: 'formula_no' },
            { data: 'product_name',   name: 'product_name' },
            { data: 'customer_name',  name: 'customer_name', orderable: false },
            { data: 'trial_date_display', name: 'trial_date' },
            { data: 'netto_display',  name: 'netto', orderable: false },
            { data: 'total_display',  name: 'total_percentage' },
            { data: 'status_badge',   name: 'status', orderable: false },
            { data: 'created_date',   name: 'created_at' },
        ],
        order: [[8, 'desc']],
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
    let barChart      = null;
    let doughnutChart = null;
    let innovationChart = null;
    let chartApproved = null;
    let chartPendingReg = null;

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
        draft:    { label: 'Draft',     color: '#95a5a6' },
        checking: { label: 'Checking',  color: '#f39c12' },
        release:  { label: 'Release',   color: '#27ae60' },
        update:   { label: 'Update',    color: '#3498db' },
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

    // Label angka di atas setiap batang (multi-dataset)
    const multiBarValueLabels = {
        id: 'multiBarValueLabels',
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
                meta.data.forEach((bar, i) => {
                    const v = dataset.data[i];
                    if (!v) return;
                    ctx.fillText(v, bar.x, bar.y - 4);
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
        const baseParams = {
            company_id:   $('#filter-company').val(),
            formula_no:   $('#filter-formula-no').val(),
            customer_id:  $('#filter-customer').val(),
            status:       $('#filter-status').val(),
            innovation:   $('#filter-innovation').val(),
            start_date:   $('#filter-start').val(),
            end_date:     $('#filter-end').val(),
        };

        const params = { ...baseParams, monthly: 1 };

        $.get("{{ route('report.formulasi.index') }}", params)
            .done(function(res) {
            const totals   = res.data.map(r => r.total);
            const grandTotal = totals.reduce((a,b) => a+b, 0);

            const s = $('#filter-start').val(), e = $('#filter-end').val();
            const periodText = s && e ? ' — ' + formatDateId(s) + ' s/d ' + formatDateId(e) : '';
            $('#chart-period-label').text(periodText);
            $('#chart-doughnut-period-label').text(periodText);

            const companyText = (function() {
                const sel = $('#filter-company').select2('data');
                if (sel.length && sel[0].id !== 'all') return sel[0].text;
                return '';
            })();
            const companyInfo = companyText ? ' — From: ' + companyText : '';
            $('#chart-bar-info').text('Menampilkan total formulasi per bulan dalam periode yang dipilih' + companyInfo);
            $('#chart-doughnut-info').text('Proporsi status dari total formulasi' + companyInfo);
            $('#chart-bar-company-label').text(companyText ? '(' + companyText + ')' : '');
            $('#chart-doughnut-company-label').text(companyText ? '(' + companyText + ')' : '');

            // ── Summary Cards ────────────────────────────────────────────────
            const cardDefs = [
                { key: 'total',   label: 'Total Formulasi', color: '#2c3e50', icon: 'fa-inbox' },
                { key: 'release', label: 'Release',        color: '#27ae60', icon: 'fa-check-circle' },
                { key: 'checking',label: 'Checking',       color: '#f39c12', icon: 'fa-clock-o' },
                { key: 'draft',   label: 'Draft',          color: '#95a5a6', icon: 'fa-pencil-square-o' },
            ];
            let cardHtml = '';
            cardDefs.forEach(c => {
                const val = c.key === 'total'
                    ? grandTotal
                    : res.data.reduce((a,r) => a + (r[c.key]||0), 0);
                cardHtml += `
                    <div style="flex:1; min-width:170px; margin:5px;">
                        <div class="summary-card" style="background:${c.color};">
                            <i class="fa ${c.icon} card-icon"></i>
                            <div class="card-value">${val}</div>
                            <div class="card-label">${c.label}</div>
                        </div>
                    </div>`;
            });
            $('#summary-cards').html(cardHtml);

            // ── Bar Chart ────────────────────────────────────────────────────
            if (barChart) barChart.destroy();
            barChart = new Chart(document.getElementById('chart-bar'), {
                type: 'bar',
                data: {
                    labels: monthLabels,
                    datasets: [{
                        label: 'Total Formulasi',
                        data: totals,
                        backgroundColor: totals.map(v => v > 0 ? 'rgba(52,152,219,0.75)' : 'rgba(52,152,219,0.2)'),
                        borderColor: 'rgba(52,152,219,1)',
                        borderWidth: 1,
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    layout: { padding: { top: 16 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.y + ' formulasi' } },
                        barValueLabels: { color: '#2c3e50' }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.05)' } },
                        x: { grid: { display: false } }
                    }
                },
                plugins: [barValueLabels]
            });

            // ── Doughnut Chart ───────────────────────────────────────────────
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

            // ── Summary Cards Produk Inovasi ────────────────────────────────
            if (res.innovation) {
                let inovCardHtml = `
                    <div style="flex:1; min-width:170px; margin:5px;">
                        <div class="summary-card" style="background:#16a085;">
                            <i class="fa fa-lightbulb-o card-icon"></i>
                            <div class="card-value">${res.innovation.inovasi}</div>
                            <div class="card-label">Produk Inovasi</div>
                        </div>
                    </div>
                    <div style="flex:1; min-width:170px; margin:5px;">
                        <div class="summary-card" style="background:#7f8c8d;">
                            <i class="fa fa-cube card-icon"></i>
                            <div class="card-value">${res.innovation.biasa}</div>
                            <div class="card-label">Bukan Inovasi</div>
                        </div>
                    </div>`;
                $('#summary-cards').append(inovCardHtml);
            }

            // ── Innovation Chart ─────────────────────────────────────────────
            $('#chart-innovation-period-label').text(periodText);
            const inovMonthly = res.innovation_monthly || [];
            if (innovationChart) innovationChart.destroy();
            innovationChart = new Chart(document.getElementById('chart-innovation'), {
                type: 'bar',
                data: {
                    labels: monthLabels,
                    datasets: [
                        { label: 'Produk Inovasi', data: inovMonthly.map(r => r.inovasi), backgroundColor: 'rgba(22,160,133,0.8)', borderRadius: 4 },
                        { label: 'Bukan Inovasi', data: inovMonthly.map(r => r.biasa), backgroundColor: 'rgba(127,140,141,0.8)', borderRadius: 4 },
                    ]
                },
                options: {
                    responsive: true,
                    layout: { padding: { top: 36 } },
                    plugins: {
                        legend: { display: true, position: 'top' },
                        tooltip: { mode: 'index', intersect: false },
                        multiBarValueLabels: { color: '#2c3e50' }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.05)' } }
                    }
                },
                plugins: [multiBarValueLabels]
            });

            // ── Tabel per Person (Formulator / Operator / Created By) ─────────
            function buildMonthlyTable(res, listKey, columnLabel) {
                var html = '<table class="table table-bordered table-condensed" style="font-size:12px;min-width:900px;">';
                // Header
                html += '<thead><tr style="background:#1a3a5c;">';
                html += '<th style="padding:6px 8px;color:#fff;">' + columnLabel + '</th>';
                res.months.forEach(function(m) {
                    html += '<th style="padding:6px 8px;text-align:center;min-width:60px;color:#fff;">' + m + '</th>';
                });
                html += '<th style="padding:6px 8px;text-align:center;background:#e91e63;color:#fff;min-width:70px;">Jumlah</th>';
                html += '</tr></thead><tbody>';

                (res[listKey] || []).forEach(function(f, idx) {
                    var bg = idx % 2 === 0 ? '#eaf2fb' : '#fff';
                    html += '<tr style="background:' + bg + ';">';
                    html += '<td style="padding:5px 8px;font-weight:600;">' + (f.name || '-') + '</td>';
                    for (var m = 1; m <= 12; m++) {
                        var val = f.data[m] || 0;
                        html += '<td style="padding:5px 8px;text-align:center;">' + val + '</td>';
                    }
                    html += '<td style="padding:5px 8px;text-align:center;font-weight:700;">' + (f.total || 0) + '</td>';
                    html += '</tr>';
                });

                // Total row
                html += '<tr style="background:#fce4ec;font-weight:700;">';
                html += '<td style="padding:5px 8px;">Total Formulasi (Bulan)</td>';
                var gt = 0;
                for (var m = 1; m <= 12; m++) {
                    var mt = res.monthTotals[m] || 0;
                    html += '<td style="padding:5px 8px;text-align:center;">' + mt + '</td>';
                    gt += mt;
                }
                html += '<td style="padding:5px 8px;text-align:center;background:#e91e63;color:#fff;">' + gt + '</td>';
                html += '</tr></tbody></table>';
                return html;
            }

            $.get("{{ route('report.formulasi.index') }}", { ...baseParams, formulator_monthly: 1 })
                .done(function(fRes) {
                    $('#formulator-table-wrapper').html(buildMonthlyTable(fRes, 'formulators', 'Formulator'));
                });

            $.get("{{ route('report.formulasi.index') }}", { ...baseParams, operator_monthly: 1 })
                .done(function(oRes) {
                    $('#operator-table-wrapper').html(buildMonthlyTable(oRes, 'operators', 'Operator'));
                });

            $.get("{{ route('report.formulasi.index') }}", { ...baseParams, createdby_monthly: 1 })
                .done(function(cRes) {
                    $('#creator-table-wrapper').html(buildMonthlyTable(cRes, 'creators', 'Pembuat'));
                });

            // ── Grafik Formula APPROVED_REG per Bulan ────────────────────────
            $.get("{{ route('report.formulasi.index') }}", { ...baseParams, approved_monthly: 1 })
                .done(function(aRes) {
                    const aTotals = aRes.data.map(r => r.total);
                    const aTotal  = aTotals.reduce((a,b) => a+b, 0);
                    $('#chart-approved-period-label').text(periodText);
                    $('#chart-approved-info').text('Menampilkan jumlah item formula berstatus notifikasi Approved Registration (Diterima) per bulan berdasarkan tanggal PO (t_purchase_orders)' + (companyText ? companyInfo : ''));

                    $('#summary-cards').find('#card-approved').remove();
                    $('#summary-cards').append(`
                        <div id="card-approved" style="flex:1; min-width:170px; margin:5px;">
                            <div class="summary-card" style="background:#c0392b;">
                                <i class="fa fa-shield card-icon"></i>
                                <div class="card-value">${aTotal}</div>
                                <div class="card-label">Approved Registration</div>
                            </div>
                        </div>`);

                    if (chartApproved) chartApproved.destroy();
                    chartApproved = new Chart(document.getElementById('chart-approved'), {
                        type: 'bar',
                        data: {
                            labels: monthLabels,
                            datasets: [{
                                label: 'APPROVED_REG',
                                data: aTotals,
                                backgroundColor: aTotals.map(v => v > 0 ? 'rgba(231,76,60,0.75)' : 'rgba(231,76,60,0.2)'),
                                borderColor: 'rgba(231,76,60,1)',
                                borderWidth: 1,
                                borderRadius: 4,
                            }]
                        },
                        options: {
                            responsive: true,
                            layout: { padding: { top: 16 } },
                            plugins: {
                                legend: { display: false },
                                tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.y + ' formula' } },
                                barValueLabels: { color: '#2c3e50' }
                            },
                            scales: {
                                y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.05)' } },
                                x: { grid: { display: false } }
                            }
                        },
                        plugins: [barValueLabels]
                    });
                });

            // ── Grafik Formula ACC Marketing tapi BELUM Approved Registration ──
            $.get("{{ route('report.formulasi.index') }}", { ...baseParams, pending_reg_monthly: 1 })
                .done(function(pRes) {
                    const pTotals = pRes.data.map(r => r.total);
                    const pTotal  = pRes.grand_total != null ? pRes.grand_total : pTotals.reduce((a,b) => a+b, 0);
                    $('#chart-pending-reg-period-label').text(periodText);
                    $('#chart-pending-reg-info').text('Jumlah formulasi yang sudah di-ACC oleh Marketing namun belum berstatus notifikasi Approved Registration (Diterima), per bulan berdasarkan tanggal PO (t_purchase_orders), khusus PO kategori registrasi (REG / HKI / ADMIN / UJI / HALAL / LEGAL)' + (companyText ? companyInfo : ''));

                    $('#summary-cards').find('#card-pending-reg').remove();
                    $('#summary-cards').append(`
                        <div id="card-pending-reg" style="flex:1; min-width:170px; margin:5px;">
                            <div class="summary-card" style="background:#b9770e;">
                                <i class="fa fa-hourglass-half card-icon"></i>
                                <div class="card-value">${pTotal}</div>
                                <div class="card-label">Belum Approved Registration</div>
                            </div>
                        </div>`);

                    if (chartPendingReg) chartPendingReg.destroy();
                    chartPendingReg = new Chart(document.getElementById('chart-pending-reg'), {
                        type: 'bar',
                        data: {
                            labels: monthLabels,
                            datasets: [{
                                label: 'ACC Marketing, Belum Approved Reg',
                                data: pTotals,
                                backgroundColor: pTotals.map(v => v > 0 ? 'rgba(243,156,18,0.75)' : 'rgba(243,156,18,0.2)'),
                                borderColor: 'rgba(243,156,18,1)',
                                borderWidth: 1,
                                borderRadius: 4,
                            }]
                        },
                        options: {
                            responsive: true,
                            layout: { padding: { top: 16 } },
                            plugins: {
                                legend: { display: false },
                                tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.y + ' formula belum registrasi' } },
                                barValueLabels: { color: '#2c3e50' }
                            },
                            scales: {
                                y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.05)' } },
                                x: { grid: { display: false } }
                            }
                        },
                        plugins: [barValueLabels]
                    });
                });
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
        downloadPanel(this, 'tren-formulasi-per-bulan.png');
    });

    $('#btn-download-doughnut').on('click', function() {
        if (!doughnutChart) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'distribusi-status-formulasi.png');
    });

    $('#btn-download-approved').on('click', function() {
        if (!chartApproved) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'formula-approved-registration-per-bulan.png');
    });

    $('#btn-download-pending-reg').on('click', function() {
        if (!chartPendingReg) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'formula-acc-marketing-belum-registrasi-per-bulan.png');
    });

    $('#btn-download-innovation').on('click', function() {
        if (!innovationChart) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'produk-inovasi-vs-bukan-inovasi.png');
    });

    function downloadWideTable(button, wrapperSel, fileName) {
        if ($(wrapperSel + ' table').length === 0) {
            alert('Data tabel belum dimuat. Buka tampilan Grafik terlebih dahulu.');
            return;
        }
        const panel = $(wrapperSel).closest('.panel');
        const btn   = $(button);
        const originalHtml = btn.html();
        btn.html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...').prop('disabled', true);

        const $clone = panel.clone(true).css({
            position: 'fixed',
            top: '0',
            left: '-99999px',
            width: '1300px',
            'z-index': '-1'
        });
        $clone.find('.btn-download-chart').hide();
        $('body').append($clone);

        html2canvas($clone[0], { backgroundColor: '#fff', scale: 2 })
            .then(function(canvas) {
                const a = document.createElement('a');
                a.href = canvas.toDataURL('image/png');
                a.download = fileName;
                a.click();
                $clone.remove();
                btn.html(originalHtml).prop('disabled', false);
            })
            .catch(function() {
                $clone.remove();
                btn.html(originalHtml).prop('disabled', false);
            });
    }

    $('#btn-download-formulator').on('click', function() {
        downloadWideTable(this, '#formulator-table-wrapper', 'formulasi-per-formulator.png');
    });

    $('#btn-download-operator').on('click', function() {
        downloadWideTable(this, '#operator-table-wrapper', 'formulasi-per-operator.png');
    });

    $('#btn-download-creator').on('click', function() {
        downloadWideTable(this, '#creator-table-wrapper', 'formulasi-per-createdby.png');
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

    const defaultCompanyId = '{{ $activeCompanyId }}';

    $('#btn-reset').on('click', function() {
        const y = new Date().getFullYear();
        $('#filter-company').val(defaultCompanyId).trigger('change');
        $('#filter-formula-no').val('');
        $('#filter-customer').val('all').trigger('change');
        $('#filter-status').val('all').trigger('change');
        $('#filter-innovation').val('all').trigger('change');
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
        params.set('company_id',  $('#filter-company').val());
        params.set('formula_no',  $('#filter-formula-no').val());
        params.set('customer_id', $('#filter-customer').val());
        params.set('status',      $('#filter-status').val());
        params.set('innovation',  $('#filter-innovation').val());
        if (s) params.set('start_date', s);
        if (e) params.set('end_date', e);
        window.location.href = "{{ route('report.formulasi.export-excel') }}?" + params.toString();
    });

});
</script>
@endpush
