@extends('layouts.admin.app')
@section('title', 'Purchase Request')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Purchase Request</h3>
            </div>
            <div class="panel-body">

                {{-- Status Filter --}}
                <div class="status-nav-wrapper" style="margin-bottom:16px">
                    <ul class="status-nav">
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                <div class="status-info"><span class="status-label">Semua</span><span class="status-count" id="count-all">0</span></div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="Draft">
                                <span class="status-icon bg-gray-dark"><i class="fa fa-file-o"></i></span>
                                <div class="status-info"><span class="status-label">Draft</span><span class="status-count" id="count-Draft">0</span></div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="Submitted">
                                <span class="status-icon bg-warning"><i class="fa fa-paper-plane"></i></span>
                                <div class="status-info"><span class="status-label">Menunggu</span><span class="status-count" id="count-Submitted">0</span></div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="Approved">
                                <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                <div class="status-info"><span class="status-label">Disetujui</span><span class="status-count" id="count-Approved">0</span></div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="Rejected">
                                <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                <div class="status-info"><span class="status-label">Ditolak</span><span class="status-count" id="count-Rejected">0</span></div>
                            </a>
                        </li>
                    </ul>
                </div>

                @can('create purchase requests')
                <div style="margin-bottom:12px">
                    <a href="{{ route('purchase-requests.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Purchase Request
                    </a>
                </div>
                @endcan

                {{-- Tabel utama dengan expand --}}
                <table id="pr-table" class="table table-bordered table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th width="30px"></th>
                            <th>#</th>
                            <th>No Request</th>
                            <th>Tanggal</th>
                            <th>Pemohon</th>
                            <th>Jml Item</th>
                            <th>Progress Item</th>
                            <th>Mendesak</th>
                            <th>Status PR</th>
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
/* Status nav */
.status-nav-wrapper { overflow-x: auto; padding-bottom: 8px; }
.status-nav-wrapper::-webkit-scrollbar { display: none; }
.status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 10px; min-width: max-content; }
.status-item { flex: 1; }
.status-link { display: flex; align-items: center; padding: 10px 14px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s; min-width: 110px; }
.status-link:hover { background: #f9f9f9; border-color: #ccc; }
.status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
.status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 10px; color: #fff; font-size: 14px; flex-shrink: 0; }
.bg-gray { background-color: #808b96; }
.bg-gray-dark { background-color: #aaa; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-danger { background-color: #e74c3c; }
.status-info { display: flex; flex-direction: column; }
.status-label { font-size: 10px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
.status-count { font-size: 18px; font-weight: 700; color: #333; line-height: 1; }
.status-link.active .status-label { color: #337ab7; }

/* Progress bar item */
.item-progress { min-width: 120px; }
.item-progress .progress { margin-bottom: 2px; height: 10px; }
.item-progress small { font-size: 10px; color: #888; }

/* Expand row */
tr.detail-row td { background: #f9f9f9 !important; padding: 0 !important; }
.detail-inner { padding: 10px 20px; }
.detail-inner table { background: #fff; }
.detail-inner table thead th { background: #ecf0f1; font-size: 11px; }

/* Item status badge */
.badge-pending  { background-color: #95a5a6; }
.badge-approved { background-color: #27ae60; }
.badge-partial  { background-color: #f39c12; }
.badge-rejected { background-color: #e74c3c; }
.badge-hold     { background-color: #8e44ad; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    let currentStatus = 'all';

    const table = $('#pr-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('purchase-requests.index') }}",
            data: function (d) { d.status_filter = currentStatus; }
        },
        columns: [
            {
                // Tombol expand
                className: 'dt-control text-center',
                orderable: false,
                searchable: false,
                data: null,
                defaultContent: '<i class="fa fa-plus-circle text-primary" style="cursor:pointer"></i>'
            },
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'request_number' },
            { data: 'request_date_fmt' },
            { data: 'requester_name' },
            { data: 'items_count', orderable: false, searchable: false },
            { data: 'items_progress', orderable: false, searchable: false },
            { data: 'urgent_info', orderable: false, searchable: false },
            { data: 'status_badge', orderable: false },
            { data: 'action', orderable: false, searchable: false },
        ]
    });

    // Expand row → load detail items
    $('#pr-table tbody').on('click', 'td.dt-control', function () {
        const tr  = $(this).closest('tr');
        const row = table.row(tr);
        const icon = $(this).find('i');

        if (row.child.isShown()) {
            row.child.hide();
            tr.removeClass('shown');
            icon.removeClass('fa-minus-circle text-danger').addClass('fa-plus-circle text-primary');
        } else {
            const id = row.data().id;
            $.get("{{ url('portal/purchase-requests') }}/" + id + "/items-detail", function (html) {
                row.child(html).show();
                tr.addClass('shown');
                icon.removeClass('fa-plus-circle text-primary').addClass('fa-minus-circle text-danger');
            });
        }
    });

    // Filter status
    $('.status-filter').on('click', function () {
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    function updateCounts() {
        $.get("{{ route('purchase-requests.status-counts') }}", function (res) {
            $('#count-all').text(res.total);
            $('#count-Draft').text(res.counts.Draft || 0);
            $('#count-Submitted').text(res.counts.Submitted || 0);
            $('#count-Approved').text(res.counts.Approved || 0);
            $('#count-Rejected').text(res.counts.Rejected || 0);
        });
    }

    table.on('draw', updateCounts);

    // Actions
    window.submitRequest = function (id) {
        Swal.fire({ title: 'Ajukan Purchase Request?', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, Ajukan', cancelButtonText: 'Batal' })
        .then(r => { if (r.isConfirmed) $.post("{{ url('portal/purchase-requests') }}/" + id + "/submit", { _token: "{{ csrf_token() }}" }).done(res => { table.ajax.reload(); Swal.fire('Berhasil', res.message, 'success'); }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error')); });
    };
    window.approveRequest = function (id) {
        Swal.fire({ title: 'Setujui Purchase Request?', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, Setujui', cancelButtonText: 'Batal' })
        .then(r => { if (r.isConfirmed) $.post("{{ url('portal/purchase-requests') }}/" + id + "/approve", { _token: "{{ csrf_token() }}" }).done(res => { table.ajax.reload(); Swal.fire('Berhasil', res.message, 'success'); }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error')); });
    };
    window.rejectRequest = function (id) {
        Swal.fire({ title: 'Tolak Purchase Request?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Ya, Tolak', cancelButtonText: 'Batal' })
        .then(r => { if (r.isConfirmed) $.post("{{ url('portal/purchase-requests') }}/" + id + "/reject", { _token: "{{ csrf_token() }}" }).done(res => { table.ajax.reload(); Swal.fire('Berhasil', res.message, 'success'); }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error')); });
    };
    window.deleteRequest = function (id) {
        Swal.fire({ title: 'Hapus Purchase Request?', text: 'Data tidak dapat dikembalikan.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal' })
        .then(r => { if (r.isConfirmed) $.ajax({ url: "{{ url('portal/purchase-requests') }}/" + id, type: 'DELETE', data: { _token: "{{ csrf_token() }}" } }).done(res => { table.ajax.reload(); Swal.fire('Dihapus', res.message, 'success'); }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error')); });
    };
});
</script>
@endpush
