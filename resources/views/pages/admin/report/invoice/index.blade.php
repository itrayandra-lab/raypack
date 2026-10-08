@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-file-text"></i> {{ $page }}</h3>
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
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Customer</label>
                                <select id="filter-customer" class="form-control input-sm" style="width:100%;">
                                    <option value="all">Semua Customer</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Tipe</label>
                                <select id="filter-type" class="form-control input-sm">
                                    <option value="all">Semua Tipe</option>
                                    <option value="PROFORMA">PROFORMA</option>
                                    <option value="FINAL">FINAL</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Pembayaran</label>
                                <select id="filter-payment" class="form-control input-sm">
                                    <option value="all">Semua Status</option>
                                    <option value="lunas">Lunas</option>
                                    <option value="sebagian">Sebagian</option>
                                    <option value="belum">Belum Bayar</option>
                                    <option value="closed">Sudah Ditagihkan di FINAL</option>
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
                            <div class="col-md-6">
                                <label class="control-label" style="font-size:11px;">No. PO</label>
                                <input type="text" id="filter-po-number" class="form-control input-sm" placeholder="Cari No PO...">
                            </div>
                            <div class="col-md-6">
                                <label class="control-label" style="font-size:11px;">No. Invoice</label>
                                <input type="text" id="filter-invoice-no" class="form-control input-sm" placeholder="Cari No Invoice...">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Toolbar (tombol aksi + pindah view) rata kanan di atas tabel --}}
                <div class="row" style="margin-bottom:6px;">
                    <div class="col-md-12 text-right">
                        <button id="btn-filter" class="btn btn-primary btn-sm">
                            <i class="fa fa-search"></i> Filter
                        </button>
                        <button id="btn-reset" class="btn btn-default btn-sm">
                            <i class="fa fa-refresh"></i> Reset
                        </button>
                        @can('export report invoices')
                            <div class="btn-group">
                                <button type="button" id="btn-export-excel" class="btn btn-success btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa fa-file-excel-o"></i> Export <span class="caret"></span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-right">
                                    <li><a href="javascript:void(0);" id="btn-export-list"><i class="fa fa-list"></i> Export List Invoice</a></li>
                                    <li><a href="javascript:void(0);" id="btn-export-rekap"><i class="fa fa-table"></i> Export Rekap</a></li>
                                </ul>
                            </div>
                        @endcan
                        <span style="border-left:1px solid #ccc; margin:0 8px; height:28px; display:inline-block; vertical-align:middle;"></span>
                        <div class="btn-group">
                            <button id="btn-view-list" class="btn btn-sm btn-primary active">
                                <i class="fa fa-list"></i> List
                            </button>
                            <button id="btn-view-rekap" class="btn btn-sm btn-default">
                                <i class="fa fa-table"></i> Rekap PerCustomer
                            </button>
                            <button id="btn-view-chart" class="btn btn-sm btn-default">
                                <i class="fa fa-bar-chart"></i> Grafik
                            </button>
                        </div>
                    </div>
                </div>

                {{-- VIEW: LIST --}}
                <div id="view-list">
                    <table id="report-table" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th width="4%">No</th>
                                <th>Invoice Number</th>
                                <th>Invoice Date</th>
                                <th>PO Number</th>
                                <th>Customer</th>
                                <th>Tipe</th>
                                <th>Pembayaran</th>
                                <th>PPN</th>
                                <th>Grand Total</th>
                                <th>Dibayar</th>
                                <th>Sisa</th>
                            </tr>
                        </thead>
                    </table>
                </div>

                {{-- VIEW: REKAP PER CUSTOMER --}}
                <div id="view-rekap" style="display:none;">
                    <table id="rekap-table" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th width="3%" style="text-align:center;"></th>
                                <th width="4%">No</th>
                                <th>Customer</th>
                                <th>Grand Total</th>
                                <th>Paid</th>
                                <th>Kurang Bayar</th>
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
                                    Tren Invoice per Bulan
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
                                        <i class="fa fa-info-circle"></i> Dihitung dari jumlah invoice per status pembayaran tiap bulan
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
                                    Total Nilai Invoice per Bulan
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
                                        <i class="fa fa-info-circle"></i> Total grand total invoice per bulan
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
                                    Distribusi Berdasarkan Tipe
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
                                        <i class="fa fa-info-circle"></i> Customer dengan total nilai invoice tertinggi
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
#report-table thead th,
#rekap-table thead th {
    white-space: nowrap;
    text-align: center;
    vertical-align: middle;
}
#report-table tbody td,
#rekap-table tbody td {
    white-space: nowrap;
}
#rekap-table tbody.rekap-clickable tr:not(.child) {
    cursor: pointer;
}
#rekap-table tbody.rekap-clickable tr:not(.child):hover {
    background-color: #dceeff;
}
#rekap-table tr.po-expandable.po-hover {
    background-color: #dceeff !important;
}
#rekap-table .invoice-breakdown-table tr:hover {
    background-color: #f0f0f0;
}

/* Warna header di tiap level tabel */
#rekap-table .po-breakdown-table thead th {
    background-color: #1a4b82;
    color: #ffffff;
    border-bottom: 2px solid #0d2f52;
}
#rekap-table .invoice-breakdown-table thead th {
    background-color: #166534;
    color: #ffffff;
    border-bottom: 2px solid #0b3d20;
}
</style>
@endpush

@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css" />
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script src="{{ asset('js/driver-report-tour.js') }}"></script>
<script>initReportTour('invoice', 'invoice_report_tour_seen');</script>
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
            url: '{{ route("report.invoice.search-customers") }}',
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

    function setDefaultRange() {
        const year = new Date().getFullYear();
        $('#filter-start').val(year + '-01-01');
        $('#filter-end').val(year + '-12-31');
    }

    setDefaultRange();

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
            url: "{{ route('report.invoice.index') }}",
            data: d => {
                d.company_id   = $('#filter-company').val();
                d.customer_id  = $('#filter-customer').val() || 'all';
                d.type         = $('#filter-type').val();
                d.payment      = $('#filter-payment').val();
                d.date_from    = $('#filter-start').val();
                d.date_to      = $('#filter-end').val();
                d.po_number    = $('#filter-po-number').val();
                d.invoice_no   = $('#filter-invoice-no').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex',            name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'invoice_number_link',    name: 'invoice_no', orderable: true },
            { data: 'invoice_date_display',   name: 'created_at', orderable: true },
            { data: 'po_display',             name: 'po_number', orderable: true },
            { data: 'customer_name',          name: 'customer_name', orderable: false, searchable: false },
            { data: 'type_badge',             name: 'type', orderable: false, searchable: false },
            { data: 'payment_status_badge',   name: 'payment_status', orderable: false, searchable: false },
            { data: 'ppn_display',            name: 'ppn', orderable: false, searchable: false },
            { data: 'grand_total_display',    name: 'grand_total', orderable: false, searchable: false },
            { data: 'total_paid_display',     name: 'total_paid', orderable: false, searchable: false },
            { data: 'unpaid_balance_display', name: 'unpaid_balance', orderable: false, searchable: false },
        ],
        order: [[2, 'desc']],
        scrollX: true,
        scrollCollapse: true,
        autoWidth: true,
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

    // ── Rekap per customer ──────────────────────────────────────────────────
    let rekapTable = null;
    let rekapInit = false;

    function initRekap() {
        if (rekapInit) return;
        rekapInit = true;
        rekapTable = $('#rekap-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('report.invoice.index') }}",
                data: d => {
                    d.rekap        = 1;
                    d.company_id   = $('#filter-company').val();
                    d.customer_id  = $('#filter-customer').val() || 'all';
                    d.type         = $('#filter-type').val();
                    d.payment      = $('#filter-payment').val();
                    d.date_from    = $('#filter-start').val();
                    d.date_to      = $('#filter-end').val();
                    d.po_number    = $('#filter-po-number').val();
                    d.invoice_no   = $('#filter-invoice-no').val();
                }
            },
            columns: [
                { data: 'expand',                   name: 'expand', orderable: false, searchable: false },
                { data: 'DT_RowIndex',              name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'customer_display',         name: 'customer_name', orderable: true },
                { data: 'grand_total_display',      name: 'grand_total', orderable: true },
                { data: 'total_paid_display',       name: 'total_paid', orderable: true },
                { data: 'unpaid_balance_display',   name: 'unpaid_balance', orderable: true },
            ],
            order: [[3, 'desc']],
            scrollX: true,
            scrollCollapse: true,
            autoWidth: true,
            pageLength: 25,
            language: { processing: "Memuat...", zeroRecords: "Tidak ada data", emptyTable: "Tidak ada data" }
        });
        rekapTable.on('error.dt', function(e, settings, techNote, message) {
            try {
                const err = JSON.parse(message);
                if (err.error) alert(err.error);
            } catch(_) {}
        });

// Expand/collapse rincian PO per customer (fetch on demand)
    $('#rekap-table tbody').on('click', 'tr', function() {
        const tr = $(this);
        if (tr.hasClass('child')) return;
        const row = rekapTable.row(tr);
        if (row.length === 0) return;
        toggleRekapDetail(tr);
    });

    // Expand/collapse daftar invoice per PO (fetch on demand)
    $('#rekap-table').on('click', 'tr.po-expandable', function(e) {
        if ($(e.target).closest('a').length) {
            return;
        }
        e.stopPropagation();
        const tr = $(this);
        const poId = tr.data('po-id');
        const next = tr.next();

        if (next.hasClass('po-child-row')) {
            next.remove();
            tr.find('.po-expand').html('<i class="fa fa-chevron-right" style="color:#2c3e50;"></i>');
            return;
        }

        if (!poId) return;
        tr.find('.po-expand').html('<i class="fa fa-chevron-down" style="color:#16a34a;"></i>');
        $.get("{{ route('report.invoice.invoice-detail') }}", {
            po_id:       poId,
            company_id:  $('#filter-company').val(),
            dtype: 'all',
            type:        $('#filter-type').val(),
            payment:     $('#filter-payment').val(),
            date_from:   $('#filter-start').val(),
            date_to:     $('#filter-end').val(),
            po_number:   $('#filter-po-number').val(),
            invoice_no:  $('#filter-invoice-no').val()
        })
        .done(function(html) {
            tr.after('<tr class="po-child-row"><td colspan="8" style="background:#f3f8fc; padding:6px 10px;">' + html + '</td></tr>');
        })
        .fail(function() {
            tr.find('.po-expand').html('<i class="fa fa-chevron-right" style="color:#2c3e50;"></i>');
            alert('Gagal memuat invoice. Coba lagi.');
        });
    });

    $('#rekap-table tbody').addClass('rekap-clickable');

    // Hover state untuk baris PO yang bisa di-expand
    $('#rekap-table').on('mouseenter mouseleave', 'tr.po-expandable', function() {
        $(this).toggleClass('po-hover');
    });
}

function toggleRekapDetail(tr) {
    const row = rekapTable.row(tr);
    if (row.data === undefined) return;
    if (row.child.isShown()) {
        row.child.hide();
        tr.removeClass('shown');
        tr.find('.rekap-expand').html('<i class="fa fa-chevron-right" style="color:#2c3e50;"></i>');
    } else {
        const t = tr;
        t.find('.rekap-expand').html('<i class="fa fa-chevron-down" style="color:#16a34a;"></i>');
        const data = row.data();
        $.get("{{ route('report.invoice.rekap-detail') }}", {
            customer_id: data.customer_id,
            company_id:  $('#filter-company').val(),
            dtype: 'all',
            type:        $('#filter-type').val(),
            payment:     $('#filter-payment').val(),
            date_from:   $('#filter-start').val(),
            date_to:     $('#filter-end').val(),
            po_number:   $('#filter-po-number').val(),
            invoice_no:  $('#filter-invoice-no').val()
        })
        .done(function(html) {
            row.child('<div style="padding:8px; background:#fbfdff;">' + html + '</div>').show();
            t.addClass('shown');
        })
        .fail(function() {
            t.find('.rekap-expand').html('<i class="fa fa-chevron-right" style="color:#2c3e50;"></i>');
            alert('Gagal memuat rincian. Coba lagi.');
        });
    }
}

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

    const paymentConfig = {
        lunas:    { label: 'Lunas',       color: '#2ecc71' },
        sebagian: { label: 'Sebagian',    color: '#f39c12' },
        belum:    { label: 'Belum Bayar', color: '#e74c3c' },
        sudah_final: { label: 'Sudah Ditagihkan FINAL', color: '#95a5a6' },
    };
    const typeConfig = {
        proforma: { label: 'PROFORMA', color: '#3498db' },
        final:    { label: 'FINAL',     color: '#2ecc71' },
    };

    function formatCurrency(val) {
        return 'Rp ' + val.toLocaleString('id-ID');
    }

    function loadCharts() {
        const baseParams = {
            company_id:   $('#filter-company').val(),
            customer_id:  $('#filter-customer').val() || 'all',
            type:         $('#filter-type').val(),
            payment:      $('#filter-payment').val(),
            date_from:    $('#filter-start').val(),
            date_to:      $('#filter-end').val(),
            po_number:    $('#filter-po-number').val(),
            invoice_no:   $('#filter-invoice-no').val(),
        };

        const params = { ...baseParams, monthly: 1 };

        $.get("{{ route('report.invoice.index') }}", params)
            .done(function(res) {
            const totals   = res.data.map(r => r.total);
            const grandTotalPay = totals.reduce((a,b) => a+b, 0);

            const s = $('#filter-start').val(), e = $('#filter-end').val();
            const periodText = s && e ? ' — ' + formatDateId(s) + ' s/d ' + formatDateId(e) : '';
            $('#chart-period-label').text(periodText);
            $('#chart-value-period-label').text(periodText);
            $('#chart-doughnut-period-label').text(periodText);
            $('#chart-top-period-label').text(periodText);

            // ── Summary Cards ────────────────────────────────────────────────
            const typeTotals    = res.type_totals || {};
            const paymentTotals = res.payment_totals || {};
            const overallTotal  = res.overall_total || 0;
            const cardDefs = [
                { key: 'total',   label: 'Total Invoice', color: '#2c3e50', icon: 'fa-file-text-o',
                  val: grandTotalPay },
                { key: 'proforma', label: 'PROFORMA',     color: '#3498db', icon: 'fa-file-o',
                  val: typeTotals.proforma || 0 },
                { key: 'final',   label: 'FINAL',         color: '#2ecc71', icon: 'fa-check-circle',
                  val: typeTotals.final || 0 },
                { key: 'lunas',   label: 'Lunas',         color: '#27ae60', icon: 'fa-money',
                  val: paymentTotals.lunas || 0 },
                { key: 'sebagian', label: 'Sebagian',     color: '#f39c12', icon: 'fa-clock-o',
                  val: paymentTotals.sebagian || 0 },
                { key: 'belum',   label: 'Belum Bayar',   color: '#e74c3c', icon: 'fa-times-circle',
                  val: paymentTotals.belum || 0 },
                { key: 'sudah_final', label: 'Sudah Ditagihkan di FINAL', color: '#95a5a6', icon: 'fa-compress',
                  val: paymentTotals.sudah_final || 0 },
            ];
            const typeCards = cardDefs.filter(c => c.key === 'total' || c.key === 'proforma' || c.key === 'final');
            const statusCards = cardDefs.filter(c => c.key !== 'total' && c.key !== 'proforma' && c.key !== 'final');
            // Baris pertama: kartu nilai utama (lebih menonjol)
            let cardHtml = `
                <div class="col-md-6 col-sm-12">
                    <div class="summary-card" style="background:#27ae60;">
                        <i class="fa fa-check-circle card-icon"></i>
                        <div class="card-value" style="font-size:20px;">${formatCurrency(res.overall_paid || 0)}</div>
                        <div class="card-label">Terbayar (FINAL + Proforma Aktif)</div>
                    </div>
                </div>
                <div class="col-md-6 col-sm-12">
                    <div class="summary-card" style="background:#e74c3c;">
                        <i class="fa fa-exclamation-circle card-icon"></i>
                        <div class="card-value" style="font-size:20px;">${formatCurrency(res.overall_unpaid || 0)}</div>
                        <div class="card-label">Belum Dibayar / Piutang (FINAL + Proforma Aktif)</div>
                    </div>
                </div>`;

            cardHtml += '<div class="col-md-12 text-muted" style="font-size:11px;margin:12px 0 4px;"><i class="fa fa-tags"></i> <strong>Berdasarkan Tipe:</strong></div>';
            typeCards.forEach(c => {
                cardHtml += `
                    <div class="col-md-4 col-sm-4">
                        <div class="summary-card" style="background:${c.color};">
                            <i class="fa ${c.icon} card-icon"></i>
                            <div class="card-value">${c.val}</div>
                            <div class="card-label">${c.label}</div>
                        </div>
                    </div>`;
            });

            cardHtml += '<div class="col-md-12 text-muted" style="font-size:11px;margin:10px 0 4px;"><i class="fa fa-money"></i> <strong>Berdasarkan Status Pembayaran:</strong></div>';
            statusCards.forEach(c => {
                cardHtml += `
                    <div class="col-md-3 col-sm-6">
                        <div class="summary-card" style="background:${c.color};">
                            <i class="fa ${c.icon} card-icon"></i>
                            <div class="card-value">${c.val}</div>
                            <div class="card-label">${c.label}</div>
                        </div>
                    </div>`;
            });
            $('#summary-cards').html(cardHtml);

            // ── Stacked Bar Chart (per pembayaran) ───────────────────────────
            const payKeys   = Object.keys(paymentConfig);
            const payColors = payKeys.map(s => paymentConfig[s].color);
            const payLabels = payKeys.map(s => paymentConfig[s].label);

            if (barChart) barChart.destroy();
            barChart = new Chart(document.getElementById('chart-bar'), {
                type: 'bar',
                data: {
                    labels: monthLabels,
                    datasets: payKeys.map((s, i) => ({
                        label: payLabels[i],
                        data: res.data.map(r => r[s] || 0),
                        backgroundColor: payColors[i],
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
                        }
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.05)' } }
                    }
                }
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
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: ctx => ' ' + formatCurrency(ctx.parsed.y)
                                }
                            }
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { font: { size: 10 }, callback: function(v) { return formatCurrency(v); } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                        }
                    }
                });
            } else {
                const ctx = document.getElementById('chart-total-value').getContext('2d');
                ctx.clearRect(0, 0, ctx.canvas.width, ctx.canvas.height);
                ctx.font = '12px sans-serif';
                ctx.fillStyle = '#999';
                ctx.textAlign = 'center';
                ctx.fillText('Belum ada data nilai Invoice', ctx.canvas.width / 2, ctx.canvas.height / 2);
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
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: ctx => ' ' + formatCurrency(ctx.parsed.x)
                                }
                            }
                        },
                        scales: {
                            x: { beginAtZero: true, ticks: { font: { size: 10 }, callback: function(v) { return formatCurrency(v); } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            y: { grid: { display: false }, ticks: { font: { size: 10 } } }
                        }
                    }
                });
            } else {
                const ctx = document.getElementById('chart-top-customers').getContext('2d');
                ctx.clearRect(0, 0, ctx.canvas.width, ctx.canvas.height);
                ctx.font = '12px sans-serif';
                ctx.fillStyle = '#999';
                ctx.textAlign = 'center';
                ctx.fillText('Belum ada data', ctx.canvas.width / 2, ctx.canvas.height / 2);
            }

            // ── Doughnut Chart (per tipe) ────────────────────────────────────
            const typeKeys   = Object.keys(typeConfig);
            const typeColors = typeKeys.map(s => typeConfig[s].color);
            const typeLabels = typeKeys.map(s => typeConfig[s].label);
            const typeVals   = typeKeys.map(s => (typeTotals[s] || 0));

            if (doughnutChart) doughnutChart.destroy();
            doughnutChart = new Chart(document.getElementById('chart-doughnut'), {
                type: 'doughnut',
                data: {
                    labels: typeLabels,
                    datasets: [{ data: typeVals, backgroundColor: typeColors, borderWidth: 2 }]
                },
                options: {
                    responsive: true,
                    cutout: '60%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: ctx => ' ' + ctx.label + ': ' + ctx.parsed + ' (' +
                                    (grandTotalPay > 0 ? Math.round(ctx.parsed/grandTotalPay*100) : 0) + '%)'
                            }
                        }
                    }
                }
            });

            // Custom legend
            let legendHtml = '<div style="display:flex;flex-wrap:wrap;gap:6px;">';
            typeKeys.forEach((s,i) => {
                const val = typeVals[i];
                const pct = grandTotalPay > 0 ? Math.round(val/grandTotalPay*100) : 0;
                legendHtml += `<span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;background:#f5f5f5;padding:3px 8px;border-radius:12px;">
                    <span style="width:10px;height:10px;border-radius:50%;background:${typeColors[i]};display:inline-block;"></span>
                    ${typeLabels[i]}: <strong>${val}</strong> <span class="text-muted">(${pct}%)</span>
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
        downloadPanel(this, 'tren-invoice-per-bulan.png');
    });

    $('#btn-download-value').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'total-nilai-invoice-per-bulan.png');
    });

    $('#btn-download-doughnut').on('click', function() {
        if (!doughnutChart) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'distribusi-tipe-invoice.png');
    });

    $('#btn-download-top').on('click', function() {
        if (!$('#view-chart').is(':visible')) { alert('Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.'); return; }
        downloadPanel(this, 'top-10-customer-invoice.png');
    });

    // ── Toggle view ──────────────────────────────────────────────────────────
    $('#btn-view-list').on('click', function() {
        $(this).addClass('btn-primary active').removeClass('btn-default');
        $('#btn-view-rekap').addClass('btn-default').removeClass('btn-primary active');
        $('#btn-view-chart').addClass('btn-default').removeClass('btn-primary active');
        $('#view-list').show();
        $('#view-rekap').hide();
        $('#view-chart').hide();
    });

    $('#btn-view-rekap').on('click', function() {
        $(this).addClass('btn-primary active').removeClass('btn-default');
        $('#btn-view-list').addClass('btn-default').removeClass('btn-primary active');
        $('#btn-view-chart').addClass('btn-default').removeClass('btn-primary active');
        $('#view-list').hide();
        $('#view-rekap').show();
        $('#view-chart').hide();
        initRekap();
    });

    $('#btn-view-chart').on('click', function() {
        $(this).addClass('btn-primary active').removeClass('btn-default');
        $('#btn-view-list').addClass('btn-default').removeClass('btn-primary active');
        $('#btn-view-rekap').addClass('btn-default').removeClass('btn-primary active');
        $('#view-list').hide();
        $('#view-rekap').hide();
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
        else if ($('#view-rekap').is(':visible')) rekapTable.ajax.reload();
        else table.ajax.reload();
    });

    $('#btn-reset').on('click', function() {
        $('#filter-company').val(defaultCompanyId).trigger('change');
        $('#filter-customer').val('all').trigger('change');
        $('#filter-type').val('all');
        $('#filter-payment').val('all');
        setDefaultRange();
        $('#filter-po-number').val('');
        $('#filter-invoice-no').val('');
        if ($('#view-chart').is(':visible')) loadCharts();
        else if ($('#view-rekap').is(':visible')) rekapTable.ajax.reload();
        else table.ajax.reload();
    });

    function buildExportParams() {
        const s = $('#filter-start').val(), e = $('#filter-end').val();
        const params = new URLSearchParams();
        params.set('company_id',   $('#filter-company').val());
        params.set('customer_id',  $('#filter-customer').val() || 'all');
        params.set('type',         $('#filter-type').val());
        params.set('payment',      $('#filter-payment').val());
        params.set('po_number',    $('#filter-po-number').val());
        params.set('invoice_no',   $('#filter-invoice-no').val());
        if (s) params.set('start_date', s);
        if (e) params.set('end_date', e);
        return params;
    }

    $('#btn-export-list').on('click', function() {
        const s = $('#filter-start').val(), e = $('#filter-end').val();
        if (s && e && daysBetween(s, e) > 365) {
            alert('Rentang tanggal maksimal 1 tahun (365 hari).');
            return;
        }
        window.location.href = "{{ route('report.invoice.export-list') }}?" + buildExportParams().toString();
    });

    $('#btn-export-rekap').on('click', function() {
        const s = $('#filter-start').val(), e = $('#filter-end').val();
        if (s && e && daysBetween(s, e) > 365) {
            alert('Rentang tanggal maksimal 1 tahun (365 hari).');
            return;
        }
        window.location.href = "{{ route('report.invoice.export-excel') }}?" + buildExportParams().toString();
    });

});
</script>
@endpush