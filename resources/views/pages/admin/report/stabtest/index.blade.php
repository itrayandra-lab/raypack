@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-flask"></i> {{ $page }}</h3>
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
                                <label class="control-label" style="font-size:11px;">No. Stabtest</label>
                                <input type="text" id="filter-data-no" class="form-control input-sm" placeholder="Cari no stabtest...">
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">No. Formula</label>
                                <input type="text" id="filter-formula-no" class="form-control input-sm" placeholder="Cari no formula...">
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Overall Status</label>
                                <select id="filter-status" class="form-control input-sm">
                                    <option value="all">Semua Status</option>
                                    <option value="Stabil">Stabil</option>
                                    <option value="Stabil dg Catatan">Stabil dg Catatan</option>
                                    <option value="Selesai/Berhenti Dengan Stabil">Selesai/Berhenti Dengan Stabil</option>
                                    <option value="Tidak Stabil">Tidak Stabil</option>
                                    <option value="Proses">Proses</option>
                                    <option value="Masih Doc Aja">Masih Doc Aja</option>
                                    <option value="Tidak Lanjut">Tidak Lanjut</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Tahun (untuk grafik)</label>
                                <select id="filter-year" class="form-control input-sm">
                                    <option value="">Semua Tahun</option>
                                    <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                        <option value="<?php echo $y; ?>" <?php echo $y == date('Y') ? 'selected' : ''; ?>><?php echo $y; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row" style="margin-top:8px;">
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Dari Tanggal</label>
                                <input type="date" id="filter-start" class="form-control input-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Sampai Tanggal</label>
                                <input type="date" id="filter-end" class="form-control input-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">&nbsp;</label>
                                <button id="btn-filter" class="btn btn-primary btn-sm" style="margin-top:22px;">
                                    <i class="fa fa-search"></i> Filter
                                </button>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">&nbsp;</label>
                                <div style="margin-top:22px;">
                                    <button id="btn-reset" class="btn btn-default btn-sm">
                                        <i class="fa fa-refresh"></i> Reset
                                    </button>
                                    @can('export report stabtest')
                                        <button id="btn-export-excel" class="btn btn-success btn-sm">
                                            <i class="fa fa-file-excel-o"></i> Export
                                        </button>
                                    @endcan
                                </div>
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
                                <th>No. Stabtest</th>
                                <th>No. Formula</th>
                                <th>Nama Produk</th>
                                <th>Customer</th>
                                <th>Tgl Dev</th>
                                <th>Overall Status</th>
                                <th>Kesimpulan Akhir</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                    </table>
                </div>

                {{-- VIEW: GRAFIK --}}
                <div id="view-chart" style="display:none;">

                    {{-- Summary Cards --}}
                    <div class="row" id="summary-cards" style="margin-bottom:20px; display:flex; flex-wrap:wrap;"></div>

                    {{-- Grafik Stabtest Masuk per Bulan --}}
                    <div class="row" style="margin-bottom:20px;">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-line-chart text-primary"></i>
                                            Jumlah Stability Test Masuk per Bulan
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
                                        <i class="fa fa-info-circle"></i> <span id="chart-bar-info">Menampilkan total stability test yang masuk per bulan dalam periode yang dipilih</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Grafik Status per Tahun --}}
                    <div class="row" style="margin-bottom:20px;">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-pie-chart text-success"></i>
                                            Distribusi Status Stability Test per Tahun
                                        </h4>
                                        <button id="btn-download-doughnut" class="btn btn-success btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-year-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <div style="max-width:350px; margin:0 auto;">
                                        <canvas id="chart-doughnut" height="250"></canvas>
                                    </div>
                                    <div id="status-legend" style="margin-top:15px;"></div>
                                    <p class="text-muted text-center" style="font-size:11px; margin-top:8px;">
                                        <i class="fa fa-info-circle"></i> <span id="chart-doughnut-info">Proporsi status stability test dalam satu tahun</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Registrasi vs Belum Registrasi per Tahun --}}
                    <div class="row" style="margin-bottom:20px;">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-hourglass-half text-warning"></i>
                                            Formulasi Sudah / Belum Registrasi per Tahun
                                        </h4>
                                        <button id="btn-download-registration" class="btn btn-warning btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-registration-year-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-registration" height="100"></canvas>
                                    <div id="registration-summary" style="margin-top:15px; text-align:center; font-size:13px; font-weight:600;"></div>
                                    <p class="text-muted text-center" style="font-size:11px; margin-top:8px;">
                                        <i class="fa fa-info-circle"></i> <span id="chart-registration-info">Formulasi yang sudah stabtest: sudah registrasi (Approved Registration) atau belum, per tahun</span>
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
.report-filter-section .form-control.input-sm {
    height: 30px;
    padding: 5px 10px;
    font-size: 12px;
    border: 1px solid #d2d6de;
    border-radius: 3px;
    box-shadow: none;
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
.summary-card {
    border-radius: 8px;
    padding: 14px 16px;
    color: #fff;
    margin-bottom: 10px;
}
.summary-card .card-value { font-size: 28px; font-weight: 700; line-height: 1; }
.summary-card .card-label { font-size: 12px; opacity: .85; margin-top: 4px; }
.summary-card .card-icon  { font-size: 32px; opacity: .3; float: right; margin-top: -10px; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
$(document).ready(function() {

    const year = new Date().getFullYear();
    $('#filter-start').val(year + '-01-01');
    $('#filter-end').val(year + '-12-31');
    $('#filter-year').val(year);

    // ── DataTable ────────────────────────────────────────────────────────────
    const table = $('#report-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('report.stabtest.index') }}",
            data: d => {
                d.data_no   = $('#filter-data-no').val();
                d.formula_no = $('#filter-formula-no').val();
                d.overall_status = $('#filter-status').val();
                d.start_date = $('#filter-start').val();
                d.end_date   = $('#filter-end').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex',   name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'data_no',       name: 'data_no' },
            { data: 'formula_no',    name: 'formula_no', orderable: false },
            { data: 'product_name',  name: 'product_name', orderable: false },
            { data: 'customer_name', name: 'customer_name', orderable: false },
            { data: 'dev_date',      name: 'dev_date' },
            { data: 'overall_status', name: 'overall_status', orderable: false },
            { data: 'final_conclusion', name: 'final_conclusion' },
            { data: 'created_date',  name: 'created_at' },
        ],
        order: [[5, 'desc']],
        pageLength: 25,
        searching: false,
        language: { processing: "Memuat...", zeroRecords: "Tidak ada data", emptyTable: "Tidak ada data" }
    });

    $.fn.dataTable.ext.errMode = 'none';
    table.on('error.dt', function(e, settings, techNote, message) {
        try {
            const err = JSON.parse(message);
            if (err.error) Swal.fire('Gagal!', err.error, 'error');
        } catch(_) {}
    });

    // ── Chart instances ──────────────────────────────────────────────────────
    let barChart      = null;
    let doughnutChart = null;
    let registrationChart = null;

    const monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    function formatDateId(dateStr) {
        if (!dateStr) return '';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        const d = parseInt(parts[2], 10);
        const m = parseInt(parts[1], 10) - 1;
        return d + ' ' + monthLabels[m] + ' ' + parts[0];
    }

    const statusColors = {
        'Stabil': '#27ae60',
        'Stabil dg Catatan': '#3498db',
        'Selesai/Berhenti Dengan Stabil': '#8e44ad',
        'Tidak Stabil': '#e74c3c',
        'Proses': '#f39c12',
        'Masih Doc Aja': '#95a5a6',
        'Tidak Lanjut': '#34495e',
    };

    // ── Load Charts ──────────────────────────────────────────────────────────
    function loadCharts() {
        const baseParams = {
            data_no:     $('#filter-data-no').val(),
            formula_no:  $('#filter-formula-no').val(),
            overall_status: $('#filter-status').val(),
            start_date:  $('#filter-start').val(),
            end_date:    $('#filter-end').val(),
        };
        const year = $('#filter-year').val();

        const periodText = $('#filter-start').val() && $('#filter-end').val()
            ? ' — ' + formatDateId($('#filter-start').val()) + ' s/d ' + formatDateId($('#filter-end').val())
            : '';

        // ── 1. Bar Chart: Stabtest masuk per bulan ──
        $.get("{{ route('report.stabtest.index') }}", { ...baseParams, monthly: 1 })
            .done(function(res) {
                const totals = res.data.map(r => r.total);
                $('#chart-period-label').text(periodText);
                $('#chart-bar-info').text('Menampilkan total stability test yang masuk per bulan dalam periode yang dipilih' + periodText);

                if (barChart) barChart.destroy();
                barChart = new Chart(document.getElementById('chart-bar'), {
                    type: 'bar',
                    data: {
                        labels: monthLabels,
                        datasets: [{
                            label: 'Total Stabtest',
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
                            tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.y + ' stabtest' } },
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            x: { grid: { display: false } }
                        }
                    }
                });
            });

        // ── 2. Doughnut Chart: Status per tahun ──
        $.get("{{ route('report.stabtest.index') }}", { ...baseParams, year: year, 'status-yearly': 1 })
            .done(function(res) {
                $('#chart-year-label').text('Tahun: ' + res.year);
                $('#chart-doughnut-info').text('Proporsi status stability test tahun ' + res.year + periodText);

                if (doughnutChart) doughnutChart.destroy();
                doughnutChart = new Chart(document.getElementById('chart-doughnut'), {
                    type: 'doughnut',
                    data: {
                        labels: res.labels,
                        datasets: [{
                            data: res.data,
                            backgroundColor: res.labels.map(l => statusColors[l] || '#95a5a6'),
                            borderWidth: 2,
                        }]
                    },
                    options: {
                        responsive: true,
                        cutout: '60%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: ctx => {
                                        const pct = res.total > 0 ? Math.round(ctx.parsed / res.total * 100) : 0;
                                        return ' ' + ctx.label + ': ' + ctx.parsed + ' (' + pct + '%)';
                                    }
                                }
                            },
                        }
                    }
                });

                // Custom legend
                let legendHtml = '<div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;">';
                res.labels.forEach((l, i) => {
                    const pct = res.total > 0 ? Math.round(res.data[i] / res.total * 100) : 0;
                    const color = statusColors[l] || '#95a5a6';
                    legendHtml += `<span style="display:inline-flex;align-items:center;gap:6px;font-size:12px;background:#f5f5f5;padding:4px 10px;border-radius:16px;">
                        <span style="width:10px;height:10px;border-radius:50%;background:${color};display:inline-block;"></span>
                        ${l}: <strong>${res.data[i]}</strong> <span class="text-muted">(${pct}%)</span>
                    </span>`;
                });
                legendHtml += '</div>';
                $('#status-legend').html(legendHtml);
            });

        // ── 3. Registrasi vs Belum Registrasi per tahun ──
        $.get("{{ route('report.stabtest.index') }}", { ...baseParams, year: year, 'registration-yearly': 1 })
            .done(function(res) {
                $('#chart-registration-year-label').text('Tahun: ' + res.year);

                const registeredVal = res.registered;
                const notRegisteredVal = res.not_registered;
                const totalVal = res.total_with_stabtest;

                // Summary cards
                let cardHtml = `
                    <div style="flex:1; min-width:170px; margin:5px;">
                        <div class="summary-card" style="background:#16a085;">
                            <i class="fa fa-flask card-icon"></i>
                            <div class="card-value">${totalVal}</div>
                            <div class="card-label">Total Formula dengan Stabtest</div>
                        </div>
                    </div>
                    <div style="flex:1; min-width:170px; margin:5px;">
                        <div class="summary-card" style="background:#27ae60;">
                            <i class="fa fa-check-circle card-icon"></i>
                            <div class="card-value">${registeredVal}</div>
                            <div class="card-label">Sudah Registrasi</div>
                        </div>
                    </div>
                    <div style="flex:1; min-width:170px; margin:5px;">
                        <div class="summary-card" style="background:#e74c3c;">
                            <i class="fa fa-clock-o card-icon"></i>
                            <div class="card-value">${notRegisteredVal}</div>
                            <div class="card-label">Belum Registrasi</div>
                        </div>
                    </div>`;
                $('#summary-cards').html(cardHtml);

                $('#registration-summary').html(
                    'Total Formula: <strong>' + totalVal + '</strong> | ' +
                    'Sudah Registrasi: <strong style="color:#27ae60;">' + registeredVal + '</strong> | ' +
                    'Belum Registrasi: <strong style="color:#e74c3c;">' + notRegisteredVal + '</strong>'
                );

                if (registrationChart) registrationChart.destroy();
                registrationChart = new Chart(document.getElementById('chart-registration'), {
                    type: 'bar',
                    data: {
                        labels: ['Sudah Registrasi', 'Belum Registrasi'],
                        datasets: [{
                            label: 'Jumlah Formula',
                            data: [registeredVal, notRegisteredVal],
                            backgroundColor: ['#27ae60', '#e74c3c'],
                            borderRadius: 4,
                        }]
                    },
                    options: {
                        responsive: true,
                        layout: { padding: { top: 16 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.y + ' formula' } },
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.05)' } },
                            x: { grid: { display: false } }
                        }
                    }
                });
            });
    }

    loadCharts();

    // ── Filter events ────────────────────────────────────────────────────────
    $('#btn-filter').on('click', function() {
        table.ajax.reload();
        loadCharts();
    });

    $('#btn-reset').on('click', function() {
        $('#filter-data-no').val('');
        $('#filter-formula-no').val('');
        $('#filter-status').val('all').trigger('change');
        $('#filter-start').val(year + '-01-01');
        $('#filter-end').val(year + '-12-31');
        table.ajax.reload();
        loadCharts();
    });

    // ── View toggle ──────────────────────────────────────────────────────────
    $('#btn-view-list').on('click', function() {
        $('#btn-view-list').addClass('btn-primary active').removeClass('btn-default');
        $('#btn-view-chart').removeClass('btn-primary active').addClass('btn-default');
        $('#view-list').show();
        $('#view-chart').hide();
    });

    $('#btn-view-chart').on('click', function() {
        $('#btn-view-chart').addClass('btn-primary active').removeClass('btn-default');
        $('#btn-view-list').removeClass('btn-primary active').addClass('btn-default');
        $('#view-list').hide();
        $('#view-chart').show();
        loadCharts();
    });

    // ── Export Excel ─────────────────────────────────────────────────────────
    $('#btn-export-excel').on('click', function() {
        const params = new URLSearchParams({
            data_no: $('#filter-data-no').val(),
            formula_no: $('#filter-formula-no').val(),
            overall_status: $('#filter-status').val(),
            start_date: $('#filter-start').val(),
            end_date: $('#filter-end').val(),
        });
        window.location.href = "{{ route('report.stabtest.export-excel') }}?" + params.toString();
    });

    // ── Download chart (html2canvas) ─────────────────────────────────────────
    function downloadChart(canvasId, filename) {
        html2canvas(document.getElementById(canvasId), { backgroundColor: null }).then(function(canvas) {
            const link = document.createElement('a');
            link.download = filename + '.png';
            link.href = canvas.toDataURL();
            link.click();
        });
    }

    $('#btn-download-bar').on('click', function() { downloadChart('chart-bar', 'stabtest-masuk-per-bulan'); });
    $('#btn-download-doughnut').on('click', function() { downloadChart('chart-doughnut', 'stabtest-status-per-tahun'); });
    $('#btn-download-registration').on('click', function() { downloadChart('chart-registration', 'stabtest-registrasi-per-tahun'); });

});
</script>
@endpush
