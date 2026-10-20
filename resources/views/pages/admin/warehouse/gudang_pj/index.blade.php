@extends('layouts.admin.app')
@section('title', 'Stok Gudang Produk Jadi')

@section('content')
<div class="row">
    <div class="col-md-12">

        {{-- Filter Card --}}
        <div class="panel panel-default">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;cursor:pointer" onclick="togglePanel(this, '#filter-body')">
                <h3 class="panel-title" style="margin:0"><i class="fa fa-filter"></i> Filter Pencarian</h3>
                <button type="button" class="btn btn-sm btn-default toggle-btn" style="padding:1px 8px;font-size:11px;pointer-events:none">
                    <i class="fa fa-chevron-down"></i> Buka Filter
                </button>
            </div>
            <div id="filter-body" class="panel-body" style="display:none">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Status QC</label>
                            <select id="filter-status-qc" class="form-control">
                                <option value="">Semua Status</option>
                                @foreach(['Check QC', 'Release', 'Tolak', 'Karantina'] as $s)
                                    <option value="{{ $s }}">{{ $s }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Dari Tanggal</label>
                            <input type="date" id="filter-date-from" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Sampai Tanggal</label>
                            <input type="date" id="filter-date-to" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <div class="row">
                                <div class="col-md-6">
                                    <button type="button" id="btn-filter" class="btn btn-primary btn-block">
                                        <i class="fa fa-search"></i> Cari
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <button type="button" id="btn-reset" class="btn btn-default btn-block">
                                        <i class="fa fa-times"></i> Reset
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title" style="margin:0">Stok Gudang Produk Jadi</h3>
                <label class="toggle-switch" style="margin:0;">
                    <input type="checkbox" id="filter-show-habis">
                    <span class="toggle-track"></span>
                    <span class="toggle-label">Tampilkan stok habis</span>
                </label>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('error') }}
                    </div>
                @endif

                @can('gudang-pj.stock.create')
                <div style="margin-bottom: 15px;">
                    <a href="{{ route('warehouse.gudang-pj.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Tambah Produk Jadi
                    </a>
                </div>
                @endcan

                <div class="table-responsive">
                    <table id="stock-table" class="table table-bordered table-hover table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th>Batch Number</th>
                                <th>Nama Produk</th>
                                <th>Tanggal Masuk</th>
                                <th>Exp. Date</th>
                                <th>Qty Total</th>
                                <th>Qty Tersedia</th>
                                <th>Qty Reserved</th>
                                <th>Status QC</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.toggle-switch {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    user-select: none;
    font-size: 13px;
    color: #555;
    background: #f0f0f0;
    border: 1px solid #d2d6de;
    border-radius: 20px;
    padding: 5px 14px 5px 8px;
    transition: all .2s;
}
.toggle-switch:hover {
    border-color: #3c8dbc;
    background: #eef6fc;
}
.toggle-switch input { display: none; }
.toggle-track {
    width: 36px; height: 20px;
    background: #ccc;
    border-radius: 20px;
    position: relative;
    transition: background .25s;
    flex-shrink: 0;
}
.toggle-track::after {
    content: '';
    position: absolute;
    top: 2px; left: 2px;
    width: 16px; height: 16px;
    background: #fff;
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0,0,0,.2);
    transition: transform .25s;
}
.toggle-switch input:checked + .toggle-track {
    background: #00a65a;
}
.toggle-switch input:checked + .toggle-track::after {
    transform: translateX(16px);
}
.toggle-switch .toggle-label { font-weight: 500; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    // Toggle collapsible panels
    window.togglePanel = function (header, bodySelector) {
        var $body = $(bodySelector);
        var $btn = $(header).find('.toggle-btn');
        $body.slideToggle();
        $btn.find('i').toggleClass('fa-chevron-down fa-chevron-up');
        var txt = $btn.text().trim();
        $btn.text(txt.indexOf('Buka') === 0 ? 'Tutup Filter' : 'Buka Filter');
    };

    let filterStatusQc = '';
    let filterDateFrom = '';
    let filterDateTo = '';
    let filterShowHabis = '0';

    const table = $('#stock-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.gudang-pj.index') }}",
            data: function (d) {
                d.status_qc = filterStatusQc;
                d.date_from = filterDateFrom;
                d.date_to   = filterDateTo;
                d.show_habis = filterShowHabis;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch_number_display', name: 'batch_number', searchable: false },
            { data: 'produk_display', orderable: false, searchable: false },
            { data: 'date_in_display', name: 'date_in', searchable: false },
            { data: 'expiry_date_display', orderable: false, searchable: false },
            { data: 'qty_total_display', orderable: false, searchable: false },
            { data: 'qty_available_display', orderable: false, searchable: false },
            { data: 'qty_reserved_display', orderable: false, searchable: false },
            { data: 'status_qc_display', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false },
        ],
        order: [], // Order handled server-side
        pageLength: 15,
        lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Semua"]],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Belum ada data stok produk jadi",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    $('#btn-filter').on('click', function () {
        filterStatusQc = $('#filter-status-qc').val();
        filterDateFrom = $('#filter-date-from').val();
        filterDateTo   = $('#filter-date-to').val();
        table.ajax.reload();
    });

    $('#btn-reset').on('click', function () {
        $('#filter-status-qc').val('');
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        $('#filter-show-habis').prop('checked', false);
        filterStatusQc = '';
        filterDateFrom = '';
        filterDateTo   = '';
        filterShowHabis = '0';
        table.ajax.reload();
    });

    // Auto-reload saat toggle "Tampilkan stok habis" diubah
    $('#filter-show-habis').on('change', function () {
        filterShowHabis = $(this).is(':checked') ? '1' : '0';
        table.ajax.reload();
    });
});
</script>
@endpush
