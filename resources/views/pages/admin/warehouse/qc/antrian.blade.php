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
                            <a href="javascript:void(0)" data-status="semua" class="status-link status-filter-link {{ ($statusFilter ?? '') === 'semua' ? 'active' : '' }}">
                                <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                <div class="status-info">
                                    <span class="status-label">SEMUA</span>
                                    <span class="status-count">{{ $statusCounts['semua'] }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" data-status="Draft" class="status-link status-filter-link {{ ($statusFilter ?? '') === 'Draft' ? 'active' : '' }}">
                                <span class="status-icon bg-gray"><i class="fa fa-file-o"></i></span>
                                <div class="status-info">
                                    <span class="status-label">DRAFT</span>
                                    <span class="status-count">{{ $statusCounts['draft'] }}</span>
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

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped" id="table-qc">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th style="width:150px;">QC / Batch</th>
                                <th>Produk</th>
                                <th style="width:140px;">Kedatangan</th>
                                <th style="width:150px;">Tanggal / Checker</th>
                                <th>Status</th>
                                <th style="width:100px;">Aksi</th>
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
    const defaultStatus = 'Draft';
    let currentStatus = params.get('status_filter') || defaultStatus;

    let table = $('#table-qc').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ url()->current() }}",
            data: function (d) {
                d.status_filter = currentStatus;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'qc_info', name: 'qc_info', orderable: false },
            { data: 'produk', name: 'produk', orderable: false },
            { data: 'kedatangan', name: 'kedatangan', orderable: false, searchable: false },
            { data: 'tgl', name: 'tgl', orderable: false, searchable: false },
            { data: 'status_badge', name: 'status_qc', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [],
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
});
</script>
@endpush