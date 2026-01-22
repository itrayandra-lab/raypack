@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('monitoring all sample requests')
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
        <div class="row">
            <div class="col-md-2">
                <div class="panel panel-primary">
                    <div class="panel-body text-center">
                        <h3 class="text-primary">{{ $stats['total_count'] }}</h3>
                        <p class="mb-0">Total Request</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-info">
                    <div class="panel-body text-center">
                        <h3 class="text-info">{{ $stats['new_count'] }}</h3>
                        <p class="mb-0">Baru</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-warning">
                    <div class="panel-body text-center">
                        <h3 class="text-warning">{{ $stats['pending_count'] }}</h3>
                        <p class="mb-0">Pending</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-success">
                    <div class="panel-body text-center">
                        <h3 class="text-success">{{ $stats['release_count'] }}</h3>
                        <p class="mb-0">Disetujui</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-danger">
                    <div class="panel-body text-center">
                        <h3 class="text-danger">{{ $stats['reject_count'] }}</h3>
                        <p class="mb-0">Ditolak</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-default">
                    <div class="panel-body text-center">
                        <h3 class="text-muted">{{ $userDivisionName }}</h3>
                        <p class="mb-0">Divisi Anda</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Halaman ini menampilkan semua sample request dari seluruh divisi untuk keperluan monitoring dan koordinasi.
                </div>

                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="status-filter-container">
                            <div class="status-nav-wrapper">
                                <ul class="status-nav">
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                            <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Semua</span>
                                                <span class="status-count">{{ $totalCount }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="new">
                                            <span class="status-icon bg-info"><i class="fa fa-file-o"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Baru</span>
                                                <span class="status-count">{{ $statusCounts['new'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="pending">
                                            <span class="status-icon bg-warning"><i class="fa fa-clock-o"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Review</span>
                                                <span class="status-count">{{ $statusCounts['pending'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="release">
                                            <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Disetujui</span>
                                                <span class="status-count">{{ $statusCounts['release'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="reject">
                                            <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Ditolak</span>
                                                <span class="status-count">{{ $statusCounts['reject'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <table id="requests-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Request</th>
                            <th>Customer</th>
                            <th>Brand</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Dibuat Oleh</th>
                            <th>Target Price</th>
                            <th>Status</th>
                            <th>Action</th>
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
.bg-info { background-color: #3498db; }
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

<script>
$(document).ready(function() {
    @if(auth()->user()->can('monitoring all sample requests'))
    let currentStatusFilter = 'all'; 
    
    const table = $('#requests-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('sample-requests.index') }}",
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
            { data: 'no_request', name: 'no_request' },
            { data: 'customer_name', name: 'customer_name' },
            { data: 'brand_name', name: 'brand_name' },
            { data: 'product_name', name: 'product_name' },
            { data: 'category_name', name: 'category_name' },
            { data: 'creator_info', name: 'creator_info', orderable: false },
            { data: 'target_price_display', name: 'target_price' },
            { data: 'status_badge', name: 'status' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    $('.status-filter').on('click', function() {
        const status = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatusFilter = status;
        table.ajax.reload();
    });
    
    function updateStatusCounts() {
        $.ajax({
            url: "{{ route('sample-requests.status-counts') }}",
            method: 'GET',
            success: function(response) {
                $('.status-filter[data-status="all"] .status-count').text(response.total);
                $('.status-filter[data-status="new"] .status-count').text(response.counts.new || 0);
                $('.status-filter[data-status="pending"] .status-count').text(response.counts.pending || 0);
                $('.status-filter[data-status="release"] .status-count').text(response.counts.release || 0);
                $('.status-filter[data-status="reject"] .status-count').text(response.counts.reject || 0);
            }
        });
    }
    @endif
});
</script>
@endpush