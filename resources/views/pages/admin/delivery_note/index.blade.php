@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view delivery notes')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>{{ $page }}</strong>.</p>
                    <hr>
                    <p class="mb-0">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-home"></i> Kembali ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-truck"></i> {{ $page }}
                    <span class="badge badge-success pull-right" style="font-size: 10px;">RND</span>
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Kelola surat jalan pengiriman sampel ke customer. Anda dapat membuat surat jalan baru, mengedit yang masih draft, dan mencetak dokumen surat jalan.
                </div>

                <!-- Status Filter -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="status-filter-container">
                            <div class="status-nav-wrapper">
                                <ul class="status-nav">
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="all">
                                            <span class="status-icon bg-gray">
                                                <i class="fa fa-list"></i>
                                            </span>
                                            <div class="status-info">
                                                <span class="status-label">Semua</span>
                                                <span class="status-count">{{ $totalCount }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="draft">
                                            <span class="status-icon bg-secondary">
                                                <i class="fa fa-file-o"></i>
                                            </span>
                                            <div class="status-info">
                                                <span class="status-label">Draft</span>
                                                <span class="status-count">{{ $statusCounts['draft'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="sent">
                                            <span class="status-icon bg-info">
                                                <i class="fa fa-paper-plane"></i>
                                            </span>
                                            <div class="status-info">
                                                <span class="status-label">Terkirim</span>
                                                <span class="status-count">{{ $statusCounts['sent'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="received">
                                            <span class="status-icon bg-success">
                                                <i class="fa fa-check"></i>
                                            </span>
                                            <div class="status-info">
                                                <span class="status-label">Diterima</span>
                                                <span class="status-count">{{ $statusCounts['received'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="revision">
                                            <span class="status-icon bg-warning">
                                                <i class="fa fa-refresh"></i>
                                            </span>
                                            <div class="status-info">
                                                <span class="status-label">Revisi</span>
                                                <span class="status-count">{{ $statusCounts['revision'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="cancelled">
                                            <span class="status-icon bg-danger">
                                                <i class="fa fa-times"></i>
                                            </span>
                                            <div class="status-info">
                                                <span class="status-label">Dibatalkan</span>
                                                <span class="status-count">{{ $statusCounts['cancelled'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel-action mb-3">
                    @can('create delivery notes')
                    <a href="{{ route('delivery-note.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Buat Surat Jalan Baru
                    </a>
                    @endcan
                </div>

                <table id="deliveries-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="15%">No. SJ & Tanggal</th>
                            <th width="20%">Customer</th>
                            <th width="15%">Pengirim</th>
                            <th width="15%">Penerima</th>
                            <th width="10%">Jumlah Item</th>
                            <th width="10%">Status</th>
                            @canany(['edit delivery notes', 'delete delivery notes', 'print delivery notes'])
                            <th width="10%">Action</th>
                            @endcanany
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcannot
@endsection

@push('scripts')
<style>
.status-nav-wrapper {
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 10px;
}

.status-nav-wrapper::-webkit-scrollbar {
    display: none;
}

.status-nav {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 12px;
    min-width: max-content;
}

.status-item {
    flex: 1;
}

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

.status-link:hover {
    background: #fcfcfc;
    border-color: #ccc;
}

.status-link.active {
    border-color: #337ab7;
    background: #f4f8fb;
    border-width: 2px;
}

.status-icon {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 12px;
    color: #fff;
    font-size: 14px;
}

.bg-gray { background-color: #808b96; }
.bg-secondary { background-color: #6c757d; }
.bg-info { background-color: #3498db; }
.bg-success { background-color: #27ae60; }
.bg-danger { background-color: #e74c3c; }

.status-info {
    display: flex;
    flex-direction: column;
}

.status-label {
    font-size: 11px;
    color: #888;
    font-weight: 600;
    text-transform: uppercase;
    line-height: 1;
    margin-bottom: 4px;
}

.status-count {
    font-size: 16px;
    font-weight: 700;
    color: #333;
    line-height: 1;
}

.status-link.active .status-label {
    color: #337ab7;
}
</style>

<script>
$(document).ready(function() {
    @can('view delivery notes')
    let currentStatusFilter = 'draft'; // Default filter
    
    const table = $('#deliveries-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('delivery-note.index') }}",
            data: function(d) {
                d.status_filter = currentStatusFilter;
            },
            error: function(xhr, error, code) {
                console.log('Ajax error:', xhr.responseText);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat memuat data: ' + xhr.status + ' ' + xhr.statusText
                });
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'sj_info', name: 'sj_no' },
            { data: 'customer_info', name: 'customer.nama_customer' },
            { data: 'sender_info', name: 'sender.name' },
            { data: 'receiver_info', name: 'receiver_name' },
            { data: 'items_count', name: 'items_count', orderable: false },
            { data: 'status_info', name: 'status_delivery' }
            @canany(['edit delivery notes', 'delete delivery notes', 'print delivery notes'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ],
        order: [[1, 'desc']],
        pageLength: 25
    });

    // Set default active filter
    $('.status-filter').removeClass('active');
    $('.status-filter[data-status="draft"]').addClass('active');

    // Handle status filter clicks
    $('.status-filter').on('click', function() {
        const status = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatusFilter = status;
        
        table.ajax.reload();
    });

    // Update status counts after operations
    function updateStatusCounts() {
        $.ajax({
            url: "{{ route('delivery-note.status-counts') }}",
            method: 'GET',
            success: function(response) {
                if (response.statusCounts) {
                    $('.status-filter[data-status="all"] .status-count').text(response.totalCount);
                    $('.status-filter[data-status="draft"] .status-count').text(response.statusCounts.draft);
                    $('.status-filter[data-status="sent"] .status-count').text(response.statusCounts.sent);
                    $('.status-filter[data-status="received"] .status-count').text(response.statusCounts.received);
                    $('.status-filter[data-status="revision"] .status-count').text(response.statusCounts.revision);
                    $('.status-filter[data-status="cancelled"] .status-count').text(response.statusCounts.cancelled);
                }
            }
        });
    }

    @can('delete delivery notes')
    // Delete delivery
    $(document).on('click', '.delete-delivery', function() {
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Hapus Surat Jalan?',
            text: 'Surat jalan yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('delivery-note.destroy', ':id') }}".replace(':id', id),
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        table.ajax.reload();
                        updateStatusCounts();
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Gagal menghapus surat jalan'
                        });
                    }
                });
            }
        });
    });
    @endcan

    // Handle status dropdown change
    $(document).on('change', '.status-dropdown', function() {
        const id = $(this).data('id');
        const newStatus = $(this).val();
        const dropdown = $(this);
        const originalStatus = dropdown.find('option:selected').data('original') || dropdown.find('option[selected]').val();
        
        const statusLabels = {
            'draft': 'Draft',
            'sent': 'Terkirim',
            'received': 'Diterima',
            'revision': 'Revisi',
            'cancelled': 'Dibatalkan'
        };
        
        Swal.fire({
            title: 'Konfirmasi Update Status',
            text: 'Apakah Anda yakin ingin mengubah status menjadi "' + statusLabels[newStatus] + '"?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Update',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#28a745'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('delivery-note.update-status', ':id') }}".replace(':id', id),
                    method: 'POST',
                    data: {
                        status: newStatus,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        table.ajax.reload();
                        updateStatusCounts();
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        // Revert dropdown to original value
                        dropdown.val(originalStatus);
                        
                        let message = 'Terjadi kesalahan';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: message
                        });
                    }
                });
            } else {
                // Revert dropdown to original value
                dropdown.val(originalStatus);
            }
        });
    });
    @endcan
});
</script>
@endpush