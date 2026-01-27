@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view formulas')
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
        <!-- Dashboard Stats -->
        <div class="row">
            <div class="col-md-2">
                <div class="panel panel-primary">
                    <div class="panel-body text-center">
                        <h3 class="text-primary">{{ $stats['total_count'] }}</h3>
                        <p class="mb-0">Total</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-secondary">
                    <div class="panel-body text-center">
                        <h3 class="text-muted">{{ $stats['draft_count'] }}</h3>
                        <p class="mb-0">Draft</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-warning">
                    <div class="panel-body text-center">
                        <h3 class="text-warning">{{ $stats['checking_count'] }}</h3>
                        <p class="mb-0">Checking</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-success">
                    <div class="panel-body text-center">
                        <h3 class="text-success">{{ $stats['release_count'] }}</h3>
                        <p class="mb-0">Release</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-info">
                    <div class="panel-body text-center">
                        <h3 class="text-info">{{ $stats['update_count'] }}</h3>
                        <p class="mb-0">Update</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-danger">
                    <div class="panel-body text-center">
                        @can('view pending requests')
                        <a href="{{ route('formulas.pending-requests') }}" class="text-decoration-none">
                            <h3 class="text-danger">
                                @php
                                    $pendingRequests = \App\Models\SampleRequest::where('status', 'release')
                                        ->whereDoesntHave('formulas')->count();
                                @endphp
                                {{ $pendingRequests }}
                            </h3>
                            <p class="mb-0">Pending</p>
                        </a>
                        @else
                        <h3 class="text-danger">
                            @php
                                $pendingRequests = \App\Models\SampleRequest::where('status', 'release')
                                    ->whereDoesntHave('formulas')->count();
                            @endphp
                            {{ $pendingRequests }}
                        </h3>
                        <p class="mb-0">Pending</p>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
        
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create formulas')
                    <a href="{{ route('formulas.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>Buat Formulasi Baru</span>
                    </a>
                    @endcan
                    @can('view pending requests')
                    <a href="{{ route('formulas.pending-requests') }}" class="btn btn-warning btn-sm">
                        <i class="fa fa-clock-o"></i> <span>Request Pending</span>
                        @if($pendingRequests > 0)
                            <span class="badge badge-danger">{{ $pendingRequests }}</span>
                        @endif
                    </a>
                    @endcan
                </div>

                <!-- Status Filter -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="status-filter-container">
                            <div class="status-nav-wrapper">
                                <ul class="status-nav">
                                    @if(count($allowedStatuses) > 1)
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                            <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Semua</span>
                                                <span class="status-count">{{ $totalCount }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    @endif
                                    @if(in_array('draft', $allowedStatuses))
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter {{ count($allowedStatuses) == 1 && in_array('draft', $allowedStatuses) ? 'active' : '' }}" data-status="draft">
                                            <span class="status-icon bg-secondary"><i class="fa fa-file-o"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Draft</span>
                                                <span class="status-count">{{ $statusCounts['draft'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    @endif
                                    @if(in_array('checking', $allowedStatuses))
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter {{ count($allowedStatuses) == 1 && in_array('checking', $allowedStatuses) ? 'active' : '' }}" data-status="checking">
                                            <span class="status-icon bg-warning"><i class="fa fa-search"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Checking</span>
                                                <span class="status-count">{{ $statusCounts['checking'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    @endif
                                    @if(in_array('release', $allowedStatuses))
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter {{ count($allowedStatuses) == 1 && in_array('release', $allowedStatuses) ? 'active' : '' }}" data-status="release">
                                            <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Release</span>
                                                <span class="status-count">{{ $statusCounts['release'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <table id="formulas-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Formulasi</th>
                            <th>No. Request</th>
                            <th>Produk & Customer</th>
                            <th>Trial & Seq</th>
                            <th>Tim & Spesifikasi</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            @if(auth()->user()->can('view formulas') || auth()->user()->can('edit formulas'))
                            <th>Aksi</th>
                            @endif
                            @can('create trial')
                            <th>Trial Baru</th>
                            @endcan
                            @can('edit formulas')
                            <th>Edit/Fase</th>
                            @endcan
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
.bg-secondary { background-color: #95a5a6; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-info { background-color: #3498db; }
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
    @if(auth()->user()->can('view formulas'))
    let currentStatusFilter = 'all';
    
    const table = $('#formulas-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('formulas.index') }}",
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
            { data: 'formula_no_link', name: 'formula_no' },
            { data: 'sample_request_no', name: 'sample_request_no' },
            { data: 'product_info', name: 'product_name' },
            { data: 'trial_sequence_info', name: 'trial_no' },
            { data: 'team_specs_info', name: 'formulator_name' },
            { data: 'status_badge', name: 'status' },
            { data: 'created_date', name: 'created_at' }
            @if(auth()->user()->can('view formulas') || auth()->user()->can('edit formulas'))
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endif
            @if(auth()->user()->can('create trial'))
            ,{ data: 'trial_action', name: 'trial_action', orderable: false, searchable: false }
            @endif
            @if(auth()->user()->can('edit formulas'))
            ,{ data: 'edit_action', name: 'edit_action', orderable: false, searchable: false }
            @endif
        ],
        order: [[0, 'asc']]
    });

    // Status filter functionality
    $('.status-filter').on('click', function() {
        const status = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatusFilter = status;
        table.ajax.reload();
    });

    // Update status counts
    function updateStatusCounts() {
        $.ajax({
            url: "{{ route('formulas.status-counts') }}",
            method: 'GET',
            success: function(response) {
                $('.status-filter[data-status="all"] .status-count').text(response.total);
                $('.status-filter[data-status="draft"] .status-count').text(response.counts.draft || 0);
                $('.status-filter[data-status="checking"] .status-count').text(response.counts.checking || 0);
                $('.status-filter[data-status="release"] .status-count').text(response.counts.release || 0);
                $('.status-filter[data-status="update"] .status-count').text(response.counts.update || 0);
            }
        });
    }
    @endif

    @if(auth()->user()->can('edit formulas'))
    // Handle delete formula
    $(document).on('click', '.delete-formula', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Hapus Formulasi?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('formulas.destroy', ':id') }}".replace(':id', id),
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message,
                            timer: 2000
                        });
                        table.ajax.reload();
                        updateStatusCounts();
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.error || xhr.responseJSON?.message || 'Gagal menghapus formulasi'
                        });
                    }
                });
            }
        });
    });
    @endif
});
</script>
@endpush