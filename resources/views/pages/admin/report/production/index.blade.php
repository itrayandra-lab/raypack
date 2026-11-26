@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-cogs"></i> {{ $page }}</h3>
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
                                <label class="control-label" style="font-size:11px;">Produk</label>
                                <select id="filter-product" class="form-control input-sm" style="width:100%;">
                                    <option value="">Semua Produk</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Status</label>
                                <select id="filter-status" class="form-control input-sm">
                                    <option value="all">Semua Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="planned">Direncanakan</option>
                                    <option value="in_progress">Diproses</option>
                                    <option value="completed">Selesai</option>
                                    <option value="rejected">Ditolak</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Kategori</label>
                                <select id="filter-category" class="form-control input-sm">
                                    <option value="all">Semua Kategori</option>
                                    <option value="finished_goods">Finished Goods</option>
                                    <option value="sample">Sample</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Dari Tanggal</label>
                                <input type="date" id="filter-start" class="form-control input-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Sampai Tanggal</label>
                                <input type="date" id="filter-end" class="form-control input-sm">
                            </div>
                        </div>
                        <div class="row" style="margin-top:8px;">
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">No PO</label>
                                <input type="text" id="filter-po" class="form-control input-sm" placeholder="Ketik untuk mencari...">
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">No Batch</label>
                                <input type="text" id="filter-batch" class="form-control input-sm" placeholder="Ketik untuk mencari...">
                            </div>
                            <div class="col-md-8 text-right" style="padding-top:24px;">
                                <button id="btn-filter" class="btn btn-primary btn-sm">
                                    <i class="fa fa-search"></i> Filter
                                </button>
                                <button id="btn-reset" class="btn btn-default btn-sm">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                                @can('export report produksi')
                                <button id="btn-export-excel" class="btn btn-success btn-sm">
                                    <i class="fa fa-file-excel-o"></i> Export
                                </button>
                                @endcan
                                <button id="btn-print-pdf" class="btn btn-danger btn-sm">
                                    <i class="fa fa-file-pdf-o"></i> Print
                                </button>
                                <div class="btn-group" style="margin-left:5px;">
                                    <button type="button" id="btn-view-list" class="btn btn-sm btn-primary active">
                                        <i class="fa fa-list"></i> List
                                    </button>
                                    <button type="button" id="btn-view-chart" class="btn btn-sm btn-default">
                                        <i class="fa fa-bar-chart"></i> Grafik
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p class="text-muted" style="font-size:10px; margin:6px 0 0;">
                            <i class="fa fa-clock-o"></i> Rentang tanggal maksimal 3 bulan. Tanggal tidak bisa dipilih melebihi batas tersebut. Filter yang sama dipakai tabel dan grafik.
                        </p>
                    </div>
                </div>

                <div id="view-list">
                    <div class="alert alert-info" style="padding:8px 12px; margin-bottom:10px; font-size:12px;">
                        <i class="fa fa-info-circle"></i>
                        <strong>Rekap Produksi:</strong> satu baris = satu batch produksi. Data diambil dari rencana produksi (PO, produk, formula, qty, mesin, dan status terkini).
                    </div>

                    <div class="table-responsive">
                        <table id="table-produksi" class="table table-striped table-bordered" style="width:100%;">
                            <thead>
                                <tr>
                                    <th width="3%">No</th>
                                    <th>Tgl Produksi</th>
                                    <th>No Batch</th>
                                    <th>No PO</th>
                                    <th>Kategori</th>
                                    <th>Produk</th>
                                    <th>Netto</th>
                                    <th>Formula</th>
                                    <th>Qty Produksi</th>
                                    <th>Total Lot</th>
                                    <th>Mesin</th>
                                    <th>Kemasan</th>
                                    <th>Status</th>
                                    <th>ED</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>

                <div id="view-chart" style="display:none;">
                    <div id="chart-loading" class="text-center text-muted" style="padding:40px 0;">
                        <i class="fa fa-spinner fa-spin"></i> Memuat grafik...
                    </div>

                    <div class="row" id="chart-summary" style="margin-bottom:5px;"></div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h4 class="panel-title" style="font-size:13px; font-weight:600;">Distribusi Status Produksi</h4>
                                </div>
                                <div class="panel-body" style="height:250px;">
                                    <canvas id="chart-status"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h4 class="panel-title" style="font-size:13px; font-weight:600;">Komposisi Kategori</h4>
                                </div>
                                <div class="panel-body" style="height:250px;">
                                    <canvas id="chart-category"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-7">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h4 class="panel-title" style="font-size:13px; font-weight:600;">Tren Qty Produksi per Bulan</h4>
                                </div>
                                <div class="panel-body" style="height:260px;">
                                    <canvas id="chart-month"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h4 class="panel-title" style="font-size:13px; font-weight:600;">Top 8 Produk (Jumlah Batch)</h4>
                                </div>
                                <div class="panel-body" style="height:260px;">
                                    <canvas id="chart-top"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="text-muted" style="font-size:10px; margin:0;">
                        <i class="fa fa-info-circle"></i> Berat ditampilkan dalam kg, volume dalam liter. Grafik mengikuti filter yang sedang aktif.
                    </p>
                </div>

            </div>
        </div>
    </div>
</div>

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css" />
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script src="{{ asset('js/driver-report-tour.js') }}"></script>
<script>initReportTour('produksi', 'produksi_report_tour_seen');</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

<script>
$(document).ready(function () {
    $('#filter-product').select2({
        placeholder: 'Cari produk...',
        allowClear: true,
        minimumInputLength: 0,
        ajax: {
            url: '{{ route("report.produksi.search-products") }}',
            delay: 250,
            dataType: 'json',
            cache: true,
            data: function (params) { return { q: params.term || '' }; },
            processResults: function (data) { return { results: data.results || [] }; }
        },
        width: '100%'
    });

    function addMonths(dateStr, months) {
        var d = new Date(dateStr + 'T00:00:00');
        var day = d.getDate();
        d.setDate(1);
        d.setMonth(d.getMonth() + months);
        var last = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
        d.setDate(Math.min(day, last));
        return d;
    }
    function shiftDays(date, n) {
        var d = new Date(date.getTime());
        d.setDate(d.getDate() + n);
        return d;
    }
    function toInput(date) {
        var p = function (x) { return String(x).padStart(2, '0'); };
        return date.getFullYear() + '-' + p(date.getMonth() + 1) + '-' + p(date.getDate());
    }
    function enforceDateRange(clamp) {
        var s = $('#filter-start').val(), e = $('#filter-end').val();
        if (s) {
            var maxE = toInput(shiftDays(addMonths(s, 3), -1));
            $('#filter-end').attr('min', s).attr('max', maxE);
            if (clamp && e && new Date(e + 'T00:00:00') > new Date(maxE + 'T00:00:00')) $('#filter-end').val(maxE);
        } else {
            $('#filter-end').removeAttr('min');
        }
        if (e) {
            var minS = toInput(shiftDays(addMonths(e, -3), 1));
            $('#filter-start').attr('max', e).attr('min', minS);
            if (clamp && s && new Date(s + 'T00:00:00') < new Date(minS + 'T00:00:00')) $('#filter-start').val(minS);
        } else {
            $('#filter-start').removeAttr('max');
        }
    }
    $('#filter-start, #filter-end').on('change', function () { enforceDateRange(true); });
    enforceDateRange(false);

    function filterParams() {
        return {
            product_id: $('#filter-product').val() || '',
            status:     $('#filter-status').val(),
            category:   $('#filter-category').val(),
            date_from:  $('#filter-start').val(),
            date_to:    $('#filter-end').val(),
            po_number:  $('#filter-po').val(),
            batch:      $('#filter-batch').val()
        };
    }

    var table = $('#table-produksi').DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        ajax: {
            url: '{{ route("report.produksi.index") }}',
            data: function (d) { return Object.assign(d, filterParams()); }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'tanggal_disp', name: 'pi.production_date' },
            { data: 'batch_no', name: 'pi.batch_no' },
            { data: 'po_numbers', orderable: false, searchable: false },
            { data: 'category_disp', orderable: false, searchable: false },
            { data: 'product_disp', orderable: false, searchable: false },
            { data: 'netto', orderable: false, searchable: false },
            { data: 'formula_no', orderable: false, searchable: false },
            { data: 'qty_disp', name: 'qty_display' },
            { data: 'total_lot', orderable: false, searchable: false },
            { data: 'machine_name', orderable: false, searchable: false },
            { data: 'packaging_name', orderable: false, searchable: false },
            { data: 'status_disp', orderable: false, searchable: false },
            { data: 'ed_disp', orderable: false, searchable: false },
            { data: 'notes_disp', orderable: false, searchable: false }
        ],
        order: [[1, 'desc']],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data produksi",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: { first: "Pertama", last: "Terakhir", next: "Selanjutnya", previous: "Sebelumnya" }
        }
    });

    var chartStatus = null, chartCategory = null, chartMonth = null, chartTop = null;

    function fmtNumber(v, digits) {
        return Number(v || 0).toLocaleString('id-ID', {
            minimumFractionDigits: digits || 0,
            maximumFractionDigits: digits || 0
        });
    }

    function summaryCard(title, value, sub, icon, color) {
        return '<div class="col-md-2 col-sm-4 col-xs-6" style="margin-bottom:8px;">' +
            '<div class="panel panel-default" style="margin:0;">' +
                '<div class="panel-body" style="padding:10px 6px; text-align:center;">' +
                    '<i class="fa ' + icon + '" style="color:#' + color + '; font-size:18px;"></i>' +
                    '<div style="font-size:17px; font-weight:600; margin-top:3px;">' + value + '</div>' +
                    '<small class="text-muted">' + title + '</small>' +
                    (sub ? '<div style="font-size:9px; color:#999;">' + sub + '</div>' : '') +
                '</div>' +
            '</div>' +
        '</div>';
    }

    function renderSummary(s) {
        $('#chart-summary').html([
            summaryCard('Total Batch', fmtNumber(s.total_batch), 'batch produksi', 'fa-cubes', '1F4E79'),
            summaryCard('Total Produk', fmtNumber(s.total_product), 'jenis produk', 'fa-tag', '8e44ad'),
            summaryCard('Total Berat', fmtNumber(s.total_kg, 2) + ' kg', 'akumulasi qty berat', 'fa-balance-scale', '27ae60'),
            summaryCard('Total Volume', fmtNumber(s.total_l, 2) + ' L', 'akumulasi qty volume', 'fa-tint', '2980b9'),
            summaryCard('Selesai', fmtNumber(s.completed), 'batch selesai', 'fa-check-circle', '16a085'),
            summaryCard('Completion', fmtNumber(s.completion_pct, 1) + '%', 'dari total batch', 'fa-percent', 'f39c12')
        ].join(''));
    }

    function destroyCharts() {
        [chartStatus, chartCategory, chartMonth, chartTop].forEach(function (c) {
            if (c) { c.destroy(); }
        });
        chartStatus = chartCategory = chartMonth = chartTop = null;
    }

    function loadCharts(done) {
        $('#chart-loading').show();
        return $.get('{{ route("report.produksi.charts") }}', filterParams())
            .done(function (res) {
                if (typeof Chart === 'undefined') {
                    $('#chart-loading').hide();
                    Swal.fire('Gagal!', 'Chart.js tidak termuat. Muat ulang halaman.', 'error');
                    return;
                }
                destroyCharts();
                renderSummary(res.summary || {});

                var st = res.status || { labels: [], values: [], colors: [] };
                chartStatus = new Chart(document.getElementById('chart-status'), {
                    type: 'doughnut',
                    data: {
                        labels: st.labels,
                        datasets: [{ data: st.values, backgroundColor: st.colors, borderWidth: 2 }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '62%',
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 10, font: { size: 10 } } },
                            tooltip: { callbacks: { label: function (ctx) {
                                return ' ' + ctx.label + ': ' + fmtNumber(ctx.parsed) + ' batch';
                            } } }
                        }
                    }
                });

                var ct = res.category || { labels: [], values: [], colors: [] };
                chartCategory = new Chart(document.getElementById('chart-category'), {
                    type: 'doughnut',
                    data: {
                        labels: ct.labels,
                        datasets: [{ data: ct.values, backgroundColor: ct.colors, borderWidth: 2 }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '62%',
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 10, font: { size: 10 } } },
                            tooltip: { callbacks: { label: function (ctx) {
                                return ' ' + ctx.label + ': ' + fmtNumber(ctx.parsed) + ' batch';
                            } } }
                        }
                    }
                });

                var mm = res.monthly || { labels: [], kg: [], l: [] };
                chartMonth = new Chart(document.getElementById('chart-month'), {
                    type: 'bar',
                    data: {
                        labels: mm.labels,
                        datasets: [
                            { label: 'Berat (kg)', data: mm.kg, backgroundColor: '#1F4E79', borderRadius: 3 },
                            { label: 'Volume (L)', data: mm.l, backgroundColor: '#27ae60', borderRadius: 3 }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 10 } } },
                            tooltip: { callbacks: { label: function (ctx) {
                                return ' ' + ctx.dataset.label + ': ' + fmtNumber(ctx.parsed.y, 2);
                            } } }
                        },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, ticks: { font: { size: 10 } } }
                        }
                    }
                });

                var top = res.top || [];
                chartTop = new Chart(document.getElementById('chart-top'), {
                    type: 'bar',
                    data: {
                        labels: top.map(function (x) { return x.name; }),
                        datasets: [{
                            label: 'Jumlah Batch',
                            data: top.map(function (x) { return x.batches; }),
                            backgroundColor: '#f39c12',
                            borderRadius: 3
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { label: function (ctx) {
                                var r = top[ctx.dataIndex] || {};
                                return ' ' + fmtNumber(ctx.parsed.x) + ' batch • ' +
                                    fmtNumber(r.kg, 2) + ' kg / ' + fmtNumber(r.l, 2) + ' L';
                            } } }
                        },
                        scales: {
                            x: { beginAtZero: true, ticks: { precision: 0 } },
                            y: { grid: { display: false }, ticks: { font: { size: 9 } } }
                        }
                    }
                });

                $('#chart-loading').hide();
            })
            .fail(function (xhr) {
                $('#chart-loading').hide();
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal memuat grafik. Coba lagi.';
                Swal.fire('Gagal!', msg, 'error');
            })
            .always(function () {
                if (typeof done === 'function') { done(); }
            });
    }

    function showView(view, done) {
        var isChart = view === 'chart';
        $('#btn-view-list').toggleClass('active', !isChart).toggleClass('btn-primary', !isChart).toggleClass('btn-default', isChart);
        $('#btn-view-chart').toggleClass('active', isChart).toggleClass('btn-primary', isChart).toggleClass('btn-default', !isChart);
        $('#view-list').toggle(!isChart);
        $('#view-chart').toggle(isChart);
        if (isChart) {
            loadCharts(done);
        } else {
            table.ajax.reload(function () { if (done) { done(); } }, false);
        }
    }

    $('#btn-view-list').on('click', function () {
        var btn = this;
        withLoading(btn, function (done) { showView('list', done); });
    });

    $('#btn-view-chart').on('click', function () {
        var btn = this;
        withLoading(btn, function (done) { showView('chart', done); });
    });

    function withLoading(btn, task) {
        var original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';
        var done = function () {
            btn.disabled = false;
            btn.innerHTML = original;
        };
        task(done);
    }

    $('#btn-filter').on('click', function () {
        var btn = this;
        withLoading(btn, function (done) {
            if ($('#view-chart').is(':visible')) {
                loadCharts(done);
            } else {
                table.ajax.reload(function () { done(); }, false);
            }
        });
    });

    $('#btn-reset').on('click', function () {
        var btn = this;
        withLoading(btn, function (done) {
            $('#filter-product').val('').trigger('change');
            $('#filter-status').val('all');
            $('#filter-category').val('all');
            $('#filter-start, #filter-end').val('');
            $('#filter-po, #filter-batch').val('');
            enforceDateRange(false);
            if ($('#view-chart').is(':visible')) {
                loadCharts(done);
            } else {
                table.ajax.reload(function () { done(); }, false);
            }
        });
    });

    $('#btn-export-excel').on('click', function () {
        var btn = this;
        withLoading(btn, function (done) {
            var qs = $.param(filterParams());
            fetch('{{ route("report.produksi.export-excel") }}' + '?' + qs, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                }
            })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                var type = response.headers.get('Content-Type') || '';
                if (type.indexOf('spreadsheetml') === -1) throw new Error('Bukan file Excel');
                return response.blob().then(function (blob) {
                    var cd = response.headers.get('Content-Disposition') || '';
                    var m = /filename="?([^";]+)"?/i.exec(cd);
                    var filename = m ? m[1] : 'report_produksi_rekap.xlsx';
                    var url = URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
                });
            })
            .catch(function () {
                Swal.fire('Gagal!', 'Export Excel gagal. Coba lagi.', 'error');
            })
            .finally(done);
        });
    });

    $('#btn-print-pdf').on('click', function () {
        var btn = this;
        withLoading(btn, function (done) {
            var qs = $.param(filterParams());
            window.open('{{ route("report.produksi.print-pdf") }}' + '?' + qs, '_blank');
            done();
        });
    });
});
</script>
@endpush
@endsection
