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

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif

                {{-- Status Filter Cards --}}
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="status-nav-wrapper">
                            <ul class="status-nav">
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                        <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Semua</span>
                                            <span class="status-count" id="count-all">{{ $totalCount }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="new">
                                        <span class="status-icon bg-primary"><i class="fa fa-file-o"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Baru</span>
                                            <span class="status-count" id="count-new">{{ $statusCounts['new'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="process">
                                        <span class="status-icon bg-warning"><i class="fa fa-clock-o"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Proses</span>
                                            <span class="status-count" id="count-process">{{ $statusCounts['process'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="approved">
                                        <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Disetujui</span>
                                            <span class="status-count" id="count-approved">{{ $statusCounts['approved'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="rejected">
                                        <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Ditolak</span>
                                            <span class="status-count" id="count-rejected">{{ $statusCounts['rejected'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="done">
                                        <span class="status-icon bg-info"><i class="fa fa-check-circle"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Selesai</span>
                                            <span class="status-count" id="count-done">{{ $statusCounts['done'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="sent">
                                        <span class="status-icon bg-teal"><i class="fa fa-send"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Terkirim</span>
                                            <span class="status-count" id="count-sent">{{ $statusCounts['sent'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="panel-action" style="margin-bottom:16px;">
                    @can('create prototype requests')
                    <a href="{{ route('prototype-requests.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Permintaan Prototype
                    </a>
                    @endcan
                </div>

                <table id="table-prototype" class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>No Request</th>
                            <th>No Formulasi</th>
                            <th>Nama Produk</th>
                            <th>Netto</th>
                            <th>Satuan</th>
                            <th>Quantity</th>
                            <th>Kemasan</th>
                            <th>Status</th>
                            <th>Dibuat Oleh</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.status-nav-wrapper {
    overflow-x: auto;
    padding-bottom: 8px;
    margin-bottom: 8px;
}
.status-nav-wrapper::-webkit-scrollbar { display: none; }
.status-nav {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 10px;
    min-width: max-content;
}
.status-item { flex: 1; }
.status-link {
    display: flex;
    align-items: center;
    padding: 10px 14px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    text-decoration: none !important;
    transition: all 0.2s;
    min-width: 110px;
}
.status-link:hover { background: #f9f9f9; border-color: #ccc; }
.status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
.status-icon {
    width: 32px; height: 32px;
    border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    margin-right: 10px;
    color: #fff; font-size: 14px; flex-shrink: 0;
}
.bg-gray    { background-color: #808b96; }
.bg-primary { background-color: #337ab7; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-danger  { background-color: #e74c3c; }
.bg-info    { background-color: #3498db; }
.bg-teal    { background-color: #1abc9c; }
.status-info { display: flex; flex-direction: column; }
.status-label {
    font-size: 10px; color: #888;
    font-weight: 600; text-transform: uppercase;
    line-height: 1; margin-bottom: 4px;
}
.status-count { font-size: 18px; font-weight: 700; color: #333; line-height: 1; }
.status-link.active .status-label { color: #337ab7; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    let currentStatus = 'all';

    const table = $('#table-prototype').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('prototype-requests.index') }}',
            data: function (d) { d.status_filter = currentStatus; }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'no_request' },
            { data: 'no_formulasi' },
            { data: 'nama_produk', defaultContent: '-' },
            { data: 'netto_fmt', searchable: false },
            { data: 'satuan_name' },
            { data: 'quantity_fmt', searchable: false },
            { data: 'kemasan', defaultContent: '-' },
            { data: 'status_badge', orderable: false },
            { data: 'creator_name' },
            { data: 'created_date' },
            { data: 'action', orderable: false, searchable: false },
        ]
    });

    // Klik filter status
    $('.status-filter').on('click', function () {
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    // Update count setelah reload
    function updateCounts() {
        $.get('{{ route('prototype-requests.status-counts') }}', function (res) {
            $('#count-all').text(res.total);
            $('#count-new').text(res.counts.new || 0);
            $('#count-process').text(res.counts.process || 0);
            $('#count-approved').text(res.counts.approved || 0);
            $('#count-rejected').text(res.counts.rejected || 0);
            $('#count-done').text(res.counts.done || 0);
            $('#count-sent').text(res.counts.sent || 0);
        });
    }

    table.on('draw', function () { updateCounts(); });
});
</script>
@endpush
