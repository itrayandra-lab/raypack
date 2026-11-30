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
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Status QC</label>
                                <select id="filter-status" class="form-control input-sm">
                                    <option value="all">Semua Status</option>
                                    @foreach ($statusQc as $s)
                                        <option value="{{ $s }}">{{ $s }}</option>
                                    @endforeach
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
                                <label class="control-label" style="font-size:11px;">Jenis Movement</label>
                                <select id="filter-movement" class="form-control input-sm">
                                    <option value="all">Semua Jenis</option>
                                    @foreach ($movementTypes as $mt)
                                        <option value="{{ $mt }}">{{ $mt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="control-label" style="font-size:11px;">Urutan</label>
                                <select id="filter-sort" class="form-control input-sm">
                                    @foreach ($sortOptions as $value => $label)
                                        <option value="{{ $value }}" {{ $value === 'date_desc' ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label" style="font-size:11px;">Cari Batch / Nama Item</label>
                                <input type="text" id="filter-search" class="form-control input-sm" placeholder="Ketik untuk mencari...">
                            </div>
                            <div class="col-md-5 text-right" style="padding-top:24px;">
                                <button id="btn-filter" class="btn btn-primary btn-sm">
                                    <i class="fa fa-search"></i> Filter
                                </button>
                                <button id="btn-reset" class="btn btn-default btn-sm">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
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
                            <i class="fa fa-clock-o"></i> Rentang tanggal maksimal 3 bulan. Tanggal tidak bisa dipilih melebihi batas tersebut.
                        </p>
                    </div>
                </div>

                {{-- Tab --}}
                <div class="row" style="margin-bottom:12px;">
                    <div class="col-md-12">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-tab btn-sm {{ $activeTab === 'rekap' ? 'btn-primary active' : 'btn-default' }}" data-tab="rekap">
                                <i class="fa fa-cubes"></i> Rekap Stok
                            </button>
                            <button type="button" class="btn btn-tab btn-sm {{ $activeTab === 'mutasi' ? 'btn-primary active' : 'btn-default' }}" data-tab="mutasi">
                                <i class="fa fa-balance-scale"></i> Mutasi (Kartu Stok)
                            </button>
                            <button type="button" class="btn btn-tab btn-sm {{ $activeTab === 'pergerakan' ? 'btn-primary active' : 'btn-default' }}" data-tab="pergerakan">
                                <i class="fa fa-exchange"></i> Pergerakan Detail
                            </button>
                            <button type="button" class="btn btn-tab btn-sm {{ $activeTab === 'opname' ? 'btn-primary active' : 'btn-default' }}" data-tab="opname">
                                <i class="fa fa-clipboard"></i> Opname (per Batch)
                            </button>
                        </div>
                    </div>
                </div>

                {{-- VIEW: LIST --}}
                <div id="view-list">

                    {{-- Tab Rekap --}}
                    <div class="tab-panel" data-tabpanel="rekap">
                        <div class="alert alert-info" style="padding:8px 12px; margin-bottom:10px; font-size:12px;">
                            <i class="fa fa-info-circle"></i>
                            <strong>Rekap Stok:</strong> Daftar seluruh batch stok bahan baku di Gudang BB berdasarkan kondisi terkini (filter tanggal tidak memengaruhi tabel ini).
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
                    </div>

                    {{-- Tab Mutasi --}}
                    <div class="tab-panel" data-tabpanel="mutasi" style="display:none;">
                        <div class="alert alert-info" style="padding:8px 12px; margin-bottom:10px; font-size:12px;">
                            <i class="fa fa-info-circle"></i>
                            <strong>Mutasi / Kartu Stok:</strong> Rekapitulasi saldo per item bahan baku (saldo awal, masuk, keluar, saldo akhir) dalam rentang tanggal terpilih.
                        </div>
                        <table id="table-mutasi" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th width="4%">No</th>
                                    <th>Nama Item</th>
                                    <th>Jumlah Batch</th>
                                    <th>Satuan</th>
                                    <th>Saldo Awal</th>
                                    <th>Masuk</th>
                                    <th>Keluar</th>
                                    <th>Saldo Akhir</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                    {{-- Tab Pergerakan --}}
                    <div class="tab-panel" data-tabpanel="pergerakan" style="display:none;">
                        <div class="alert alert-info" style="padding:8px 12px; margin-bottom:10px; font-size:12px;">
                            <i class="fa fa-info-circle"></i>
                            <strong>Pergerakan Detail:</strong> Riwayat seluruh transaksi pergerakan stok (Masuk, Keluar, Sampling, Reject, Stok Awal) per batch dalam rentang tanggal terpilih.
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
                                    <th>Sisa</th>
                                    <th>No. Referensi</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                    {{-- Tab Opname per Batch --}}
                    <div class="tab-panel" data-tabpanel="opname" style="display:none;">
                        <div class="alert alert-info" style="padding:8px 12px; margin-bottom:10px; font-size:12px;">
                            <i class="fa fa-info-circle"></i>
                            <strong>Opname (per Batch):</strong> Daftar batch untuk keperluan stock opname — kolom <em>Stok Real (SO)</em> dan <em>Selisih</em> sengaja dikosongkan untuk diisi manual saat stock opname (cetak-friendly).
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
                    </div>

                </div>

                {{-- VIEW: GRAFIK --}}
                <div id="view-chart" style="display:none;">
                    <div class="row" id="summary-cards" style="margin-bottom:20px;"></div>

                    <div class="row">
                        <div class="col-md-5">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-pie-chart text-primary"></i> Distribusi Status QC
                                        </h4>
                                        <button id="btn-download-status" class="btn btn-primary btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-status-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body" style="text-align:center;">
                                    <div style="max-width:240px; margin:0 auto;">
                                        <canvas id="chart-status" height="180"></canvas>
                                    </div>
                                    <div id="status-legend" style="margin-top:12px;"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <h4 class="panel-title" style="font-size:14px; font-weight:600; margin:0;">
                                            <i class="fa fa-trophy text-warning"></i> Top 10 Item (by Qty Tersedia)
                                        </h4>
                                        <button id="btn-download-top" class="btn btn-warning btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-top-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-top" height="220"></canvas>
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
                                            <i class="fa fa-exchange text-success"></i> Mutasi Stok per Bulan
                                        </h4>
                                        <button id="btn-download-month" class="btn btn-success btn-xs btn-download-chart">
                                            <i class="fa fa-download"></i><span class="btn-download-label">Download Grafik</span>
                                        </button>
                                    </div>
                                    <small class="text-muted" id="chart-period-label" style="font-weight:400;"></small>
                                </div>
                                <div class="panel-body">
                                    <canvas id="chart-month" height="140"></canvas>
                                    <p class="text-muted text-center" style="font-size:10px; margin:4px 0 0;">
                                        <i class="fa fa-info-circle"></i> Total qty masuk / keluar dari StockMovement per bulan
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
</style>
@endpush

@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css" />
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script src="{{ asset('js/driver-report-tour.js') }}"></script>
<script>initReportTour('bahan-baku', 'bahan_baku_report_tour_seen');</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(document).ready(function() {

    const activeTab = '{{ $activeTab }}';
    const currentYear = new Date().getFullYear();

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

    $('#filter-start').val(currentYear + '-01-01');
    $('#filter-end').val(currentYear + '-12-31');

    function daysBetween(a, b) {
        const d1 = new Date(a), d2 = new Date(b);
        return Math.floor((d2 - d1) / (1000 * 60 * 60 * 24));
    }

    // ── Pembatasan rentang tanggal: maksimal 3 bulan ─────────────────────────
    function addMonths(dateStr, months) {
        const d = new Date(dateStr + 'T00:00:00');
        const day = d.getDate();
        d.setDate(1);
        d.setMonth(d.getMonth() + months);
        const last = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
        d.setDate(Math.min(day, last));
        return d;
    }
    function shiftDays(date, n) { const d = new Date(date.getTime()); d.setDate(d.getDate() + n); return d; }
    function toInput(date) {
        const p = x => String(x).padStart(2, '0');
        return date.getFullYear() + '-' + p(date.getMonth() + 1) + '-' + p(date.getDate());
    }
    function isOverMaxRange(s, e) {
        if (!s || !e) return false;
        return new Date(e + 'T00:00:00').getTime() >= addMonths(s, 3).getTime();
    }
    function enforceDateRange(clamp) {
        const s = $('#filter-start').val(), e = $('#filter-end').val();
        if (s) {
            const maxE = toInput(shiftDays(addMonths(s, 3), -1));
            $('#filter-end').attr('min', s).attr('max', maxE);
            if (clamp && e && new Date(e + 'T00:00:00') > new Date(maxE + 'T00:00:00')) $('#filter-end').val(maxE);
        } else {
            $('#filter-end').removeAttr('min');
        }
        if (e) {
            const minS = toInput(shiftDays(addMonths(e, -3), 1));
            $('#filter-start').attr('max', e).attr('min', minS);
            if (clamp && s && new Date(s + 'T00:00:00') < new Date(minS + 'T00:00:00')) $('#filter-start').val(minS);
        } else {
            $('#filter-start').removeAttr('max');
        }
    }
    $('#filter-start').on('change', () => enforceDateRange(true));
    $('#filter-end').on('change', () => enforceDateRange(true));
    enforceDateRange(false);

    function filterParams() {
        return {
            item_id:       $('#filter-item').val() || '',
            supplier_id:   $('#filter-supplier').val() || '',
            status_qc:     $('#filter-status').val(),
            movement_type: $('#filter-movement').val(),
            date_from:     $('#filter-start').val(),
            date_to:       $('#filter-end').val(),
            search:        $('#filter-search').val(),
            filter_sort:   $('#filter-sort').val() || 'date_desc'
        };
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
            { data: 'sisa_disp', name: 'sisa', orderable: false, searchable: false },
            { data: 'reference_no', name: 'reference_no', orderable: false, searchable: false },
            { data: 'notes', name: 'notes', orderable: false, searchable: false },
        ],
        // Urutan diatur server-side lewat filter Urutan; kosongkan order default DataTables.
        order: [],
        pageLength: 25,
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

    // ── DataTable: Mutasi (client-side) ───────────────────────────────────────
    const tableMutasi = $('#table-mutasi').DataTable({
        ordering: true,
        searching: false,
        // Urutan mengikuti filter Urutan dari server, bukan order header sebelumnya.
        order: [],
        pageLength: 25,
        columns: [
            { data: 'no', orderable: false, searchable: false },
            { data: 'item_name' },
            { data: 'batch_count' },
            { data: 'uom_name' },
            { data: 'saldo_awal' },
            { data: 'masuk' },
            { data: 'keluar' },
            { data: 'saldo_akhir' },
        ],
        language: { zeroRecords: "Tidak ada data", emptyTable: "Tidak ada data" }
    });

    function loadMutasi() {
        $.get("{{ route('report.bahan-baku.index') }}", Object.assign(filterParams(), { tab: 'mutasi' }))
            .done(function(res) {
                const rows = (res.data || []).map((r, i) => Object.assign({ no: i + 1 }, r));
                tableMutasi.clear().rows.add(rows).order([]).draw();
            })
            .fail(function(xhr) {
                if (xhr.status === 422 && xhr.responseJSON?.error) Swal.fire('Gagal!', xhr.responseJSON.error, 'error');
            });
    }

    // ── Tab switching ─────────────────────────────────────────────────────────
    function showTab(tab) {
        $('.btn-tab').removeClass('btn-primary active').addClass('btn-default');
        $('.btn-tab[data-tab="' + tab + '"]').removeClass('btn-default').addClass('btn-primary active');
        $('.tab-panel').hide();
        $('.tab-panel[data-tabpanel="' + tab + '"]').show();

        if (tab === 'mutasi') {
            loadMutasi();
        } else if ($('#view-list').is(':visible')) {
            if (tab === 'rekap') tableRekap.ajax.reload();
            if (tab === 'pergerakan') tablePergerakan.ajax.reload();
            if (tab === 'opname') tableOpname.ajax.reload();
        }
    }

    $('.btn-tab').on('click', function() { showTab($(this).data('tab')); });

    // ── Toggle List / Grafik ──────────────────────────────────────────────────
    $('#btn-view-list').on('click', function() {
        $(this).addClass('btn-primary active').removeClass('btn-default');
        $('#btn-view-chart').addClass('btn-default').removeClass('btn-primary active');
        $('#view-list').show();
        $('#view-chart').hide();
        const tab = $('.btn-tab.active').data('tab');
        if (tab === 'rekap') tableRekap.ajax.reload();
        if (tab === 'pergerakan') tablePergerakan.ajax.reload();
        if (tab === 'mutasi') loadMutasi();
    });

    $('#btn-view-chart').on('click', function() {
        $(this).addClass('btn-primary active').removeClass('btn-default');
        $('#btn-view-list').addClass('btn-default').removeClass('btn-primary active');
        $('#view-list').hide();
        $('#view-chart').show();
        loadCharts();
    });

    // ── Filter ────────────────────────────────────────────────────────────────
    $('#btn-filter').on('click', function() {
        const s = $('#filter-start').val(), e = $('#filter-end').val();
        if (s && e && daysBetween(s, e) > 366) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Rentang tanggal maksimal 1 tahun (366 hari).' });
            return;
        }
        if ($('#view-chart').is(':visible')) loadCharts();
        else {
            const tab = $('.btn-tab.active').data('tab');
            if (tab === 'rekap') tableRekap.ajax.reload();
            if (tab === 'pergerakan') tablePergerakan.ajax.reload();
            if (tab === 'mutasi') loadMutasi();
            if (tab === 'opname') tableOpname.ajax.reload();
        }
    });

    $('#btn-reset').on('click', function() {
        $('#filter-item').val(null).trigger('change');
        $('#filter-supplier').val(null).trigger('change');
        $('#filter-status').val('all');
        $('#filter-movement').val('all');
        $('#filter-start').val(currentYear + '-01-01');
        $('#filter-end').val(currentYear + '-12-31');
        $('#filter-search').val('');
        $('#filter-sort').val('date_desc');
        if ($('#view-chart').is(':visible')) loadCharts();
        else {
            const tab = $('.btn-tab.active').data('tab');
            if (tab === 'rekap') tableRekap.ajax.reload();
            if (tab === 'pergerakan') tablePergerakan.ajax.reload();
            if (tab === 'mutasi') loadMutasi();
            if (tab === 'opname') tableOpname.ajax.reload();
        }
    });

    // ── Export ────────────────────────────────────────────────────────────────
    function resetExportButton() {
        $('#btn-export-excel').prop('disabled', false)
            .html('<i class="fa fa-file-excel-o"></i> Export');
    }

    $('#btn-export-excel').on('click', function() {
        const tab = $('.btn-tab.active').data('tab');
        const s = $('#filter-start').val(), e = $('#filter-end').val();
        if ((tab === 'mutasi' || tab === 'pergerakan') && isOverMaxRange(s, e)) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Rentang tanggal maksimal 3 bulan untuk export.' });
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
        const tab = $('.btn-tab.active').data('tab');
        const s = $('#filter-start').val(), e = $('#filter-end').val();
        if ((tab === 'mutasi' || tab === 'pergerakan') && isOverMaxRange(s, e)) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Rentang tanggal maksimal 3 bulan untuk print.' });
            return;
        }
        const params = new URLSearchParams();
        Object.entries(filterParams()).forEach(([k, v]) => { if (v) params.set(k, v); });
        params.set('tab', tab);

        $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');
        window.addEventListener('focus', resetPrintButton, { once: true });
        setTimeout(resetPrintButton, 10000);
        window.location.href = "{{ route('report.bahan-baku.print-pdf') }}?" + params.toString();
    });

    // ── Charts ────────────────────────────────────────────────────────────────
    let chartStatus = null, chartTop = null, chartMonth = null;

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

    function loadCharts() {
        $.get("{{ route('report.bahan-baku.charts') }}", filterParams())
            .done(function(res) {
                const s = $('#filter-start').val(), e = $('#filter-end').val();
                const periodText = s && e ? ' — ' + formatDateId(s) + ' s/d ' + formatDateId(e) : '';
                $('#chart-period-label').text(periodText);
                $('#chart-status-period-label').text(periodText);
                $('#chart-top-period-label').text(periodText);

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

                // Doughnut status QC
                const sc = res.status_qc;
                if (chartStatus) chartStatus.destroy();
                chartStatus = new Chart(document.getElementById('chart-status'), {
                    type: 'doughnut',
                    data: { labels: sc.labels, datasets: [{ data: sc.values, backgroundColor: sc.colors, borderWidth: 2 }] },
                    options: {
                        responsive: true, cutout: '60%',
                        plugins: { legend: { display: false },
                            tooltip: { callbacks: { label: ctx => ' ' + ctx.label + ': ' + ctx.parsed } } }
                    }
                });
                let legendHtml = '<div style="display:flex;flex-wrap:wrap;gap:6px;">';
                const totalStatus = sc.values.reduce((a, b) => a + b, 0);
                sc.labels.forEach((lbl, i) => {
                    const pct = totalStatus > 0 ? Math.round(sc.values[i] / totalStatus * 100) : 0;
                    legendHtml += `<span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;background:#f5f5f5;padding:3px 8px;border-radius:12px;">
                        <span style="width:10px;height:10px;border-radius:50%;background:${sc.colors[i]};display:inline-block;"></span>
                        ${lbl}: <strong>${sc.values[i]}</strong> <span class="text-muted">(${pct}%)</span>
                    </span>`;
                });
                legendHtml += '</div>';
                $('#status-legend').html(legendHtml);

                // Top 10 items
                if (chartTop) chartTop.destroy();
                if (res.top_items && res.top_items.length > 0) {
                    const labels = res.top_items.map(c => c.name).reverse();
                    const values = res.top_items.map(c => c.qty).reverse();
                    chartTop = new Chart(document.getElementById('chart-top'), {
                        type: 'bar',
                        data: { labels: labels, datasets: [{ data: values, backgroundColor: 'rgba(41,128,185,0.7)', borderWidth: 1 }] },
                        options: {
                            indexAxis: 'y', responsive: true,
                            plugins: { legend: { display: false },
                                tooltip: { callbacks: { label: ctx => ' ' + formatQty(ctx.parsed.x) } } },
                            scales: {
                                x: { beginAtZero: true, ticks: { font: { size: 10 } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                                y: { grid: { display: false }, ticks: { font: { size: 10 } } }
                            }
                        }
                    });
                } else {
                    const ctx = document.getElementById('chart-top').getContext('2d');
                    ctx.clearRect(0, 0, ctx.canvas.width, ctx.canvas.height);
                    ctx.font = '12px sans-serif'; ctx.fillStyle = '#999'; ctx.textAlign = 'center';
                    ctx.fillText('Belum ada data', ctx.canvas.width / 2, ctx.canvas.height / 2);
                }

                // Monthly mutasi
                if (chartMonth) chartMonth.destroy();
                const mm = res.monthly || { labels: [], masuk: [], keluar: [] };
                chartMonth = new Chart(document.getElementById('chart-month'), {
                    type: 'bar',
                    data: {
                        labels: mm.labels,
                        datasets: [
                            { label: 'Masuk', data: mm.masuk, backgroundColor: '#27ae60' },
                            { label: 'Keluar', data: mm.keluar, backgroundColor: '#e74c3c' },
                        ]
                    },
                    options: {
                        responsive: true,
                        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 10 } } },
                            tooltip: { callbacks: { label: ctx => ' ' + ctx.dataset.label + ': ' + formatQty(ctx.parsed.y) } } },
                        scales: {
                            x: { stacked: false, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { font: { size: 10 } }, grid: { color: 'rgba(0,0,0,0.05)' } }
                        }
                    }
                });
            })
            .fail(function(xhr) {
                if (xhr.status === 422 && xhr.responseJSON?.error) Swal.fire('Gagal!', xhr.responseJSON.error, 'error');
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

    $('#btn-download-status').on('click', function() {
        if (!chartStatus) { Swal.fire('Perhatian', 'Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.', 'warning'); return; }
        downloadPanel(this, 'distribusi-status-qc.png');
    });

    $('#btn-download-top').on('click', function() {
        if (!$('#view-chart').is(':visible')) { Swal.fire('Perhatian', 'Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.', 'warning'); return; }
        downloadPanel(this, 'top-10-item-bahan-baku.png');
    });

    $('#btn-download-month').on('click', function() {
        if (!chartMonth) { Swal.fire('Perhatian', 'Grafik belum dimuat. Buka tampilan Grafik terlebih dahulu.', 'warning'); return; }
        downloadPanel(this, 'mutasi-stok-per-bulan.png');
    });

    // ── Initial load ──────────────────────────────────────────────────────────
    showTab(activeTab);
    if ('{{ $action }}' === 'chart') $('#btn-view-chart').trigger('click');

});
</script>
@endpush