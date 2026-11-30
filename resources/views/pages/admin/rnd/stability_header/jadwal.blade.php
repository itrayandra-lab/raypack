@extends('layouts.admin.app')
@section('title', $page)
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title"><i class="fa fa-calendar"></i> Form Pengecekan Uji Stabilitas Produk</h3>
                </div>
                <div class="panel-body">
                    <div class="jadwal-toolbar">
                        <a href="{{ route('stability-headers.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        <button type="button" class="btn btn-danger" id="btnExportPdf">
                            <i class="fa fa-file-pdf-o"></i> Export PDF <span id="selCount"></span>
                        </button>
                        <span class="jadwal-sep"></span>
                        <div class="btn-group" id="rangeGroup">
                            <button type="button" class="btn btn-info active" data-range="all">Semua</button>
                            <button type="button" class="btn btn-default" data-range="today">Hari Ini</button>
                            <button type="button" class="btn btn-default" data-range="week">Minggu Ini</button>
                            <button type="button" class="btn btn-default" data-range="custom">Custom</button>
                        </div>
                        <select id="dayFilter" class="form-control input-sm" style="width:auto;" title="Filter berdasarkan hari">
                            <option value="">Pilih Hari</option>
                            <option value="0">Senin</option>
                            <option value="1">Selasa</option>
                            <option value="2">Rabu</option>
                            <option value="3">Kamis</option>
                            <option value="4">Jumat</option>
                            <option value="5">Sabtu</option>
                            <option value="6">Minggu</option>
                        </select>
                        <div id="customRange" style="display:none;align-items:center;gap:6px;">
                            <input type="date" id="rangeFrom" class="form-control input-sm" style="width:auto;">
                            <span>s/d</span>
                            <input type="date" id="rangeTo" class="form-control input-sm" style="width:auto;">
                            <button type="button" class="btn btn-sm btn-success" id="btnApplyRange"><i class="fa fa-search"></i> Tampilkan</button>
                        </div>
                    </div>
                    <div>
                        <table id="jadwal-table" class="table table-bordered tbl-jadwal" style="font-size:12px;width:100%;min-width:1780px;">
                            <thead>
                                <tr style="background:#d9eaf3;">
                                    <th class="no-print stk stk1"><input type="checkbox" id="checkAll" title="Pilih semua"></th>
                                    <th class="stk stk2">No.</th>
                                    <th class="stk stk3">Informasi Produk</th>
                                    <th style="min-width:300px;width:300px;">Ringkasan Stabtest</th>
                                    @foreach ($labels as $label)
                                        <th class="text-center" style="white-space:nowrap;min-width:80px;">{{ $label }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<style>
    .jadwal-toolbar { display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:12px; }
    .jadwal-sep { width:1px; height:26px; background:#ddd; margin:0 4px; }
    .jadwal-legend { display:flex; gap:18px; flex-wrap:wrap; font-size:12px; color:#555; margin-bottom:14px; }
    .jadwal-legend .lg { display:inline-flex; align-items:center; gap:6px; }
    .jadwal-legend .lg i { display:inline-block; width:16px; height:16px; border:1px solid #ccc; border-radius:3px; }
    #jadwal-table_wrapper .dataTables_length, #jadwal-table_wrapper .dataTables_filter { margin-bottom:10px; }
    #jadwal-table_wrapper .dataTables_length label, #jadwal-table_wrapper .dataTables_filter label { background:transparent !important; font-weight:600; color:#444; display:inline-flex; align-items:center; gap:6px; margin:0; }
    #jadwal-table_wrapper .dataTables_length select, #jadwal-table_wrapper .dataTables_filter input { background:#fff !important; height:30px; border:1px solid #ccc; border-radius:3px; padding:2px 8px; }
    #jadwal-table_wrapper .dataTables_info, #jadwal-table_wrapper .dataTables_paginate { margin-top:12px; }
    .tbl-jadwal { font-size:12px; margin-bottom:0 !important; }
    .tbl-jadwal > thead > tr > th { vertical-align:middle !important; padding:10px 8px; font-size:12px; font-weight:700; color:#2c3e50; }
    .tbl-jadwal > tbody > tr > td { vertical-align:middle !important; padding:8px; }
    .tbl-jadwal > tbody > tr:hover > td { filter:brightness(.97); }
    .jadwal-date-hl { background:#fff59d; padding:0 3px; border-radius:2px; }
    .tbl-jadwal { border-collapse: separate !important; border-spacing: 0; border-top: 1px solid #ddd; border-left: 1px solid #ddd; }
    .tbl-jadwal > thead > tr > th, .tbl-jadwal > tbody > tr > td { border: 0 !important; border-right: 1px solid #ddd !important; border-bottom: 1px solid #ddd !important; }
    .stk { position: sticky; background: #fff; z-index: 2; }
    thead .stk { background: #d9eaf3; z-index: 3; }
    .stk1 { left: 0; min-width: 32px; width: 32px; padding: 6px 4px !important; text-align: center; border-right: 1px solid #bbb !important; }
    .stk2 { left: 32px; min-width: 38px; width: 38px; padding: 6px 4px !important; text-align: center; border-right: 1px solid #bbb !important; }
    .stk3 { left: 70px; border-right: 1px solid #bbb !important; min-width: 280px; width: 280px; box-shadow: 2px 0 3px rgba(0,0,0,.12); }
</style>
<script>
    $(function () {
        var pointCols = {{ count($labels) }};
        var columns = [
            { data: 'checkbox', orderable: false, searchable: false, className: 'no-print stk stk1' },
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'stk stk2' },
            { data: 'info', orderable: false, className: 'stk stk3' },
            { data: 'summary', orderable: false }
        ];
        for (var i = 0; i < pointCols; i++) {
            columns.push({
                data: 'p' + i, orderable: false, searchable: false, className: 'text-center',
                render: function (d, type) {
                    if (type !== 'display') return d;
                    var parts = String(d).split('|');
                    return parts[2] === '1'
                        ? '<span class="jadwal-date-hl">' + parts[0] + '</span>'
                        : parts[0];
                },
                createdCell: function (td, d) {
                    var st = String(d).split('|')[1];
                    td.style.whiteSpace = 'nowrap';
                    td.style.padding = '6px 8px';
                    td.style.minWidth = '80px';
                    if (st === 'done') td.style.background = '#c8f0c8';
                    else if (st === 'late') td.style.background = '#f8d0d0';
                    if (String(d).split('|')[2] === '1') {
                        td.style.outline = '2px solid #337ab7';
                        td.style.outlineOffset = '-2px';
                        td.style.fontWeight = '900';
                    }
                }
            });
        }

        var currentRange = 'all';
        var dayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        var table;

        function rangeLabel() {
            if (currentRange === 'today') return 'Menampilkan jadwal hari ini';
            if (currentRange === 'week') return 'Menampilkan jadwal minggu ini (Senin - Minggu)';
            if (currentRange === 'day') return 'Menampilkan jadwal hari ' + (dayNames[$('#dayFilter').val()] || '?');
            if (currentRange === 'custom') return 'Menampilkan jadwal ' + ($('#rangeFrom').val() || '?') + ' s/d ' + ($('#rangeTo').val() || $('#rangeFrom').val() || '?');
            return '';
        }

        $('#rangeGroup button').on('click', function () {
            $('#rangeGroup button').removeClass('active btn-info').addClass('btn-default');
            $(this).addClass('active btn-info').removeClass('btn-default');
            $('#dayFilter').val('');
            currentRange = $(this).data('range');
            $('#customRange').css('display', currentRange === 'custom' ? 'flex' : 'none');
            if (currentRange !== 'custom') {
                
                table.ajax.reload();
            }
        });
        $('#dayFilter').on('change', function () {
            $('#rangeGroup button').removeClass('active btn-info').addClass('btn-default');
            $('#customRange').hide();
            currentRange = $(this).val() === '' ? 'all' : 'day';
            table.ajax.reload();
        });
        $('#btnApplyRange').on('click', function () {
            if (!$('#rangeFrom').val()) { Swal.fire('Perhatian', 'Pilih tanggal awal', 'warning'); return; }
            
            table.ajax.reload();
        });

        table = $('#jadwal-table').DataTable({
            processing: true,
            serverSide: true,
            ordering: false,
            autoWidth: false,
            ajax: {
                url: '{{ route('stability-headers.jadwal') }}',
                data: function (d) {
                    d.range = currentRange;
                    d.day = $('#dayFilter').val();
                    d.from = $('#rangeFrom').val();
                    d.to = $('#rangeTo').val();
                }
            },
            columns: columns,
            pageLength: 25,
            initComplete: function () {
                // hanya tabel yang bisa digeser; kontrol Show/Search dan pagination tetap diam
                $('#jadwal-table').wrap('<div class="jadwal-scroll" style="overflow-x:auto;width:100%;"></div>');
            }
        });

        function updateCount() {
            var n = $('#jadwal-table .row-check:checked').length;
            $('#selCount').text(n ? '(' + n + ' dipilih)' : '(semua)');
        }
        $('#checkAll').on('change', function () {
            $('#jadwal-table .row-check').prop('checked', this.checked);
            updateCount();
        });
        $('#jadwal-table').on('change', '.row-check', updateCount);
        table.on('draw', function () { $('#checkAll').prop('checked', false); updateCount(); });

        // Export PDF: buka halaman preview dengan filter yang sedang aktif (+ baris yang dicentang bila ada).
        $('#btnExportPdf').on('click', function () {
            if (currentRange === 'custom' && !$('#rangeFrom').val()) {
                Swal.fire('Perhatian', 'Pilih tanggal awal terlebih dahulu.', 'warning');
                return;
            }

            var params = new URLSearchParams();
            params.set('range', currentRange);
            if (currentRange === 'day') {
                params.set('day', $('#dayFilter').val());
            }
            if (currentRange === 'custom') {
                params.set('from', $('#rangeFrom').val());
                if ($('#rangeTo').val()) params.set('to', $('#rangeTo').val());
            }
            var search = table.search();
            if (search) params.set('search', search);

            var ids = $('#jadwal-table .row-check:checked').map(function () { return this.value; }).get();
            if (ids.length) params.set('ids', ids.join(','));

            window.location.href = '{{ route('stability-headers.jadwal-preview') }}?' + params.toString();
        });
        updateCount();
    });
</script>
@endpush
