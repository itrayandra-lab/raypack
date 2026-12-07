@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-cubes"></i> {{ $page }}</h3>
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

                        {{-- Kartu tab — desain same seperti halaman sample request --}}
                        <div class="status-nav-wrapper">
                            <ul class="status-nav" id="report-tabs">
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link tab-status-filter {{ $activeTab === 'rekap' ? 'active' : '' }}" data-tab="rekap">
                                        <span class="status-icon bg-gray"><i class="fa fa-cubes"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Rekap Stok Perbatch</span>
                                            <span class="status-count">{{ $tabCounts['rekap'] }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link tab-status-filter {{ $activeTab === 'pergerakan' ? 'active' : '' }}" data-tab="pergerakan">
                                        <span class="status-icon bg-warning"><i class="fa fa-exchange"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Riwayat Transaksi Stok</span>
                                            <span class="status-count">{{ $tabCounts['pergerakan'] }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link tab-status-filter {{ $activeTab === 'opname' ? 'active' : '' }}" data-tab="opname">
                                        <span class="status-icon bg-success"><i class="fa fa-clipboard"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Opname</span>
                                            <span class="status-count">{{ $tabCounts['opname'] }}</span>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div class="row">
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Nama Item</label>
                                <select id="filter-item" class="form-control input-sm" style="width:100%;">
                                    <option value="">Semua Item</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Supplier</label>
                                <select id="filter-supplier" class="form-control input-sm" style="width:100%;">
                                    <option value="">Semua Supplier</option>
                                    @foreach ($suppliers as $s)
                                        <option value="{{ $s['id'] }}">{{ $s['name'] }}</option>
                                    @endforeach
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
                            <div class="col-md-2" id="filter-movement-field" style="{{ $activeTab === 'pergerakan' ? '' : 'display:none;' }}">
                                <label class="control-label" style="font-size:11px;">Jenis Movement</label>
                                <select id="filter-movement" class="form-control input-sm">
                                    <option value="all">Semua Jenis</option>
                                    @foreach ($movementTypes as $mt)
                                        <option value="{{ $mt }}">{{ $mt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2" id="filter-show-empty-field" style="{{ $activeTab === 'pergerakan' ? 'display:none;' : '' }}">
                                <label class="control-label" style="font-size:11px; display:block;">&nbsp;</label>
                                <label style="font-size:12px; font-weight:normal; padding-top:6px;">
                                    <input type="checkbox" id="filter-show-empty"> Tampilkan stok habis
                                </label>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Urutan</label>
                                <select id="filter-sort" class="form-control input-sm">
                                    @foreach ($sortOptions as $value => $label)
                                        <option value="{{ $value }}" {{ $value === 'date_desc' ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 text-right" style="padding-top:24px;">
                                @can('export report wh-ing')
                                <button id="btn-export-excel" class="btn btn-success btn-sm">
                                    <i class="fa fa-file-excel-o"></i> Export
                                </button>
                                @endcan
                                <button id="btn-print-pdf" class="btn btn-danger btn-sm">
                                    <i class="fa fa-file-pdf-o"></i> Print
                                </button>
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
                        <p class="text-muted" style="font-size:10px; margin:6px 0 0;">
                            <i class="fa fa-clock-o"></i> Filter menyesuaikan tab yang aktif dan langsung diterapkan saat mengubah input. Stok dengan qty 0 disembunyikan; centang <strong>Tampilkan stok habis</strong> untuk memunculkannya. Dari Tanggal bebas dipilih; Sampai Tanggal maksimal 3 bulan setelah tanggal awal dan tidak melebihi hari ini ({{ now()->format('d/m/Y') }}).
                        </p>
                    </div>
                </div>

                {{-- VIEW: LIST --}}
                <div id="view-list">

                    {{-- Tab Rekap --}}
                    <div class="tab-panel" data-tabpanel="rekap">
                        <div class="alert alert-info" style="padding:8px 12px; margin-bottom:10px; font-size:12px;">
                            <i class="fa fa-info-circle"></i>
                            <strong>Rekap Stok Perbatch:</strong> Daftar batch stok bahan baku di Gudang BB. Qty Tersedia dihitung sebagai saldo per <strong>Sampai Tanggal</strong> yang dipilih.
                        </div>
                        <table id="table-rekap" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th width="3%">No</th>
                                    <th>Batch Number</th>
                                    <th>Nama Item</th>
                                    <th>Supplier</th>
                                    <th>Satuan</th>
                                    <th>Qty Total</th>
                                    <th>Qty Tersedia</th>
                                    <th>Qty Reserved</th>
                                    <th>Status QC</th>
                                    <th>Tgl Masuk</th>
                                    <th>Tgl Exp</th>
                                </tr>
                            </thead>
                        </table>
                        @include('pages.admin.report.bahan_baku._item_summary_table')
                    </div>

                    {{-- Tab Pergerakan --}}
                    <div class="tab-panel" data-tabpanel="pergerakan" style="display:none;">
                        <div class="alert alert-info" style="padding:8px 12px; margin-bottom:10px; font-size:12px;">
                            <i class="fa fa-info-circle"></i>
                            <strong>Riwayat Transaksi Stok:</strong> Riwayat seluruh transaksi stok (Masuk, Keluar, Sampling, Reject, Stok Awal) per batch dalam rentang tanggal terpilih.
                        </div>
                        <table id="table-pergerakan" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th width="3%">No</th>
                                    <th>Tanggal</th>
                                    <th>Batch Number</th>
                                    <th>Nama Item</th>
                                    <th>Jenis</th>
                                    <th>Qty Perubahan</th>
                                    <th>No. Referensi</th>
                                    <th>Catatan</th>
                                    <th>Operator</th>
                                </tr>
                            </thead>
                        </table>
                        @include('pages.admin.report.bahan_baku._movement_summary_table')
                    </div>

                    {{-- Tab Opname per Batch --}}
                    <div class="tab-panel" data-tabpanel="opname" style="display:none;">
                        <div class="alert alert-info" style="padding:8px 12px; margin-bottom:10px; font-size:12px;">
                            <i class="fa fa-info-circle"></i>
                            <strong>Opname (per Batch):</strong> Daftar batch yang memiliki transaksi <strong>Keluar</strong> pada rentang <strong>Dari Tanggal</strong> s.d. <strong>Sampai Tanggal</strong> yang dipilih. Batch dengan stok 0 disembunyikan secara default; centang <strong>Tampilkan stok habis</strong> untuk memunculkannya. Stok dihitung sebagai saldo per <strong>Sampai Tanggal</strong> dan ditampilkan dalam satuan terkecil batch (gr/ml), sama seperti halaman Gudang BB — kolom <em>Stok Real (SO)</em> dan <em>Selisih</em> sengaja dikosongkan untuk diisi manual (cetak-friendly).
                        </div>
                        <table id="table-opname" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th width="3%">No</th>
                                    <th>Batch</th>
                                    <th>Nama Dagang</th>
                                    <th>Supplier</th>
                                    <th>Stok</th>
                                    <th>Stok Real (SO)</th>
                                    <th>Selisih</th>
                                    <th>ED</th>
                                </tr>
                            </thead>
                        </table>
                        @include('pages.admin.report.bahan_baku._item_summary_table', ['showTotalQty' => false])
                    </div>

                </div>

                {{-- VIEW: GRAFIK --}}
                <div id="view-chart" style="display:none;">
                    <div class="row" id="summary-cards" style="margin-bottom:20px;"></div>

                    <!-- Filter tahun untuk grafik -->
                    <div class="row" style="margin-bottom:15px;">
                        <div class="col-md-3">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="font-size:12px; font-weight:600;">Tahun Grafik:</label>
                                <select id="filter-chart-year" class="form-control input-sm" style="max-width:120px;"></select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:13px; font-weight:600; margin:0;">
                                            <i class="fa fa-arrow-circle-down text-success"></i> Gudang Bahan Baku – Masuk per Bulan
                                        </h4>
                                        <button id="btn-download-masuk" class="btn btn-success btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-masuk-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body" style="text-align:center;">
                                    <canvas id="chart-masuk" height="160"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:13px; font-weight:600; margin:0;">
                                            <i class="fa fa-arrow-circle-up text-danger"></i> Gudang Bahan Baku – Keluar per Bulan
                                        </h4>
                                        <button id="btn-download-keluar" class="btn btn-danger btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-keluar-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body" style="text-align:center;">
                                    <canvas id="chart-keluar" height="160"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row" style="margin-top:15px;">
                        <div class="col-md-6">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:13px; font-weight:600; margin:0;">
                                            <i class="fa fa-arrow-circle-down text-success"></i> Gudang Bahan Baku – Masuk (kg) per Bulan
                                        </h4>
                                        <button id="btn-download-masuk-kg" class="btn btn-success btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-masuk-kg-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body" style="text-align:center;">
                                    <canvas id="chart-masuk-kg" height="160"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:13px; font-weight:600; margin:0;">
                                            <i class="fa fa-arrow-circle-up text-danger"></i> Gudang Bahan Baku – Keluar (kg) per Bulan
                                        </h4>
                                        <button id="btn-download-keluar-kg" class="btn btn-danger btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-keluar-kg-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body" style="text-align:center;">
                                    <canvas id="chart-keluar-kg" height="160"></canvas>
                                </div>
                            </div>
                    </div>
                </div>

                    <div class="row" style="margin-top:15px;">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:13px; font-weight:600; margin:0;">
                                            <i class="fa fa-fire text-warning"></i> Bahan Baku Paling Banyak Keluar per Tahun
                                        </h4>
                                        <button id="btn-download-fast-moving" class="btn btn-warning btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-fast-moving-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body" style="text-align:center;">
                                    <canvas id="chart-fast-moving" height="200"></canvas>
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
    .summary-card .card-icon { position: absolute; top: 12px; right: 16px; font-size: 28px; opacity: 0.3; }
    .summary-card .card-value { font-size: 26px; font-weight: 700; line-height: 1.1; }
    .summary-card .card-label { font-size: 12px; opacity: 0.85; margin-top: 2px; }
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

    /* Kartu tab (desain sample request) */
    .status-nav-wrapper { overflow-x: auto; padding-bottom: 10px; margin-bottom: 12px; }
    .status-nav-wrapper::-webkit-scrollbar { display: none; }
    .status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 12px; min-width: max-content; }
    .status-item { flex: 1; }
    .status-link {
        display: flex; align-items: center; padding: 10px 15px;
        background: #fff; border: 1px solid #e0e0e0; border-radius: 8px;
        text-decoration: none !important; transition: all 0.2s ease-in-out;
    }
    .status-link:hover { background: #fcfcfc; border-color: #ccc; }
    .status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
    .status-icon {
        width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center;
        justify-content: center; margin-right: 12px; color: #fff; font-size: 14px;
    }
    .bg-gray { background-color: #808b96; }
    .bg-info { background-color: #3498db; }
    .bg-warning { background-color: #f39c12; }
    .bg-success { background-color: #27ae60; }
    .status-info { display: flex; flex-direction: column; }
    .status-label {
        font-size: 11px; color: #888; font-weight: 600; text-transform: uppercase;
        line-height: 1; margin-bottom: 4px;
    }
    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
    .status-link.active .status-label { color: #337ab7; }
</style>
@endpush

@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css" />
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script src="{{ asset('js/driver-report-tour.js') }}"></script>
<script>initReportTour('bahan-baku', 'bahan_baku_report_tour_seen');</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>
<script>Chart.register(ChartDataLabels);</script>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(document).ready(function() {

    const activeTab = '{{ $activeTab }}';

    $('#filter-item').select2({
        placeholder: 'Ketik untuk mencari...',
        allowClear: true,
        minimumInputLength: 0,
        ajax: {
            url: '{{ route("report.bahan-baku.search-items") }}',
            delay: 250,
            dataType: 'json',
            cache: true,
            data: function(params) { return { q: params.term || '' }; },
            processResults: function(data) { return { results: data.results || [] }; }
        }
    });

    $('#filter-supplier').select2({
        placeholder: 'Ketik untuk mencari...',
        allowClear: true,
        minimumInputLength: 0
    });

    // Dari Tanggal bebas dipilih; Sampai Tanggal dibatasi maksimal 3 bulan dari tanggal awal.
    const today = new Date();
    const pad2 = x => String(x).padStart(2, '0');
    const toInput = d => d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());

    function addMonths(date, months) {
        const d = new Date(date.getTime());
        const day = d.getDate();
        d.setDate(1);
        d.setMonth(d.getMonth() + months);
        const last = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
        d.setDate(Math.min(day, last));
        return d;
    }
    function shiftDays(date, n) {
        const d = new Date(date.getTime());
        d.setDate(d.getDate() + n);
        return d;
    }
    function endMaxFor(startStr) {
        if (!startStr) return toInput(today);
        const start = new Date(startStr + 'T00:00:00');
        const limit = shiftDays(addMonths(start, 3), -1);
        return toInput(new Date(Math.min(limit.getTime(), today.getTime())));
    }

    const defaultStart = toInput(new Date(today.getFullYear(), 0, 1));
    const defaultEnd   = toInput(new Date(today.getFullYear(), 11, 31));
    $('#filter-start').attr('max', toInput(today)).val(defaultStart);
    $('#filter-end').attr('max', toInput(today)).val(defaultEnd);
    refreshEndBounds();

    function refreshEndBounds() {
        const s = $('#filter-start').val();
        const end = $('#filter-end');
        const maxEnd = endMaxFor(s);
        if (s) end.attr('min', s);
        else end.removeAttr('min');
        end.attr('max', maxEnd);

        let current = end.val();
        if (!current) return;
        if (s && current < s) current = s;
        if (current > maxEnd) current = maxEnd;
        end.val(current);
    }
    refreshEndBounds();
    $('#filter-start').on('change', refreshEndBounds);

    function isInvalidDateRange(s, e) {
        if (!s || !e) return null;
        if (s > e) return 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.';
        if (e > toInput(today)) return 'Tanggal akhir maksimal ' + toInput(today) + '.';
        if (e > endMaxFor(s)) return 'Rentang tanggal maksimal 3 bulan.';
        return null;
    }

    function filterParams() {
        const params = {
            item_id:       $('#filter-item').val() || '',
            supplier_id:   $('#filter-supplier').val() || '',
            movement_type: $('#filter-movement').val(),
            date_from:     $('#filter-start').val(),
            date_to:       $('#filter-end').val(),
            filter_sort:   $('#filter-sort').val() || 'date_desc',
            show_empty:    $('#filter-show-empty').is(':checked') ? 1 : 0
        };
        console.log('[filterParams] Sending:', params);
        return params;
    }

    function updateTabCounts(counts) {
        if (!counts) return;
        Object.keys(counts).forEach(function(tab) {
            $('.tab-status-filter[data-tab="' + tab + '"] .status-count').text(counts[tab]);
        });
    }

    function updateItemSummary(summary) {
        const tables = $('.item-summary-table');
        if (!summary) {
            tables.hide();
            return;
        }
        tables.each(function() {
            const table = $(this);
            table.find('[data-summary="name"]').text(summary.item_name ?? '');
            table.find('[data-summary="qty"]').text(summary.qty_available ?? '');
            table.find('[data-summary="total"]').text(summary.qty_total ?? '');
            table.find('[data-summary="uom"]').text(summary.uom ?? '');
            table.find('[data-summary="batches"]').text(summary.batches ?? 0);
            table.show();
        });
    }

    function updateMovementSummary(summary) {
        const tables = $('.movement-summary-table');
        if (!summary) {
            tables.hide();
            return;
        }
        tables.each(function() {
            const table = $(this);
            table.find('caption').text('Ringkasan per Jenis Movement — ' + (summary.item_name ?? ''));
            const tbody = table.find('tbody').empty();
            (summary.rows || []).forEach(function(row) {
                const tr = $('<tr>');
                $('<td>').text(row.type ?? '-').appendTo(tr);
                $('<td>').addClass('text-right').text(row.count ?? 0).appendTo(tr);
                $('<td>').addClass('text-right').text(row.qty ?? '').appendTo(tr);
                $('<td>').text(summary.uom ?? '').appendTo(tr);
                tbody.append(tr);
            });
            table.show();
        });
    }

    // ── DataTable: Rekap (server-side) ────────────────────────────────────────
    const tableRekap = $('#table-rekap').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        ajax: {
            url: "{{ route('report.bahan-baku.index') }}",
            data: d => Object.assign(d, filterParams(), { tab: 'rekap' })
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'batch_number', name: 'batch_number' },
            { data: 'item_name', name: 'item_name', orderable: false, searchable: false },
            { data: 'supplier_name', name: 'supplier_name', orderable: false, searchable: false },
            { data: 'uom_name', name: 'uom_name', orderable: false, searchable: false },
            { data: 'qty_total_disp', name: 'qty_total', orderable: true },
            { data: 'qty_available_disp', name: 'qty_available', orderable: true },
            { data: 'qty_reserved_disp', name: 'qty_reserved', orderable: true },
            { data: 'status_badge', name: 'status_qc', orderable: false, searchable: false },
            { data: 'date_in_disp', name: 'date_in', orderable: true },
            { data: 'expiry_disp', name: 'expiry_date', orderable: true },
        ],
        // Urutan diatur server-side lewat filter Urutan; kosongkan order default DataTables.
        order: [],
        pageLength: 25,
        drawCallback: function(settings) {
            if (!settings.json) return;
            updateTabCounts(settings.json.tabCounts);
            updateItemSummary(settings.json.itemSummary);
        },
        language: { processing: "Memuat...", zeroRecords: "Tidak ada data", emptyTable: "Tidak ada data" }
    });

    // ── DataTable: Pergerakan (server-side) ───────────────────────────────────
    const tablePergerakan = $('#table-pergerakan').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        ajax: {
            url: "{{ route('report.bahan-baku.index') }}",
            data: d => Object.assign(d, filterParams(), { tab: 'pergerakan' })
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'tanggal', name: 'transaction_date', orderable: true },
            { data: 'batch_number', name: 'batch_number', orderable: true },
            { data: 'item_name', name: 'item_name', orderable: false, searchable: false },
            { data: 'movement_badge', name: 'movement_type', orderable: false, searchable: false },
            { data: 'qty_change_disp', name: 'qty_change', orderable: true },
            { data: 'reference_no', name: 'reference_no', orderable: false, searchable: false },
            { data: 'notes', name: 'notes', orderable: false, searchable: false },
            { data: 'operator', name: 'created_by', orderable: false, searchable: false },
        ],
        // Urutan diatur server-side lewat filter Urutan; kosongkan order default DataTables.
        order: [],
        pageLength: 25,
        drawCallback: function(settings) {
            if (!settings.json) return;
            updateTabCounts(settings.json.tabCounts);
            updateMovementSummary(settings.json.movementSummary);
        },
        language: { processing: "Memuat...", zeroRecords: "Tidak ada data", emptyTable: "Tidak ada data" }
    });

    // ── DataTable: Opname per Batch (server-side) ─────────────────────────────
    const tableOpname = $('#table-opname').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        ajax: {
            url: "{{ route('report.bahan-baku.index') }}",
            data: d => Object.assign(d, filterParams(), { tab: 'opname' })
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'batch_number', name: 'batch_number', orderable: true },
            { data: 'item_name', name: 'item_name', orderable: false, searchable: false },
            { data: 'supplier_name', name: 'supplier_name', orderable: false, searchable: false },
            { data: 'stok_disp', name: 'qty_available', orderable: true },
            { data: 'stok_real', name: 'stok_real', orderable: false, searchable: false },
            { data: 'selisih', name: 'selisih', orderable: false, searchable: false },
            { data: 'ed_disp', name: 'expiry_date', orderable: true },
        ],
        // Urutan diatur server-side lewat filter Urutan; kosongkan order default DataTables.
        order: [],
        pageLength: 25,
        drawCallback: function(settings) {
            if (!settings.json) return;
            updateTabCounts(settings.json.tabCounts);
            updateItemSummary(settings.json.itemSummary);
        },
        language: { processing: "Memuat...", zeroRecords: "Tidak ada data", emptyTable: "Tidak ada data" }
    });

    $.fn.dataTable.ext.errMode = 'none';
    tableRekap.on('error.dt', handleDtError);
    tablePergerakan.on('error.dt', handleDtError);
    tableOpname.on('error.dt', handleDtError);

    function handleDtError(e, settings, techNote, message) {
        try {
            const err = JSON.parse(message);
            if (err.error) Swal.fire('Gagal!', err.error, 'error');
        } catch(_) {}
    }

    // ── Tab switching ─────────────────────────────────────────────────────────
    // Jenis Movement hanya dipakai tab Riwayat Transaksi Stok.
    function syncFilterFields(tab) {
        const showMovement = tab === 'pergerakan';
        $('#filter-movement-field').toggle(showMovement);
        $('#filter-show-empty-field').toggle(!showMovement);
        if (!showMovement && $('#filter-movement').val() !== 'all') {
            $('#filter-movement').val('all');
        }
    }

    function showTab(tab) {
        syncFilterFields(tab);
        $('.tab-status-filter').removeClass('active');
        $('.tab-status-filter[data-tab="' + tab + '"]').addClass('active');
        $('.tab-panel').hide();
        $('.tab-panel[data-tabpanel="' + tab + '"]').show();

        // Lepas memori chart saat pindah ke tampilan List agar tidak lemot.
        if (tab !== 'chart' && !$('#view-chart').is(':visible')) {
            destroyCharts();
        }

        if ($('#view-list').is(':visible')) {
            if (tab === 'rekap') tableRekap.ajax.reload();
            if (tab === 'pergerakan') tablePergerakan.ajax.reload();
            if (tab === 'opname') tableOpname.ajax.reload();
        }
    }

    function destroyCharts() {
        if (chartMasuk) { chartMasuk.destroy(); chartMasuk = null; }
        if (chartKeluar) { chartKeluar.destroy(); chartKeluar = null; }
        if (chartMasukKg) { chartMasukKg.destroy(); chartMasukKg = null; }
        if (chartKeluarKg) { chartKeluarKg.destroy(); chartKeluarKg = null; }
    }

    $('.tab-status-filter').on('click', function() { showTab($(this).data('tab')); });

    // ── Toggle List / Grafik ──────────────────────────────────────────────────
    $('#btn-view-list').on('click', function() {
        $(this).addClass('btn-primary active').removeClass('btn-default');
        $('#btn-view-chart').addClass('btn-default').removeClass('btn-primary active');
        $('#view-list').show();
        $('#view-chart').hide();
        const tab = $('.tab-status-filter.active').data('tab');
        if (tab === 'rekap') tableRekap.ajax.reload();
        if (tab === 'pergerakan') tablePergerakan.ajax.reload();
        if (tab === 'opname') tableOpname.ajax.reload();
    });

    $('#btn-view-chart').on('click', function() {
        $(this).addClass('btn-primary active').removeClass('btn-default');
        $('#btn-view-list').addClass('btn-default').removeClass('btn-primary active');
        $('#view-list').hide();
        $('#view-chart').show();
        loadCharts();
    });

    // ── Filter otomatis ───────────────────────────────────────────────────────
    function applyFilter() {
        const rangeError = isInvalidDateRange($('#filter-start').val(), $('#filter-end').val());
        if (rangeError) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: rangeError });
            return;
        }
        if ($('#view-chart').is(':visible')) loadCharts();
        else {
            const tab = $('.tab-status-filter.active').data('tab');
            if (tab === 'rekap') tableRekap.ajax.reload();
            if (tab === 'pergerakan') tablePergerakan.ajax.reload();
            if (tab === 'opname') tableOpname.ajax.reload();
        }
    }

    $('#filter-item, #filter-supplier, #filter-movement, #filter-show-empty, #filter-sort, #filter-start, #filter-end')
        .on('change', applyFilter);

    $('#filter-chart-year').on('change', function() {
        if ($('#view-chart').is(':visible')) loadCharts();
    });

    // ── Export ────────────────────────────────────────────────────────────────
    function resetExportButton() {
        $('#btn-export-excel').prop('disabled', false)
            .html('<i class="fa fa-file-excel-o"></i> Export');
    }

    $('#btn-export-excel').on('click', function() {
        const tab = $('.tab-status-filter.active').data('tab');
        const rangeError = isInvalidDateRange($('#filter-start').val(), $('#filter-end').val());
        if (rangeError) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: rangeError });
            return;
        }
        const params = new URLSearchParams();
        Object.entries(filterParams()).forEach(([k, v]) => { if (v) params.set(k, v); });
        params.set('tab', tab);

        $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Exporting...');
        window.addEventListener('focus', resetExportButton, { once: true });
        setTimeout(resetExportButton, 10000);
        window.location.href = "{{ route('report.bahan-baku.export-excel') }}?" + params.toString();
    });

    // ── Print PDF ────────────────────────────────────────────────────────────
    function resetPrintButton() {
        $('#btn-print-pdf').prop('disabled', false)
            .html('<i class="fa fa-file-pdf-o"></i> Print');
    }

    $('#btn-print-pdf').on('click', function() {
        const tab = $('.tab-status-filter.active').data('tab');
        const rangeError = isInvalidDateRange($('#filter-start').val(), $('#filter-end').val());
        if (rangeError) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: rangeError });
            return;
        }
        const params = new URLSearchParams();
        Object.entries(filterParams()).forEach(([k, v]) => { if (v) params.set(k, v); });
        params.set('tab', tab);

        $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');
        window.addEventListener('focus', resetPrintButton, { once: true });
        setTimeout(resetPrintButton, 10000);
        // PDF dibuka di tab baru, halaman report tetap di tempatnya.
        window.open("{{ route('report.bahan-baku.print-pdf') }}?" + params.toString(), '_blank');
    });

    // ── Charts ────────────────────────────────────────────────────────────────
    let chartMasuk = null, chartKeluar = null;
    let chartMasukKg = null, chartKeluarKg = null;
    let chartFastMoving = null;
    let currentChartYear = new Date().getFullYear();

    function formatDateId(dateStr) {
        if (!dateStr) return '';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        const d = parseInt(parts[2], 10);
        const m = parseInt(parts[1], 10) - 1;
        return d + ' ' + months[m] + ' ' + parts[0];
    }

    function formatQty(v) {
        const n = parseFloat(v);
        if (isNaN(n)) return v;
        return n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
    }

    /**
     * Handler klik batang chart: filter data berdasarkan bulan yang diklik
     * @param {string} type 'masuk' | 'keluar' | 'masuk-kg' | 'keluar-kg'
     */
    function showChartDetail(type) {
        return function (event, elements, chart) {
            if (!elements || !elements.length) return;

            const index = elements[0].index;
            const year = currentChartYear;
            const movement = (type === 'masuk' || type === 'masuk-kg') ? 'Masuk' : 'Keluar';

            // Chart masuk/keluar per bulan: filter berdasarkan rentang tanggal bulan
            const month = index + 1;

            // Rentang tanggal bulan yang diklik
            let start = year + '-' + String(month).padStart(2, '0') + '-01';
            const lastDay = new Date(year, month, 0).getDate();
            let end = year + '-' + String(month).padStart(2, '0') + '-' + String(lastDay).padStart(2, '0');

            // Batasi tanggal: jika bulan/tahun chart melebihi hari ini, gunakan batas maksimal
            const currentDate = new Date();
            const currentYear = currentDate.getFullYear();
            const currentMonth = currentDate.getMonth() + 1;
            const todayStr = currentYear + '-' + 
                           String(currentMonth).padStart(2, '0') + '-' + 
                           String(currentDate.getDate()).padStart(2, '0');
            
            // Jika tahun chart > tahun sekarang, set ke bulan sekarang di tahun sekarang
            if (year > currentYear || (year === currentYear && month > currentMonth)) {
                start = currentYear + '-' + String(currentMonth).padStart(2, '0') + '-01';
                end = todayStr;
            } 
            // Jika tahun dan bulan sama dengan sekarang, batasi tanggal akhir ke hari ini
            else if (year === currentYear && month === currentMonth) {
                end = todayStr;
            }

            const monthName = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][month - 1] || '';

            // Loading saat memproses pindah ke list
            Swal.fire({
                title: 'Memproses...',
                html: 'Memfilter data <b>' + movement + '</b> bulan <b>' + monthName + ' ' + year + '</b>.<br><br>Mohon tunggu.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                allowEnterKey: false,
                showConfirmButton: false,
                didOpen: () => Swal.showLoading()
            });

            setTimeout(function () {
                // ─── PENTING: Lepas event listener change dulu supaya tidak trigger reload berulang ───
                const $filters = $('#filter-item, #filter-supplier, #filter-movement, #filter-show-empty, #filter-sort, #filter-start, #filter-end');
                $filters.off('change', applyFilter);

                // Set semua filter tanpa trigger event
                $('#filter-start').val(start);
                $('#filter-end').val(end);
                $('#filter-movement').val(movement);

                console.log('[Chart Monthly] Filter set:', {
                    date_from: start,
                    date_to: end,
                    movement: movement,
                    month: monthName,
                    chart_year: year,
                    chart_month: month,
                    current_year: currentYear,
                    current_month: currentMonth
                });

                // Pasang kembali event listener
                $filters.on('change', applyFilter);

                // Pindah ke tampilan List (bukan Grafik)
                if ($('#view-chart').is(':visible')) {
                    $('#btn-view-list').addClass('btn-primary active').removeClass('btn-default');
                    $('#btn-view-chart').addClass('btn-default').removeClass('btn-primary active');
                    $('#view-list').show();
                    $('#view-chart').hide();
                }

                // Update UI tab (tanpa reload otomatis)
                syncFilterFields('pergerakan');
                $('.tab-status-filter').removeClass('active');
                $('.tab-status-filter[data-tab="pergerakan"]').addClass('active');
                $('.tab-panel').hide();
                $('.tab-panel[data-tabpanel="pergerakan"]').show();

                // Delay untuk memastikan DOM ter-update, baru reload tabel dengan filter baru
                setTimeout(function() {
                    tablePergerakan.ajax.reload(function() {
                        Swal.close();

                        Swal.fire({
                            icon: 'success',
                            title: 'Terfilter!',
                            html: 'Data ditampilkan untuk:<br><b>' + movement + '</b> - ' + start + ' s/d ' + end,
                            showConfirmButton: true,
                            confirmButtonText: 'OK'
                        });
                    });
                }, 100);
            }, 600);
        };
    }

    function loadCharts() {
        // Grafik selalu menampilkan 1 tahun penuh (Jan–Des), lewati filter tanggal.
        const chartParams = Object.assign({}, filterParams());
        delete chartParams.date_from;
        delete chartParams.date_to;
        chartParams.year = $('#filter-chart-year').val() || '';

        // 1. Summary cards + tab counts + item summary + movement summary (ringan)
        $.get("{{ route('report.bahan-baku.charts') }}", chartParams)
            .done(function(res) {
                updateTabCounts(res.tab_counts);
                updateItemSummary(res.item_summary);
                updateMovementSummary(res.movement_summary);

                // Populate dropdown tahun
                const $yearSel = $('#filter-chart-year');
                $yearSel.empty();
                (res.years || []).forEach(function(y) {
                    $yearSel.append($('<option>', { value: y, text: y }));
                });
                if (res.selected_year) {
                    $yearSel.val(res.selected_year);
                }
                currentChartYear = res.selected_year || new Date().getFullYear();

                const periodText = ' — Tahun ' + (res.selected_year || new Date().getFullYear());
                $('#chart-masuk-period-label').text(periodText);
                $('#chart-keluar-period-label').text(periodText);
                $('#chart-masuk-kg-period-label').text(periodText);
                $('#chart-keluar-kg-period-label').text(periodText);
                $('#chart-fast-moving-period-label').text(periodText);

                // Summary cards
                const cards = [
                    { label: 'Total Batch',  val: res.summary.total_batch,   color: '#2c3e50', icon: 'fa-cubes' },
                    { label: 'Total Item',   val: res.summary.total_item,    color: '#2980b9', icon: 'fa-tag' },
                    { label: 'Qty Tersedia', val: formatQty(res.summary.qty_available), color: '#27ae60', icon: 'fa-database' },
                    { label: 'Exp ≤ 30 hari',val: res.summary.expiring,      color: '#e67e22', icon: 'fa-clock-o' },
                ];
                let cardHtml = '';
                cards.forEach(c => {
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
            })
            .fail(function(xhr) {
                if (xhr.status === 422 && xhr.responseJSON?.error) Swal.fire('Gagal!', xhr.responseJSON.error, 'error');
            });

        // 2. Movement charts (masuk/keluar count + kg per bulan) — endpoint terpisah agar tidak berat
        $.get("{{ route('report.bahan-baku.charts-movement') }}", chartParams)
            .done(function(res) {
                renderMovementCharts(res);
            })
            .fail(function(xhr) {
                console.error('Charts movement endpoint failed:', xhr.status);
            });

        // 3. Fast moving chart — endpoint terpisah agar tidak berat
        $.get("{{ route('report.bahan-baku.charts-fast-moving') }}", chartParams)
            .done(function(res) {
                renderFastMovingCharts(res);
            })
            .fail(function(xhr) {
                console.error('Charts fast-moving endpoint failed:', xhr.status);
            });
    }

    function renderMovementCharts(res) {
        const monthsId = res.months_id || [];
        const chartCommonOptions = {
            responsive: true,
            animation: false,
            layout: {
                padding: { bottom: 35, top: 10, left: 40, right: 20 }
            },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ' ' + ctx.label + ': ' + ctx.parsed.y + ' item' } },
                datalabels: {
                    display: function(context) {
                        if (!context || !context.parsed) return false;
                        return context.parsed.y > 0;
                    },
                    align: 'end',
                    anchor: 'end',
                    color: '#222',
                    font: { weight: 'bold', size: 9 },
                    formatter: function (value) { return value > 0 ? value : ''; }
                }
            },
            scales: {
                y: { beginAtZero: true, maxTicksLimit: 5, ticks: { stepSize: 1, font: { size: 9 } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                x: { ticks: { font: { size: 9 } }, grid: { display: false } }
            }
        };

        // Chart: Masuk per bulan
        if (chartMasuk) chartMasuk.destroy();
        const masukData = res.masuk_monthly || [];
        chartMasuk = new Chart(document.getElementById('chart-masuk'), {
            type: 'bar',
            data: {
                labels: monthsId,
                datasets: [{
                    label: 'Masuk',
                    data: masukData,
                    backgroundColor: 'rgba(39,174,96,0.7)',
                    borderColor: '#27ae60',
                    borderWidth: 1
                }]
            },
            options: Object.assign(JSON.parse(JSON.stringify(chartCommonOptions)), {
                plugins: Object.assign({}, chartCommonOptions.plugins, {
                    datalabels: Object.assign({}, chartCommonOptions.plugins.datalabels, {
                        color: '#27ae60'
                    })
                }),
                onClick: showChartDetail('masuk')
            })
        });

        // Chart: Keluar per bulan
        if (chartKeluar) chartKeluar.destroy();
        const keluarData = res.keluar_monthly || [];
        chartKeluar = new Chart(document.getElementById('chart-keluar'), {
            type: 'bar',
            data: {
                labels: monthsId,
                datasets: [{
                    label: 'Keluar',
                    data: keluarData,
                    backgroundColor: 'rgba(192,57,43,0.7)',
                    borderColor: '#c0392b',
                    borderWidth: 1
                }]
            },
            options: Object.assign(JSON.parse(JSON.stringify(chartCommonOptions)), {
                plugins: Object.assign({}, chartCommonOptions.plugins, {
                    datalabels: Object.assign({}, chartCommonOptions.plugins.datalabels, {
                        color: '#c0392b'
                    })
                }),
                onClick: showChartDetail('keluar')
            })
        });

        function buildKgChartOptions(datalabelColor, detailType) {
            return Object.assign(JSON.parse(JSON.stringify(chartCommonOptions)), {
                plugins: Object.assign({}, chartCommonOptions.plugins, {
                    datalabels: Object.assign({}, chartCommonOptions.plugins.datalabels, {
                        display: function(context) {
                            if (!context || !context.parsed) return false;
                            return context.parsed.y > 0;
                        },
                        anchor: 'end',
                        align: 'end',
                        color: datalabelColor,
                        font: { weight: 'bold', size: 10 },
                        formatter: function (value) { return value > 0 ? formatQty(value) : ''; }
                    }),
                    tooltip: { callbacks: { label: ctx => ' ' + ctx.label + ': ' + formatQty(ctx.parsed.y) + ' kg' } }
                }),
                scales: Object.assign({}, chartCommonOptions.scales, {
                    y: Object.assign({}, chartCommonOptions.scales.y, {
                        beginAtZero: true,
                        ticks: Object.assign({}, chartCommonOptions.scales.y.ticks, {
                            stepSize: 500000,
                            beginAtZero: true,
                            precision: 0,
                            font: { size: 10 },
                            callback: function (value) { return formatQty(value); }
                        })
                    })
                }),
                onClick: showChartDetail(detailType)
            });
        }

        // Chart: Masuk (kg) per bulan
        if (chartMasukKg) chartMasukKg.destroy();
        const masukKgData = res.masuk_kg_monthly || [];
        chartMasukKg = new Chart(document.getElementById('chart-masuk-kg'), {
            type: 'bar',
            data: {
                labels: monthsId,
                datasets: [{
                    label: 'Masuk (kg)',
                    data: masukKgData,
                    backgroundColor: 'rgba(39,174,96,0.7)',
                    borderColor: '#27ae60',
                    borderWidth: 1
                }]
            },
            options: buildKgChartOptions('#27ae60', 'masuk-kg')
        });

        // Chart: Keluar (kg) per bulan
        if (chartKeluarKg) chartKeluarKg.destroy();
        const keluarKgData = res.keluar_kg_monthly || [];
        chartKeluarKg = new Chart(document.getElementById('chart-keluar-kg'), {
            type: 'bar',
            data: {
                labels: monthsId,
                datasets: [{
                    label: 'Keluar (kg)',
                    data: keluarKgData,
                    backgroundColor: 'rgba(192,57,43,0.7)',
                    borderColor: '#c0392b',
                    borderWidth: 1
                }]
            },
            options: buildKgChartOptions('#c0392b', 'keluar-kg')
        });
    }

    function renderFastMovingCharts(res) {
        const periodText = ' — Tahun ' + (res.selected_year || new Date().getFullYear());
        $('#chart-fast-moving-period-label').text(periodText);

        if (chartFastMoving) chartFastMoving.destroy();
        const fmData = res.fast_moving_items || [];
        const fmLabels = fmData.map(d => d.name || '-');
        const fmValues = fmData.map(d => d.qty || 0);
        chartFastMoving = new Chart(document.getElementById('chart-fast-moving'), {
            type: 'bar',
            data: {
                labels: fmLabels,
                datasets: [{
                    label: 'Total Keluar (kg)',
                    data: fmValues,
                    backgroundColor: 'rgba(243,156,18,0.7)',
                    borderColor: '#f39c12',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                animation: false,
                layout: {
                    padding: { bottom: 35, top: 10, left: 40, right: 20 }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ' ' + ctx.label + ': ' + Math.round(ctx.parsed.y).toLocaleString('id-ID') + ' kg'
                        }
                    },
                    datalabels: {
                        display: function(context) {
                            if (!context || !context.parsed) return false;
                            return context.parsed.y > 0;
                        },
                        anchor: 'end',
                        align: 'end',
                        color: '#222',
                        font: { weight: 'bold', size: 9 },
                        formatter: function (value) {
                            return value > 0 ? Math.round(value).toLocaleString('id-ID') + ' kg' : '';
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true
                    },
                    y: {
                        ticks: {
                            font: { size: 9 }
                        }
                    }
                }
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

    $('#btn-download-masuk').on('click', function() {
        if (!chartMasuk) { Swal.fire('Perhatian', 'Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.', 'warning'); return; }
        downloadPanel(this, 'gudang-bahan-baku-masuk.png');
    });

    $('#btn-download-keluar').on('click', function() {
        if (!chartKeluar) { Swal.fire('Perhatian', 'Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.', 'warning'); return; }
        downloadPanel(this, 'gudang-bahan-baku-keluar.png');
    });

    $('#btn-download-masuk-kg').on('click', function() {
        if (!chartMasukKg) { Swal.fire('Perhatian', 'Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.', 'warning'); return; }
        downloadPanel(this, 'gudang-bahan-baku-masuk-kg.png');
    });

    $('#btn-download-keluar-kg').on('click', function() {
        if (!chartKeluarKg) { Swal.fire('Perhatian', 'Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.', 'warning'); return; }
        downloadPanel(this, 'gudang-bahan-baku-keluar-kg.png');
    });

    $('#btn-download-fast-moving').on('click', function() {
        if (!chartFastMoving) { Swal.fire('Perhatian', 'Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.', 'warning'); return; }
        downloadPanel(this, 'gudang-bahan-baku-fast-moving.png');
    });

    // ── Initial load ──────────────────────────────────────────────────────────
    showTab(activeTab);
    if ('{{ $action }}' === 'chart') $('#btn-view-chart').trigger('click');

});
</script>
@endpush