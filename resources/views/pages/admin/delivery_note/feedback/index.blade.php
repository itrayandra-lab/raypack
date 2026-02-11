@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view sample feedback')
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
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-comments"></i> {{ $page }}
                    <span class="badge badge-warning pull-right" style="font-size: 10px;">MKT</span>
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Lihat dan berikan feedback untuk sampel yang telah dikirim ke customer. Anda dapat melihat detail pengiriman dan memberikan catatan feedback.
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
                                        <a href="javascript:void(0)" class="status-link status-filter active" data-status="sent">
                                            <span class="status-icon bg-warning">
                                                <i class="fa fa-clock-o"></i>
                                            </span>
                                            <div class="status-info">
                                                <span class="status-label">Menunggu Konfirmasi</span>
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
                                            <span class="status-icon bg-info">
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
                                                <span class="status-label">Ditolak</span>
                                                <span class="status-count">{{ $statusCounts['cancelled'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <table id="feedback-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="15%">No. SJ & Tanggal</th>
                            <th width="25%">Customer</th>
                            <th width="15%">Pengirim</th>
                            <th width="15%">Penerima</th>
                            <th width="10%">Jumlah Item</th>
                            <th width="10%">Status</th>
                            <th width="5%">Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcannot
@endsection

@push('styles')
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
.bg-warning { background-color: #f39c12; }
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
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    @can('view sample feedback')
    let currentStatus = 'sent'; // Default filter untuk marketing
    
    const table = $('#feedback-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('delivery-note.feedback.index') }}",
            data: function(d) {
                d.status = currentStatus;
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
            { data: 'status_info', name: 'status_delivery' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[1, 'desc']],
        pageLength: 25
    });

    // Status filter functionality
    $('.status-filter').on('click', function(e) {
        e.preventDefault();
        
        const status = $(this).data('status');
        currentStatus = status;
        
        // Update active state
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        
        // Reload table with new filter
        table.ajax.reload();
    });

    // Function to update status counts
    function updateStatusCounts() {
        $.get("{{ route('delivery-note.feedback.index') }}", { get_counts: true })
            .done(function(data) {
                $('.status-filter[data-status="sent"]').find('.status-count').text(data.sent || 0);
                $('.status-filter[data-status="received"]').find('.status-count').text(data.received || 0);
                $('.status-filter[data-status="revision"]').find('.status-count').text(data.revision || 0);
                $('.status-filter[data-status="cancelled"]').find('.status-count').text(data.cancelled || 0);
                
                const total = (data.sent || 0) + (data.received || 0) + (data.revision || 0) + (data.cancelled || 0);
                $('.status-filter[data-status="all"]').find('.status-count').text(total);
            });
    }

    // Update counts every 30 seconds
    setInterval(updateStatusCounts, 30000);
    @endcan
});
</script>
@endpush