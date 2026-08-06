@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <div class="status-filter-container">
                    <div class="status-nav-wrapper">
                        <ul class="status-nav">
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link {{ $statusFilter === 'all' ? 'active' : '' }}" data-status="all">
                                    <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                    <div class="status-info">
                                        <span class="status-label">Semua QC</span>
                                        <span class="status-count">{{ $totalCount }}</span>
                                    </div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link {{ $statusFilter === 'menunggu_qc' ? 'active' : '' }}" data-status="menunggu_qc">
                                    <span class="status-icon bg-info"><i class="fa fa-clock-o"></i></span>
                                    <div class="status-info">
                                        <span class="status-label">Menunggu QC</span>
                                        <span class="status-count">{{ $statusCounts['menunggu_qc'] }}</span>
                                    </div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link {{ $statusFilter === 'karantina' ? 'active' : '' }}" data-status="karantina">
                                    <span class="status-icon bg-warning"><i class="fa fa-exclamation-triangle"></i></span>
                                    <div class="status-info">
                                        <span class="status-label">Karantina</span>
                                        <span class="status-count">{{ $statusCounts['karantina'] }}</span>
                                    </div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link {{ $statusFilter === 'release' ? 'active' : '' }}" data-status="release">
                                    <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                    <div class="status-info">
                                        <span class="status-label">Release</span>
                                        <span class="status-count">{{ $statusCounts['release'] }}</span>
                                    </div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link {{ $statusFilter === 'reject' ? 'active' : '' }}" data-status="reject">
                                    <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                    <div class="status-info">
                                        <span class="status-label">Reject</span>
                                        <span class="status-count">{{ $statusCounts['reject'] }}</span>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div style="margin-top:15px;">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            {{ session('success') }}
                        </div>
                    @endif
                </div>

                <div class="table-responsive" style="margin-top:15px;">
                    <table id="qc-penimbangan-table" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>No. Batch</th>
                                <th>Produk</th>
                                <th>Total Produksi</th>
                                <th>No. Formula</th>
                                <th>Status</th>
                                <th style="width:80px;">Aksi</th>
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
    .status-nav-wrapper {
        overflow-x: auto;
        padding-bottom: 10px;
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
    .status-info { display: flex; flex-direction: column; }
    .status-label {
        font-size: 11px; color: #888; font-weight: 600;
        text-transform: uppercase; line-height: 1; margin-bottom: 4px;
    }
    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
    .status-link.active .status-label { color: #337ab7; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    let currentStatus = '{{ $statusFilter }}';

    const table = $('#qc-penimbangan-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('ppic.penimbangan.qc.index') }}',
            data: function (d) {
                d.status = currentStatus;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch', name: 'batch', orderable: false },
            { data: 'produk', name: 'produk', orderable: false },
            { data: 'total_produksi', name: 'total_produksi', orderable: false, searchable: false },
            { data: 'formula', name: 'formula', orderable: false },
            { data: 'status', name: 'status', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data penimbangan.",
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