@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        {{-- Card Filter Supplier & Tanggal --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-filter"></i> Filter Pencarian</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Supplier</label>
                            <select id="filter-supplier" class="form-control select2" style="width: 100%">
                                <option value="">Semua Supplier</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Dari Tanggal</label>
                            <input type="date" id="filter-date-from" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Sampai Tanggal</label>
                            <input type="date" id="filter-date-to" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Nomor PO</label>
                            <input type="text" id="filter-po-number" class="form-control" placeholder="Cari Nomor PO">
                        </div>
                    </div>
                    <div class="col-md-1">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-filter" class="btn btn-primary btn-block">
                                <i class="fa fa-search"></i> Cari
                            </button>
                        </div>
                    </div>
                    <div class="col-md-1">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-reset" class="btn btn-default btn-block">
                                <i class="fa fa-times"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if(($counts['InDelivery'] ?? 0) > 0)
        <div class="alert alert-info" style="margin-bottom:16px">
            <i class="fa fa-truck"></i>
            <strong>Informasi:</strong>
            Terdapat <strong>{{ $counts['InDelivery'] }}</strong> item barang yang sedang dikirim oleh supplier dan belum diterima.
        </div>
        @endif

        {{-- Card Daftar Pesanan Pembelian --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Daftar Pesanan Pembelian — Bahan Pengemas</h3>
            </div>
            <div class="panel-body">

                {{-- Status Filter (Gudang Version) --}}
                <div class="status-nav-wrapper" style="margin-bottom:16px">
                    <ul class="status-nav">
                        @php
                            $navItems = [
                                ['status' => 'all',      'label' => 'Semua Item',         'icon' => 'fa-list',           'bg' => 'bg-gray'],
                                ['status' => 'Sent',     'label' => 'Belum Diterima',     'icon' => 'fa-truck',          'bg' => 'bg-info'],
                                ['status' => 'Partial',  'label' => 'Diterima Sebagian',  'icon' => 'fa-hourglass-half', 'bg' => 'bg-primary'],
                                ['status' => 'Received', 'label' => 'Sudah Diterima',     'icon' => 'fa-check-circle',   'bg' => 'bg-success'],
                                ['status' => 'Return',   'label' => 'Retur',              'icon' => 'fa-undo',           'bg' => 'bg-warning'],
                            ];
                        @endphp
                        @foreach($navItems as $nav)
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter {{ $nav['status'] === 'all' ? 'active' : '' }}" data-status="{{ $nav['status'] }}">
                                <span class="status-icon {{ $nav['bg'] }}"><i class="fa {{ $nav['icon'] }}"></i></span>
                                <div class="status-info">
                                    <span class="status-label">{{ $nav['label'] }}</span>
                                    <span class="status-count" id="count-{{ $nav['status'] }}">{{ $counts[$nav['status']] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>

                <table id="po-table" class="table table-bordered table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th width="35%">Nama Item</th>
                            <th width="20%">Supplier</th>
                            <th width="10%" class="text-center">Qty PO</th>
                            <th width="10%" class="text-center">Diterima</th>
                            <th width="10%" class="text-center">Sisa</th>
                            <th width="10%">Aksi</th>
                        </tr>
                    </thead>
                </table>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.status-nav-wrapper { overflow-x: auto; padding-bottom: 8px; }
.status-nav-wrapper::-webkit-scrollbar { display: none; }
.status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 10px; min-width: max-content; }
.status-item { flex: 1; }
.status-link { display: flex; align-items: center; padding: 10px 14px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s; min-width: 110px; }
.status-link:hover { background: #f9f9f9; border-color: #ccc; }
.status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
.status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 10px; color: #fff; font-size: 14px; flex-shrink: 0; }
.bg-gray { background-color: #808b96; }
.bg-info { background-color: #3498db; }
.bg-primary { background-color: #337ab7; }
.bg-success { background-color: #27ae60; }
.bg-warning { background-color: #f39c12; }
.status-info { display: flex; flex-direction: column; }
.status-label { font-size: 10px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
.status-count { font-size: 18px; font-weight: 700; color: #333; line-height: 1; }
.status-link.active .status-label { color: #337ab7; }

/* Select2 Custom Styling */
.select2-container--default .select2-selection--single {
    height: 34px;
    border: 1px solid #d2d6de;
    border-radius: 4px;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px;
    padding-left: 12px;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px;
}
</style>
@endpush

@push('scripts')
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    // Initialize Select2
    $('#filter-supplier').select2({
        placeholder: 'Pilih Supplier',
        allowClear: true,
        language: {
            noResults: function() {
                return "Tidak ada hasil ditemukan";
            }
        }
    });

    let currentStatus = 'all';
    let currentSupplier = '';
    let currentDateFrom = '';
    let currentDateTo = '';
    let currentPoNumber = '';

    const table = $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.gudang-bk.pembelian') }}",
            data: function (d) {
                d.status_filter = currentStatus;
                d.supplier_id = currentSupplier;
                d.date_from = currentDateFrom;
                d.date_to = currentDateTo;
                d.po_number = currentPoNumber;
                d.view_mode = 'items';
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'item_name', name: 'item_name' },
            { data: 'supplier_name', name: 'id', orderable: false, searchable: false },
            { data: 'qty_po', orderable: false, searchable: false, className: 'text-center' },
            { data: 'qty_received', orderable: false, searchable: false, className: 'text-center' },
            { data: 'qty_sisa', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', orderable: false, searchable: false },
        ],
        order: [[1, 'asc']],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data ditemukan",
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

    $('.status-filter').on('click', function () {
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    $('#btn-filter').on('click', function () {
        currentSupplier = $('#filter-supplier').val();
        currentDateFrom = $('#filter-date-from').val();
        currentDateTo = $('#filter-date-to').val();
        currentPoNumber = $('#filter-po-number').val();
        table.ajax.reload();
    });

    $('#btn-reset').on('click', function () {
        $('#filter-supplier').val('').trigger('change');
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        $('#filter-po-number').val('');
        
        currentSupplier = '';
        currentDateFrom = '';
        currentDateTo = '';
        currentPoNumber = '';
        
        table.ajax.reload();
    });
});
</script>
@endpush
