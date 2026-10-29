@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-truck"></i> {{ $page }}</h3>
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
                                <select id="filter-company" class="form-control input-sm" style="width:100%;">
                                    @if ($hasMultipleCompanies)
                                        <option value="all" {{ $activeCompanyId === 'all' ? 'selected' : '' }}>All Company</option>
                                    @endif
                                    @foreach ($userCompanies as $c)
                                        <option value="{{ $c->id }}" {{ $activeCompanyId == $c->id ? 'selected' : '' }}>{{ $c->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Customer</label>
                                <select id="filter-customer" class="form-control input-sm" style="width:100%;">
                                    <option value="all">Semua Customer</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Status</label>
                                <select id="filter-status" class="form-control input-sm">
                                    <option value="all">Semua Status</option>
                                    <option value="pending">Menunggu Feedback</option>
                                    <option value="received">Diterima</option>
                                    <option value="revision">Revisi</option>
                                    <option value="revision_completed">Revisi Sudah Selesai</option>
                                    <option value="revision_in_progress">Revisi Sedang Dikerjakan</option>
                                    <option value="cancelled">Ditolak</option>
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
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Brand</label>
                                <select id="filter-brand" class="form-control input-sm filter-select2" style="width:100%;">
                                    <option value="all" selected>Semua Brand</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Sales PIC</label>
                                <select id="filter-sales-pic" class="form-control input-sm filter-select2" style="width:100%;">
                                    <option value="all" selected>Semua Sales PIC</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Pengirim</label>
                                <select id="filter-sender" class="form-control input-sm filter-select2" style="width:100%;">
                                    <option value="all" selected>Semua Pengirim</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Dibuat Oleh (Request)</label>
                                <select id="filter-creator" class="form-control input-sm filter-select2" style="width:100%;">
                                    <option value="all" selected>Semua Pembuat Request</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Feedback Oleh</label>
                                <select id="filter-feedback-by" class="form-control input-sm filter-select2" style="width:100%;">
                                    <option value="all" selected>Semua Feedback</option>
                                </select>
                            </div>
                        </div>
                        <div class="row" style="margin-top:8px;">
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">No. SJ</label>
                                <input type="text" id="filter-sj-no" class="form-control input-sm" placeholder="Cari no SJ...">
                            </div>
                            <div class="col-md-9 text-right" style="padding-top:20px;">
                                <button id="btn-filter" class="btn btn-primary btn-sm">
                                    <i class="fa fa-search"></i> Filter
                                </button>
                                <button id="btn-reset" class="btn btn-default btn-sm">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                                @can('export report feedback sample')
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
                                <th>Info Pengiriman</th>
                                <th>Formula & Produk</th>
                                <th>Brand</th>
                                <th>Qty</th>
                                <th>Sales PIC</th>
                                <th>Dibuat Oleh</th>
                                <th>Status</th>
                                <th>Tgl Feedback</th>
                                <th>Feedback Oleh</th>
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
                                            Tren Feedback per Bulan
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
                                        <i class="fa fa-info-circle"></i> Dihitung dari jumlah feedback per status tiap bulan
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-clock-o text-info"></i>
                                            Rata-rata Waktu Feedback (hari)
                                        </h4>
                                        <button id="btn-download-avg" class="btn btn-info btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-avg-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-avg-days" height="140"></canvas>
                                    <p class="text-muted text-center" style="font-size:10px; margin:4px 0 0;">
                                        <i class="fa fa-info-circle"></i> Rata-rata selisih hari antara tgl kirim dan tgl feedback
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
                                        <button id="btn-download-doughnut" class="btn btn-success btn-xs btn-download-chart">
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
                                            Top 10 Customer Paling Aktif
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
                                        <i class="fa fa-info-circle"></i> Customer dengan jumlah feedback terbanyak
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

{{-- Modal Riwayat Catatan --}}
<div class="modal fade" id="notesModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-comments"></i> Riwayat Catatan Feedback</h4>
            </div>
            <div class="modal-body" id="notesModalBody" style="max-height:400px;overflow-y:auto;"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Tutup</button>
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
</style>
@endpush

@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css" />
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script src="{{ asset('js/driver-report-tour.js') }}"></script>
<script>initReportTour('feedback-sample', 'feedback_sample_report_tour_seen');</script>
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
        placeholder: 'Ketik untuk mencari...',
        allowClear: true,
        minimumInputLength: 0,
        ajax: {
            url: '{{ route("report.feedback-sample.search-customers") }}',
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

    function initFilterSelect(selector, type, allText) {
        $(selector).select2({
            placeholder: 'Ketik untuk mencari...',
            allowClear: true,
            minimumInputLength: 0,
            ajax: {
                url: '{{ route("report.feedback-sample.search-filter-options") }}',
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

    initFilterSelect('#filter-brand', 'brand', 'Semua Brand');
    initFilterSelect('#filter-sales-pic', 'sales_pic', 'Semua Sales PIC');
    initFilterSelect('#filter-sender', 'sender', 'Semua Pengirim');
    initFilterSelect('#filter-creator', 'creator', 'Semua Pembuat Request');
    initFilterSelect('#filter-feedback-by', 'feedback_by', 'Semua Feedback');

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
            url: "{{ route('report.feedback-sample.index') }}",
            data: d => {
                d.company_id   = $('#filter-company').val();
                d.customer_id  = $('#filter-customer').val();
                d.status       = $('#filter-status').val();
                d.date_from    = $('#filter-start').val();
                d.date_to      = $('#filter-end').val();
                d.sj_no        = $('#filter-sj-no').val();
                d.brand_id            = $('#filter-brand').val();
                d.sales_pic_id        = $('#filter-sales-pic').val();
                d.sender_id           = $('#filter-sender').val();
                d.request_creator_id  = $('#filter-creator').val();
                d.feedback_by         = $('#filter-feedback-by').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex',       name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'delivery_info',     name: 'delivery_info', orderable: false, searchable: false },
            { data: 'formula_info',      name: 'formula_info', orderable: false, searchable: false },
            { data: 'brand_name',        name: 'brand_name', orderable: false, searchable: false },
            { data: 'qty_info',          name: 'qty_info', orderable: false, searchable: false },
            { data: 'sales_pic',         name: 'sales_pic', orderable: false, searchable: false },
            { data: 'request_creator',   name: 'request_creator', orderable: false, searchable: false },
            { data: 'status_badge',      name: 'status_badge', orderable: false, searchable: false },
            { data: 'feedback_date_display', name: 'feedback_date', orderable: false, searchable: false },
            { data: 'feedback_by',       name: 'feedback_by', orderable: false, searchable: false, defaultContent: '-' },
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
        pending:   { label: 'Menunggu Feedback',  color: '#95a5a6' },
        received:  { label: 'Diterima',  color: '#27ae60' },
        revision:  { label: 'Revisi',    color: '#f39c12' },
        cancelled: { label: 'Ditolak',   color: '#e74c3c' },
    };

    const FONT = '600 11px "Helvetica Neue", Arial, sans-serif';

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

            const ctx = chart.ctx;
            ctx.save();
            ctx.font = FONT;
            ctx.fillStyle = opts.color || '#2c3e50';
            ctx.textAlign = horizontal ? 'left' : 'center';
            ctx.textBaseline = horizontal ? 'middle' : 'bottom';

            meta.data.forEach((bar, i) => {
                const v = values[i];
                if (!v) return;
                if (horizontal) {
                    ctx.fillText(v, bar.x + 5, bar.y);
                } else {
                    ctx.fillText(v, bar.x, bar.y - 4);
                }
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

            const ctx = chart.ctx;
            ctx.save();
            ctx.font = FONT;
            ctx.fillStyle = opts.color || '#b9520f';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';

            meta.data.forEach((point, i) => {
                const v = values[i];
                if (v === null || v === undefined) return;
                ctx.fillText(Math.round(v * 10) / 10, point.x, point.y - 7);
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
            company_id:          $('#filter-company').val(),
            customer_id:         $('#filter-customer').val(),
            status:              $('#filter-status').val(),
            date_from:           $('#filter-start').val(),
            date_to:             $('#filter-end').val(),
            sj_no:               $('#filter-sj-no').val(),
            brand_id:            $('#filter-brand').val(),
            sales_pic_id:        $('#filter-sales-pic').val(),
            sender_id:           $('#filter-sender').val(),
            request_creator_id:  $('#filter-creator').val(),
            feedback_by:         $('#filter-feedback-by').val(),
        };

        const params = { ...baseParams, monthly: 1 };

        $.get("{{ route('report.feedback-sample.index') }}", params)
            .done(function(res) {
            const totals   = res.data.map(r => r.total);
            const grandTotal = totals.reduce((a,b) => a+b, 0);

            const s = $('#filter-start').val(), e = $('#filter-end').val();
            const periodText = s && e ? ' — ' + formatDateId(s) + ' s/d ' + formatDateId(e) : '';
            $('#chart-period-label').text(periodText);
            $('#chart-avg-period-label').text(periodText);
            $('#chart-doughnut-period-label').text(periodText);
            $('#chart-top-period-label').text(periodText);

            const companyText = (function() {
                const sel = $('#filter-company').select2('data');
                if (sel.length && sel[0].id !== 'all') return sel[0].text;
                return '';
            })();
            const companyInfo = companyText ? ' — From: ' + companyText : '';
            $('#chart-bar-info').text('Menampilkan total feedback per bulan dalam periode yang dipilih' + companyInfo);
            $('#chart-doughnut-info').text('Proporsi status dari total feedback' + companyInfo);

            // ── Summary Cards ────────────────────────────────────────────────
            const cardDefs = [
                { key: 'total',    label: 'Total Feedback', color: '#2c3e50', icon: 'fa-inbox' },
                { key: 'received', label: 'Diterima',       color: '#27ae60', icon: 'fa-check-circle' },
                { key: 'revision', label: 'Revisi',         color: '#f39c12', icon: 'fa-clock-o' },
                { key: 'pending',  label: 'Menunggu Feedback', color: '#95a5a6', icon: 'fa-clock-o' },
                { key: 'cancelled', label: 'Ditolak',       color: '#e74c3c', icon: 'fa-times-circle' },
            ];
            let cardHtml = '';
            cardDefs.forEach(c => {
                const val = c.key === 'total'
                    ? grandTotal
                    : res.data.reduce((a,r) => a + (r[c.key]||0), 0);
                cardHtml += `
                    <div class="col-md-2 col-sm-4">
                        <div class="summary-card" style="background:${c.color};">
                            <i class="fa ${c.icon} card-icon"></i>
                            <div class="card-value">${val}</div>
                            <div class="card-label">${c.label}</div>
                        </div>
                    </div>`;
            });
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

            // ── Avg Days Line Chart ──────────────────────────────────────────
            if (window.avgChart) window.avgChart.destroy();
            const hasAvg = res.avg_days && res.avg_days.some(v => v !== null);
            if (hasAvg) {
                window.avgChart = new Chart(document.getElementById('chart-avg-days'), {
                    type: 'line',
                    data: {
                        labels: monthLabels,
                        datasets: [{
                            label: 'Rata-rata (hari)',
                            data: res.avg_days,
                            borderColor: '#e67e22',
                            backgroundColor: 'rgba(230,126,34,0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3,
                            pointBackgroundColor: '#e67e22',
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
                                    label: ctx => ' ' + ctx.parsed.y + ' hari'
                                }
                            },
                            lineValueLabels: { color: '#b9520f' }
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { font: { size: 10 } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                        }
                    },
                    plugins: [lineValueLabels]
                });
            } else {
                document.getElementById('chart-avg-days').getContext('2d').clearRect(0, 0, 200, 140);
                document.getElementById('chart-avg-days').getContext('2d').font = '12px sans-serif';
                document.getElementById('chart-avg-days').getContext('2d').fillStyle = '#999';
                document.getElementById('chart-avg-days').getContext('2d').textAlign = 'center';
                document.getElementById('chart-avg-days').getContext('2d').fillText('Belum ada data feedback', 100, 70);
            }

            // ── Top 10 Customers ─────────────────────────────────────────────
            if (window.topChart) window.topChart.destroy();
            if (res.top_customers && res.top_customers.length > 0) {
                const labels = res.top_customers.map(c => c.customer).reverse();
                const values = res.top_customers.map(c => c.total).reverse();
                const colors = values.map((v, i) => {
                    const hue = 210 - i * 15;
                    return 'hsla(' + hue + ', 60%, 55%, 0.8)';
                }).reverse();

                window.topChart = new Chart(document.getElementById('chart-top-customers'), {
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
                        layout: { padding: { right: 28 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.x + ' feedback' } },
                            barValueLabels: { color: '#2c3e50' }
                        },
                        scales: {
                            x: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 10 } }, grid: { color: 'rgba(0,0,0,0.05)' } },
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
            const statusTotals = statusKeys.map(s => res.data.reduce((a,r) => a+(r[s]||0), 0));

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
        downloadPanel(this, 'tren-feedback-per-bulan.png');
    });

    $('#btn-download-avg').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'rata-rata-waktu-feedback.png');
    });

    $('#btn-download-doughnut').on('click', function() {
        if (!doughnutChart) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'distribusi-status-feedback.png');
    });

    $('#btn-download-top').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'top-10-customer-feedback.png');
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
        $('#filter-customer').val('all').trigger('change');
        $('#filter-status').val('all').trigger('change');
        $('#filter-start').val(y + '-01-01');
        $('#filter-end').val(y + '-06-30');
        $('#filter-sj-no').val('');
        $('#filter-brand').val('all').trigger('change');
        $('#filter-sales-pic').val('all').trigger('change');
        $('#filter-sender').val('all').trigger('change');
        $('#filter-creator').val('all').trigger('change');
        $('#filter-feedback-by').val('all').trigger('change');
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
        params.set('customer_id', $('#filter-customer').val());
        params.set('status',      $('#filter-status').val());
        params.set('sj_no',       $('#filter-sj-no').val());
        params.set('brand_id',           $('#filter-brand').val());
        params.set('sales_pic_id',       $('#filter-sales-pic').val());
        params.set('sender_id',          $('#filter-sender').val());
        params.set('request_creator_id', $('#filter-creator').val());
        params.set('feedback_by',        $('#filter-feedback-by').val());
        if (s) params.set('start_date', s);
        if (e) params.set('end_date', e);
        window.location.href = "{{ route('report.feedback-sample.export-excel') }}?" + params.toString();
    });

    // ── Notes Modal ────────────────────────────────────────────────────────
    $(document).on('click', '.btn-show-notes', function() {
        var b64 = $(this).data('notes-b64');
        if (!b64) return;
        try {
            var notes = JSON.parse(atob(b64));
            var html = '';
            if (notes.length === 0) {
                html = '<p class="text-muted text-center">Tidak ada catatan.</p>';
            } else {
                notes.forEach(function(n) {
                    var name = n.name || ('User #' + (n.by || ''));
                    var at = n.at || '';
                    var note = n.note || '';
                    html += '<div style="border-bottom:1px solid #eee;padding:8px 0;">';
                    html += '<small class="text-muted" style="display:block;">' + name + ' &middot; ' + at + '</small>';
                    html += '<div style="margin-top:2px;">' + note + '</div>';
                    html += '</div>';
                });
            }
            $('#notesModalBody').html(html);
            $('#notesModal').modal('show');
        } catch(e) {
            alert('Gagal memuat catatan.');
        }
    });

});
</script>
@endpush
