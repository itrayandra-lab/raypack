@extends('layouts.admin.app')
@section('title', 'Antrian Quality Control')

@push('styles')
<style>
.status-nav-wrapper {
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 10px;
}
.status-nav-wrapper::-webkit-scrollbar { display: none; }
.status-nav {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 12px;
    min-width: max-content;
}
.status-item { flex: 1; }
.status-link {
    display: flex;
    align-items: center;
    padding: 10px 15px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    text-decoration: none !important;
    transition: all 0.2s ease-in-out;
}
.status-link:hover { background: #fcfcfc; border-color: #ccc; }
.status-link.active {
    border-color: #337ab7;
    background: #f4f8fb;
    border-width: 2px;
}
.status-icon {
    width: 32px; height: 32px; border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    margin-right: 12px; color: #fff; font-size: 14px;
}
.bg-gray { background-color: #808b96; }
.bg-info { background-color: #3498db; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-danger { background-color: #e74c3c; }
.bg-primary { background-color: #337ab7; }
.status-info { display: flex; flex-direction: column; }
.status-label {
    font-size: 11px; color: #888; font-weight: 600;
    text-transform: uppercase; line-height: 1; margin-bottom: 4px;
}
.status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
.status-link.active .status-label { color: #337ab7; }
</style>
@endpush

@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Antrian Quality Control</h3>
            </div>
            <div class="panel-body">

                {{-- Status Cards --}}
                <div class="status-nav-wrapper">
                    <ul class="status-nav">
                        <li class="status-item">
                            <a href="javascript:void(0)" data-status="antrian" class="status-link status-filter-link {{ ($statusFilter ?? 'antrian') === 'antrian' ? 'active' : '' }}">
                                <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Antrian QC</span>
                                    <span class="status-count">{{ $totalCount }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" data-status="Check QC" class="status-link status-filter-link {{ ($statusFilter ?? '') === 'Check QC' ? 'active' : '' }}">
                                <span class="status-icon bg-warning"><i class="fa fa-clock-o"></i></span>
                                <div class="status-info">
                                    <span class="status-label">CHECK QC</span>
                                    <span class="status-count">{{ $statusCounts['check_qc'] }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" data-status="Karantina" class="status-link status-filter-link {{ ($statusFilter ?? '') === 'Karantina' ? 'active' : '' }}">
                                <span class="status-icon bg-info"><i class="fa fa-exclamation-triangle"></i></span>
                                <div class="status-info">
                                    <span class="status-label">KARANTINA</span>
                                    <span class="status-count">{{ $statusCounts['karantina'] }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" data-status="Release" class="status-link status-filter-link {{ ($statusFilter ?? '') === 'Release' ? 'active' : '' }}">
                                <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                <div class="status-info">
                                    <span class="status-label">RELEASE</span>
                                    <span class="status-count">{{ $statusCounts['release'] }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" data-status="Tolak" class="status-link status-filter-link {{ ($statusFilter ?? '') === 'Tolak' ? 'active' : '' }}">
                                <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                <div class="status-info">
                                    <span class="status-label">TOLAK</span>
                                    <span class="status-count">{{ $statusCounts['tolak'] }}</span>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                {{-- Quick Filter --}}
                <div class="filter-box" style="background:#f9f9f9;border:1px solid #ddd;border-radius:4px;padding:12px 16px;margin-bottom:16px;">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Cari Batch / Item</label>
                                <input type="text" id="filter-search" class="form-control" placeholder="Ketik batch number atau nama item...">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="button" id="btn-reset" class="btn btn-default btn-block">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped" id="table-qc">
                        <thead>
                            <tr>
                                <th>Batch Number</th>
                                <th>Nama Item</th>
                                @unless($isProdukJadi ?? false)
                                <th>Jenis Gudang</th>
                                @endunless
                                <th>Tanggal Masuk</th>
                                @if($isBahanBaku ?? false)
                                <th>Expired Date</th>
                                @endif
                                <th>Qty Total</th>
                                @unless($isProdukJadi ?? false)
                                <th>Supplier</th>
                                @endunless
                                <th>Status QC</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    let params = new URLSearchParams(window.location.search);
    let currentStatus = params.get('status_filter') || 'antrian';

    let table = $('#table-qc').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ url()->current() }}",
            data: function (d) {
                d.status_filter = currentStatus;
                d.search = $('#filter-search').val();
            }
        },
        columns: [
            { data: 'batch_number', name: 'batch_number' },
            { data: 'item_name', name: 'item_name' },
            @unless($isProdukJadi ?? false)
            { data: 'warehouses_category', name: 'warehouses_category' },
            @endunless
            { data: 'date_in_fmt', name: 'date_in' },
            @if($isBahanBaku ?? false)
            { data: 'expired_date_fmt', name: 'expiry_date', orderable: false, searchable: false },
            @endif
            { data: 'qty_display', name: 'qty_total', orderable: false, searchable: false },
            @unless($isProdukJadi ?? false)
            { data: 'supplier_name', name: 'supplier_name' },
            @endunless
            { data: 'status_badge', name: 'status_qc' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[{{ ($isProdukJadi ?? false) ? 2 : 3 }}, 'desc']],
        pageLength: 25,
        language: {
            processing: "Memuat data...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada stok dalam antrian QC",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    // Filter search custom dengan debounce
    let searchTimeout;
    $('#filter-search').on('keyup', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            table.draw();
        }, 500);
    });

    // Filter status via AJAX (tanpa reload halaman)
    $(document).on('click', '.status-filter-link', function () {
        $('.status-filter-link').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');

        var url = new URL(window.location.href);
        url.searchParams.set('status_filter', currentStatus);
        window.history.replaceState({}, '', url);

        table.ajax.reload(null, false);
    });

    // Reset filter
    $('#btn-reset').on('click', function () {
        $('#filter-search').val('');
        currentStatus = 'antrian';
        $('.status-filter-link').removeClass('active');
        $('.status-filter-link[data-status="antrian"]').addClass('active');

        var url = new URL(window.location.href);
        url.searchParams.set('status_filter', 'antrian');
        window.history.replaceState({}, '', url);

        table.ajax.reload(null, false);
    });
});
</script>
@endpush