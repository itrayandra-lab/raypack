@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<style>
    .status-nav-wrapper { overflow-x: auto; padding-bottom: 10px; }
    .status-nav-wrapper::-webkit-scrollbar { display: none; }
    .status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 12px; min-width: max-content; }
    .status-item { flex: 1; }
    .status-link { display: flex; align-items: center; padding: 10px 15px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s ease-in-out; }
    .status-link:hover { background: #fcfcfc; border-color: #ccc; }
    .status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
    .status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 12px; color: #fff; font-size: 14px; }
    .bg-gray { background-color: #808b96; }
    .bg-primary { background-color: #337ab7; }
    .bg-success { background-color: #27ae60; }
    .bg-danger { background-color: #e74c3c; }
    .bg-warning { background-color: #f0ad4e; }
    .bg-info { background-color: #5bc0de; }
    .bg-default { background-color: #95a5a6; }
    .status-info { display: flex; flex-direction: column; }
    .status-label { font-size: 11px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
    .status-link.active .status-label { color: #337ab7; }
    .table-responsive { overflow-x: visible; }
    .table-responsive .dropdown-menu { position: absolute !important; }
</style>
<div class="row" style="margin-bottom:15px;">
    <div class="col-md-12">
        <div class="status-filter-container">
            <div class="status-nav-wrapper">
                <ul class="status-nav">
                    <li class="status-item">
                        <a href="{{ route('ppic.filling.index', ['status' => 'semua']) }}" class="status-link {{ $statusFilter === 'semua' ? 'active' : '' }}" data-status="semua">
                            <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                            <div class="status-info">
                                <span class="status-label">Semua</span>
                                <span class="status-count">{{ $statusCounts['semua'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.filling.index', ['status' => 'draft']) }}" class="status-link {{ $statusFilter === 'draft' ? 'active' : '' }}" data-status="draft">
                            <span class="status-icon bg-default"><i class="fa fa-file-o"></i></span>
                            <div class="status-info">
                                <span class="status-label">Draft</span>
                                <span class="status-count">{{ $statusCounts['draft'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.filling.index', ['status' => 'proses']) }}" class="status-link {{ $statusFilter === 'proses' ? 'active' : '' }}" data-status="proses">
                            <span class="status-icon bg-warning"><i class="fa fa-play"></i></span>
                            <div class="status-info">
                                <span class="status-label">Diproses</span>
                                <span class="status-count">{{ $statusCounts['proses'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.filling.index', ['status' => 'pending']) }}" class="status-link {{ $statusFilter === 'pending' ? 'active' : '' }}" data-status="pending">
                            <span class="status-icon bg-info"><i class="fa fa-pause"></i></span>
                            <div class="status-info">
                                <span class="status-label">Ditunda</span>
                                <span class="status-count">{{ $statusCounts['pending'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.filling.index', ['status' => 'selesai']) }}" class="status-link {{ $statusFilter === 'selesai' ? 'active' : '' }}" data-status="selesai">
                            <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                            <div class="status-info">
                                <span class="status-label">Selesai</span>
                                <span class="status-count">{{ $statusCounts['selesai'] }}</span>
                            </div>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $pageTitle }}</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('info'))
                    <div class="alert alert-info alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('info') }}
                    </div>
                @endif

                <div class="table-responsive">
                    <table id="filling-table" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>No. Batch</th>
                                <th>Produk</th>
                                <th>Total Filling</th>
                                <th>QC Status</th>
                                <th>Status Filling</th>
                                <th style="width:100px;">Aksi</th>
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
<script>
$(document).ready(function () {
    let currentStatus = '{{ $statusFilter }}';

    const table = $('#filling-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('ppic.filling.index') }}',
            data: function (d) {
                d.status = currentStatus;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'no_batch', name: 'no_batch', orderable: false },
            { data: 'produk', name: 'produk', orderable: false },
            { data: 'total_filling', name: 'total_filling', orderable: false, searchable: false },
            { data: 'qc_status', name: 'qc_status', orderable: false, searchable: false },
            { data: 'status_filling', name: 'status_filling', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data filling.",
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

    $('.status-link').on('click', function (e) {
        e.preventDefault();
        $('.status-link').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });
});
</script>
@endpush