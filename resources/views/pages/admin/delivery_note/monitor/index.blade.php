@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view delivery monitoring')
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
                <h3 class="panel-title">
                    <i class="fa fa-dashboard"></i> {{ $page }}
                    <span class="badge badge-info pull-right" style="font-size: 10px;">ALL</span>
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Monitor semua surat jalan sampel dari seluruh divisi. Lihat status pengiriman, detail customer, dan informasi lengkap pengiriman sampel.
                </div>

                <!-- Status Filter Tabs -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="status-filter-container">
                            <div class="status-nav-wrapper">
                                <ul class="status-nav">
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter active" data-status="semua">
                                            <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Semua</span>
                                                <span class="status-count" id="count-semua">0</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="draft">
                                            <span class="status-icon bg-secondary"><i class="fa fa-file-o"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Draft</span>
                                                <span class="status-count" id="count-draft">0</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="sent">
                                            <span class="status-icon bg-info"><i class="fa fa-paper-plane"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Terkirim</span>
                                                <span class="status-count" id="count-sent">0</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="received">
                                            <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Diterima</span>
                                                <span class="status-count" id="count-received">0</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="revision">
                                            <span class="status-icon bg-warning"><i class="fa fa-refresh"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Revisi</span>
                                                <span class="status-count" id="count-revision">0</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="cancelled">
                                            <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Dibatalkan</span>
                                                <span class="status-count" id="count-cancelled">0</span>
                                            </div>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <table id="monitor-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="12%">No. SJ & Tanggal</th>
                            <th width="18%">Customer</th>
                            <th width="15%">Pengirim & Divisi</th>
                            <th width="12%">Penerima</th>
                            <th width="8%">Items</th>
                            <th width="8%">Status</th>
                            <th width="17%">Alamat Pengiriman</th>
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
.bg-secondary { background-color: #6c757d; }
.bg-info { background-color: #3498db; }
.bg-success { background-color: #27ae60; }
.bg-warning { background-color: #f39c12; }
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

.mb-4 {
    margin-bottom: 1.5rem;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    @can('view delivery monitoring')
    let currentStatus = 'semua';
    
    const table = $('#monitor-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('delivery-note.monitor.index') }}",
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
            { data: 'delivery_address', name: 'delivery_address' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[1, 'desc']],
        pageLength: 25,
        scrollX: true
    });

    function loadStatusCounts() {
        $.get("{{ route('delivery-note.monitor.status-counts') }}")
            .done(function(data) {
                $('#count-semua').text(data.semua || 0);
                $('#count-draft').text(data.draft || 0);
                $('#count-sent').text(data.sent || 0);
                $('#count-received').text(data.received || 0);
                $('#count-revision').text(data.revision || 0);
                $('#count-cancelled').text(data.cancelled || 0);
            })
            .fail(function() {
                console.log('Failed to load status counts');
            });
    }

    $('.status-filter').on('click', function() {
        const status = $(this).data('status');
        
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        
        currentStatus = status;
        table.ajax.reload();
    });

    loadStatusCounts();
    
    setInterval(loadStatusCounts, 30000);
    @endcan
});
</script>
@endpush