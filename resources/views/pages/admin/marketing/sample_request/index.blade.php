@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view marketing sample requests')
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
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-filter"></i> Filter Pencarian</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label>Customer</label>
                            <select id="filter-customer" class="form-control select2" style="width:100%;">
                                <option value="">Semua Customer</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}">{{ $c->nama_customer }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <div class="form-group">
                            <label>Brand</label>
                            <select id="filter-brand" class="form-control select2" style="width:100%;">
                                <option value="">Semua Brand</option>
                                @foreach($brands as $b)
                                    <option value="{{ $b->id }}">{{ $b->brand_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <div class="form-group">
                            <label>Dari Tanggal</label>
                            <input type="date" id="filter-date-from" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <div class="form-group">
                            <label>Sampai Tanggal</label>
                            <input type="date" id="filter-date-to" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-12">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <div style="display:flex;gap:6px;">
                                <button id="btn-apply-filter" class="btn btn-info"><i class="fa fa-filter"></i> Filter</button>
                                <button id="btn-reset-filter" class="btn btn-default"><i class="fa fa-refresh"></i> Reset</button>
                                @can('export marketing sample requests')
                                <a href="javascript:void(0)" id="btn-export-excel" class="btn btn-primary"><i class="fa fa-file-excel-o"></i> Export</a>
                                @endcan
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="status-filter-container">
                            <div class="status-nav-wrapper">
                                <ul class="status-nav">
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="all">
                                            <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">{{ __('page.msr_status_all') }}</span>
                                                <span class="status-count">{{ $totalCount }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="new">
                                            <span class="status-icon bg-info"><i class="fa fa-file-o"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">{{ __('page.msr_status_new') }}</span>
                                                <span class="status-count">{{ $statusCounts['new'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="pending">
                                            <span class="status-icon bg-warning"><i class="fa fa-clock-o"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">{{ __('page.msr_status_review') }}</span>
                                                <span class="status-count">{{ $statusCounts['pending'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="release">
                                            <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">{{ __('page.msr_status_approved') }}</span>
                                                <span class="status-count">{{ $statusCounts['release'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="reject">
                                            <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">{{ __('page.msr_status_rejected') }}</span>
                                                <span class="status-count">{{ $statusCounts['reject'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="hold">
                                            <span class="status-icon bg-info"><i class="fa fa-pause"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Hold</span>
                                                <span class="status-count">{{ $statusCounts['hold'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="cancel">
                                            <span class="status-icon bg-cancel"><i class="fa fa-ban"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Cancel</span>
                                                <span class="status-count">{{ $statusCounts['cancel'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel-action" style="margin-bottom: 20px;">
                    @can('create marketing sample requests')
                    <a href="{{ route('marketing.sample-requests.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>{{ __('page.msr_btn_create') }}</span>
                    </a>
                    @endcan
                </div>

                <table id="requests-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>{{ __('page.th_no') }}</th>
                            <th>{{ __('page.msr_th_no_request') }}</th>
                            <th>{{ __('page.msr_th_client_name') }}</th>
                            <th>{{ __('page.msr_th_brand') }}</th>
                            <th>{{ __('page.msr_th_product_name') }}</th>
                            <th>{{ __('page.msr_th_category') }}</th>
                            <th>{{ __('page.msr_th_target_price') }}</th>
                            <th>{{ __('page.msr_th_status') }}</th>
                            @canany(['edit marketing sample requests', 'delete marketing sample requests'])
                            <th>{{ __('page.th_action') }}</th>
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
.bg-info { background-color: #3498db; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-danger { background-color: #e74c3c; }
.bg-cancel { background-color: #95a5a6; }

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

#btn-export-excel.disabled {
    opacity: 0.5;
    cursor: not-allowed !important;
}
</style>

<script>
$(document).ready(function() {
    @can('view marketing sample requests')
    let currentStatusFilter = 'new';
    let currentCustomerFilter = '';
    let currentBrandFilter = '';
    let currentDateFrom = '';
    let currentDateTo = '';
    let filterApplied = false;
    
    const table = $('#requests-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('marketing.sample-requests.index') }}",
            data: function(d) {
                d.status_filter = currentStatusFilter;
                d.customer_filter = currentCustomerFilter;
                d.brand_filter = currentBrandFilter;
                d.date_from = currentDateFrom;
                d.date_to = currentDateTo;
            },
            error: function(xhr, error, code) {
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
            { data: 'target_price_display', name: 'target_price' },
            { data: 'status_badge', name: 'status' }
            @canany(['edit marketing sample requests', 'delete marketing sample requests'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ],
        language: {
            search: "{{ __('page.dt_search') }}",
            lengthMenu: "{{ __('page.dt_show') }} _MENU_ {{ __('page.dt_entries') }}",
            info: "{{ __('page.dt_showing') }} _START_-_END_ {{ __('page.dt_of') }} _TOTAL_ {{ __('page.dt_entries_total') }}",
            infoEmpty: "{{ __('page.dt_showing') }} 0-0 {{ __('page.dt_of') }} 0 {{ __('page.dt_entries_total') }}",
            infoFiltered: "(filtered from _MAX_ total entries)",
            zeroRecords: "{{ __('page.dt_no_data') }}",
            emptyTable: "{{ __('page.dt_no_data') }}",
            paginate: {
                previous: "{{ __('page.dt_previous') }}",
                next: "{{ __('page.dt_next') }}"
            },
            processing: "{{ __('page.dt_processing') }}",
            loadingRecords: "{{ __('page.dt_loading') }}"
        }
    });

    $('.status-filter').removeClass('active');
    $('.status-filter[data-status="new"]').addClass('active');

    function toggleExportButton() {
        if (filterApplied) {
            $('#btn-export-excel').removeClass('disabled').css('pointer-events', '');
        } else {
            $('#btn-export-excel').addClass('disabled').css('pointer-events', 'none');
        }
    }

    toggleExportButton();

    $('.status-filter').on('click', function() {
        const status = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatusFilter = status;
        filterApplied = true;
        toggleExportButton();
        table.ajax.reload();
        updateStatusCounts();
    });
    @endcan

    @can('edit marketing sample requests')
    // Submit for review
    $(document).on('click', '.submit-review', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Submit untuk Review?',
            text: 'Request akan dikirim ke R&D untuk direview. Anda tidak bisa edit lagi setelah disubmit.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Submit!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('marketing.sample-requests.submit-review', ':id') }}".replace(':id', id),
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        table.ajax.reload();
                        updateStatusCounts();
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message,
                            timer: 2000
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Gagal submit request'
                        });
                    }
                });
            }
        });
    });
    @endcan

    @can('delete marketing sample requests')
    $(document).on('click', '.delete-request', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');
        
        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Sample Request yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        table.ajax.reload();
                        updateStatusCounts();
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: response.message,
                            timer: 2000
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Gagal menghapus data'
                        });
                    }
                });
            }
        });
    });
    @endcan
    
    @can('view marketing sample requests')
    function updateStatusCounts() {
        $.ajax({
            url: "{{ route('marketing.sample-requests.status-counts') }}",
            method: 'GET',
            data: {
                customer_filter: currentCustomerFilter,
                brand_filter: currentBrandFilter,
                date_from: currentDateFrom,
                date_to: currentDateTo
            },
            success: function(response) {
                $('.status-filter[data-status="all"] .status-count').text(response.total);
                $('.status-filter[data-status="new"] .status-count').text(response.counts.new || 0);
                $('.status-filter[data-status="pending"] .status-count').text(response.counts.pending || 0);
                $('.status-filter[data-status="release"] .status-count').text(response.counts.release || 0);
                $('.status-filter[data-status="reject"] .status-count').text(response.counts.reject || 0);
                $('.status-filter[data-status="cancel"] .status-count').text(response.counts.cancel || 0);
            }
        });
    }

    $('.select2').select2({
        placeholder: 'Pilih...',
        allowClear: true,
        width: '100%',
        theme: 'bootstrap'
    });

    function daysBetween(a, b) {
        const d1 = new Date(a), d2 = new Date(b);
        return Math.abs((d2 - d1) / (1000*60*60*24));
    }

    $('#btn-apply-filter').on('click', function() {
        currentCustomerFilter = $('#filter-customer').val() || '';
        currentBrandFilter = $('#filter-brand').val() || '';
        currentDateFrom = $('#filter-date-from').val() || '';
        currentDateTo = $('#filter-date-to').val() || '';
        if (currentDateFrom && currentDateTo && daysBetween(currentDateFrom, currentDateTo) > 365) {
            alert('Rentang tanggal maksimal 1 tahun (365 hari).');
            return;
        }
        filterApplied = true;
        toggleExportButton();
        table.ajax.reload();
        updateStatusCounts();
    });

    $('#btn-reset-filter').on('click', function() {
        $('#filter-customer').val('').trigger('change');
        $('#filter-brand').val('').trigger('change');
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        currentCustomerFilter = '';
        currentBrandFilter = '';
        currentDateFrom = '';
        currentDateTo = '';
        filterApplied = true;
        toggleExportButton();
        table.ajax.reload();
        updateStatusCounts();
    });

    $('#btn-export-excel').on('click', function() {
        if (!filterApplied) return;
        if (currentDateFrom && currentDateTo && daysBetween(currentDateFrom, currentDateTo) > 365) {
            alert('Rentang tanggal maksimal 1 tahun (365 hari).');
            return;
        }
        const params = new URLSearchParams();
        params.set('status_filter', currentStatusFilter);
        if (currentCustomerFilter) params.set('customer_filter', currentCustomerFilter);
        if (currentBrandFilter) params.set('brand_filter', currentBrandFilter);
        if (currentDateFrom) params.set('date_from', currentDateFrom);
        if (currentDateTo) params.set('date_to', currentDateTo);
        window.location.href = "{{ route('marketing.sample-requests.export-excel') }}?" + params.toString();
    });
    @endcan
});
</script>
@endpush