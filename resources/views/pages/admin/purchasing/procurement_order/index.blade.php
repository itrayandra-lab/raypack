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

                {{-- Status Filter --}}
                <div class="status-nav-wrapper" style="margin-bottom:16px">
                    <ul class="status-nav">
                        @php
                            $navItems = [
                                ['status' => 'all',       'label' => 'Semua',                    'icon' => 'fa-list',         'bg' => 'bg-gray'],
                                ['status' => 'Draft',     'label' => 'Draft',                    'icon' => 'fa-file-o',       'bg' => 'bg-gray-dark'],
                                ['status' => 'Sent',      'label' => 'Terkirim ke Supplier',     'icon' => 'fa-paper-plane',  'bg' => 'bg-info'],
                                ['status' => 'Open',      'label' => 'Sedang Diterima',          'icon' => 'fa-folder-open',  'bg' => 'bg-primary'],
                                ['status' => 'Closed',    'label' => 'Selesai',                  'icon' => 'fa-check-circle', 'bg' => 'bg-success'],
                                ['status' => 'Cancelled', 'label' => 'Dibatalkan',               'icon' => 'fa-ban',          'bg' => 'bg-danger'],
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

                @can('create procurement orders')
                <div style="margin-bottom:12px">
                    <a href="{{ route('procurement-orders.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Procurement Order
                    </a>
                </div>
                @endcan

                <table id="po-table" class="table table-bordered table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>No PO</th>
                            <th>Tanggal</th>
                            <th>Supplier</th>
                            <th>Grand Total</th>
                            <th>Status</th>
                            <th>Dibuat Oleh</th>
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
.bg-info { background-color: #3498db; }
.bg-primary { background-color: #337ab7; }
.bg-success { background-color: #27ae60; }
.bg-danger { background-color: #e74c3c; }
.status-info { display: flex; flex-direction: column; }
.status-label { font-size: 10px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
.status-count { font-size: 18px; font-weight: 700; color: #333; line-height: 1; }
.status-link.active .status-label { color: #337ab7; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    let currentStatus = 'all';

    const table = $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('procurement-orders.index') }}",
            data: function (d) { d.status_filter = currentStatus; }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'po_number_link', name: 'po_number' },
            { data: 'po_date_fmt', name: 'po_date' },
            { data: 'supplier_name', name: 'supplier.supplier_name' },
            { data: 'grand_total_fmt', orderable: false, searchable: false, className: 'text-right' },
            { data: 'status_badge', orderable: false },
            { data: 'created_by_name', name: 'createdBy.name' },
            { data: 'action', orderable: false, searchable: false },
        ]
    });

    $('.status-filter').on('click', function () {
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    window.deletePO = function (id) {
        Swal.fire({ title: 'Hapus Procurement Order?', text: 'Data tidak dapat dikembalikan.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal' })
        .then(r => {
            if (r.isConfirmed) {
                $.ajax({ url: "{{ url('portal/procurement-orders') }}/" + id, type: 'DELETE', data: { _token: "{{ csrf_token() }}" } })
                    .done(res => { table.ajax.reload(); Swal.fire('Dihapus', res.message, 'success'); })
                    .fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error'));
            }
        });
    };
});
</script>
@endpush
