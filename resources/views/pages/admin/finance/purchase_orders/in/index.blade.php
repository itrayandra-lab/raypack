@extends('layouts.admin.app')
@section('title', 'Purchase Order Internal')
@section('content')

@section('content')

<div class="row">
    <div class="col-md-12">
        @if(isset($isPPIC) && $isPPIC && isset($counts['confirmed']) && $counts['confirmed'] > 0)
        <div class="alert alert-warning alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-exclamation-triangle"></i> Perhatian!</h4>
            <p>Terdapat <strong>{{ $counts['confirmed'] }}</strong> Purchase Order yang masih berstatus <strong>Confirmed</strong> dan belum Anda proses.</p>
            <p>Silakan segera proses PO tersebut agar tidak terjadi keterlambatan.</p>
        </div>
        @endif
        
        <!-- Advanced Filters -->
        <div class="panel panel-default">
            <div class="panel-heading">
                <h4 class="panel-title">
                    <a data-toggle="collapse" href="#advancedFilters" aria-expanded="false" class="collapsed">
                        <i class="fa fa-filter"></i> Advanced Search
                        <span class="pull-right"><i class="fa fa-chevron-down"></i></span>
                    </a>
                </h4>
            </div>
            <div id="advancedFilters" class="panel-collapse collapse">
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-3">
                            <label>No PO:</label>
                            <input type="text" id="filter-po-number" class="form-control" placeholder="Cari No PO...">
                        </div>
                        <div class="col-md-3">
                            <label>Customer:</label>
                            <select id="filter-customer" class="form-control adv-select2" style="width:100%">
                                <option value="all">Semua Customer</option>
                                @foreach($filterCustomers as $c)
                                    <option value="{{ $c->id }}">{{ trim(($c->greeting ? $c->greeting . ' ' : '') . $c->nama_customer) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>Brand:</label>
                            <select id="filter-brand" class="form-control adv-select2" style="width:100%">
                                <option value="all">Semua Brand</option>
                                @foreach($filterBrands as $b)
                                    <option value="{{ $b->id }}">{{ $b->brand_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>Supplier:</label>
                            <select id="filter-supplier" class="form-control adv-select2" style="width:100%">
                                <option value="all">Semua Supplier</option>
                                @foreach($filterSuppliers as $s)
                                    <option value="{{ $s->id }}">{{ trim(($s->prefix ? $s->prefix . ' ' : '') . $s->supplier_name) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row" style="margin-top:10px">
                        <div class="col-md-3">
                            <label>PO Source (Perusahaan):</label>
                            <select id="filter-po-source" class="form-control adv-select2" style="width:100%">
                                <option value="all">Semua Perusahaan</option>
                                @foreach($filterCompanies as $co)
                                    <option value="{{ $co->id }}">{{ $co->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label>PO Date Dari:</label>
                            <input type="date" id="filter-po-date-from" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label>PO Date Sampai:</label>
                            <input type="date" id="filter-po-date-to" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label>Created At Dari:</label>
                            <input type="date" id="filter-created-from" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label>Created At Sampai:</label>
                            <input type="date" id="filter-created-to" class="form-control">
                        </div>
                    </div>
                    <div class="row" style="margin-top:10px">
                        <div class="col-md-3">
                            <label>Kategori PO:</label>
                            <select id="filter-po-category" class="form-control adv-select2" style="width:100%">
                                <option value="all">Semua Kategori</option>
                                @foreach(($filterCategories ?? []) as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>Status Invoice:</label>
                            <select id="filter-invoice-status" class="form-control">
                                <option value="all">Semua</option>
                                <option value="LUNAS">Lunas</option>
                                <option value="SEBAGIAN">Sebagian</option>
                                <option value="BELUM_BAYAR">Belum Bayar</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="button" id="apply-adv-filters" class="btn btn-primary btn-block">
                                <i class="fa fa-search"></i> Terapkan
                            </button>
                        </div>
                        <div class="col-md-2">
                            <button type="button" id="reset-adv-filters" class="btn btn-default btn-block">
                                <i class="fa fa-refresh"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Data Purchase Order Internal</h3>
            </div>
            <div class="panel-body">
                
                <div class="status-nav-wrapper">
                    <ul class="status-nav">
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter {{ (!isset($isPPIC) || !$isPPIC) ? 'active' : '' }}" data-status="all">
                                <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                <div class="status-info">
                                    <span class="status-label">All PO</span>
                                    <span class="status-count">{{ $counts['all'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        @if(!isset($isPPIC) || !$isPPIC)
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="draft">
                                <span class="status-icon bg-warning"><i class="fa fa-file-o"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Draft</span>
                                    <span class="status-count">{{ $counts['draft'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="request">
                                <span class="status-icon bg-danger"><i class="fa fa-clock-o"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Pending CR</span>
                                    <span class="status-count">{{ $counts['request'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        @endif
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="pending">
                                <span class="status-icon bg-warning"><i class="fa fa-hourglass-half"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Pending</span>
                                    <span class="status-count">{{ $counts['pending'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter {{ (isset($isPPIC) && $isPPIC) ? 'active' : '' }}" data-status="confirmed">
                                <span class="status-icon bg-info"><i class="fa fa-check"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Confirmed</span>
                                    <span class="status-count">{{ $counts['confirmed'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="proses">
                                <span class="status-icon bg-info"><i class="fa fa-refresh"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Process</span>
                                    <span class="status-count">{{ $counts['proses'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="selesai">
                                <span class="status-icon bg-success"><i class="fa fa-check-circle"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Finish</span>
                                    <span class="status-count">{{ $counts['finish'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        {{-- <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="kirim">
                                <span class="status-icon bg-primary"><i class="fa fa-truck"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Delivery</span>
                                    <span class="status-count">{{ $counts['send'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li> --}}
                        @if(!isset($isPPIC) || !$isPPIC)
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="cancel">
                                <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Cancel</span>
                                    <span class="status-count">{{ $counts['cancel'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        @endif
                    </ul>
                </div>

                <div class="panel-action mb-3">
                    @can('create purchase orders in')
                    <a href="{{ route('purchase-orders-in.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Purchase Order Internal
                    </a>
                    @endcan
                    @can('export purchase orders in')
                    <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#modalExportExcel">
                        <i class="fa fa-file-excel-o"></i> Export Excel
                    </button>
                    @endcan
                </div>

                <table id="po-table" class="table table-striped table-bordered dt-responsive" style="width:100%">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="select-all-checkbox"></th>
                            <th>Informasi PO</th>
                            <th>Informasi Invoice</th>
                            <th>Informasi Pengiriman</th>
                            @can('view purchase order prices')
                            <th>Grand Total</th>
                            @endcan
                            <th>Aksi</th>
                        </tr>
                    </thead>
</table>
            </div>
            
            <!-- Bulk Action Dropdown -->
            <div class="panel-footer" style="background: #f9f9f9; border-top: 1px solid #e0e0e0; padding: 10px 15px;">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="control-label" style="font-weight: 600; font-size: 13px;">Aksi Terpilih:</label>
                            <div class="input-group">
                                <select id="bulk-action-select" class="form-control" style="border-radius: 4px 0 0 4px; border-right: none;">
                                    <option value="">-- Pilih Aksi --</option>
                                    <option value="set-pending">Set Pending</option>
                                    <option value="confirm">Konfirmasi</option>
                                    <option value="process">Proses</option>
                                    <option value="complete">Selesai</option>
                                    <option value="reject">Tolak</option>
                                    <option value="cancel">Cancel</option>
                                </select>
                                <span class="input-group-btn" style="padding-left: 8px;">
                                    <button type="button" id="btn-apply-bulk-action" class="btn btn-primary" style="border-radius: 0 4px 4px 0;">
                                        <i class="fa fa-play"></i> Terapkan
                                    </button>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div id="bulk-action-status" class="text-muted" style="margin-top: 7px; display: none; font-size: 13px;"></div>
                    </div>
                </div>
            </div>
        
        </div>
    </div>
</div>

<!-- Request Modal -->
<div class="modal fade" id="requestModal" tabindex="-1" role="dialog" aria-labelledby="requestModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="requestModalLabel">Ajukan Request</h4>
            </div>
            <form id="requestForm">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="purchase_order_id" id="req_po_id">
                    <input type="hidden" name="type" id="req_type">
                    <div class="form-group">
                        <label for="reason">Alasan <span class="text-danger">*</span></label>
                        <textarea name="reason" id="reason" class="form-control" rows="4" required placeholder="Masukkan alasan request..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitRequest">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>



<!-- Modal Export Excel -->
<div id="modalExportExcel" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-file-excel-o text-success"></i> Export Excel Purchase Order</h4>
            </div>
            <form action="{{ route('purchase-orders-in.export-excel') }}" method="GET" target="_blank">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Filter Opsional</label>
                        <div class="btn-group btn-group-justified" data-toggle="buttons">
                            <label class="btn btn-default active">
                                <input type="radio" name="filter_type" value="" checked> Semua
                            </label>
                            <label class="btn btn-default">
                                <input type="radio" name="filter_type" value="po"> No PO
                            </label>
                            <label class="btn btn-default">
                                <input type="radio" name="filter_type" value="customer"> Customer
                            </label>
                        </div>
                    </div>
                    <div class="form-group" id="filter-field-container">
                        <div id="export-filter-none" class="text-muted" style="padding:6px 0">
                            <small>Tampilkan semua PO tanpa filter tambahan.</small>
                        </div>
                        <div id="export-filter-po" style="display:none">
                            <label>No PO</label>
                            <select name="po_number_filter" class="form-control select2-export-po" style="width:100%"></select>
                        </div>
                        <div id="export-filter-customer" style="display:none">
                            <label>Customer</label>
                            <select name="customer_filter" class="form-control select2-export-customer" style="width:100%"></select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>PO Date Dari</label>
                                <input type="date" name="po_date_from" class="form-control" value="{{ date('Y-01-01') }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>PO Date Sampai</label>
                                <input type="date" name="po_date_to" class="form-control" value="{{ date('Y-12-31') }}">
                            </div>
                        </div>
                    </div>
                    <p class="text-muted small"><i class="fa fa-info-circle"></i> Maksimal rentang tanggal 1 tahun (365 hari).</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-download"></i> Download Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection


@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
#po-table td { white-space: normal !important; vertical-align: top; }
#po-table .small { line-height: 1.5; }
#requestModal {
    z-index: 1050 !important;
}
#requestModal .modal-backdrop {
    z-index: 1040 !important;
}
.status-nav-wrapper {
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 20px;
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
    color: inherit;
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
.collapsed .fa-chevron-down {
    transform: rotate(-90deg);
}
.fa-chevron-down {
    transition: transform 0.3s ease;
}
</style>
@endpush


@push('scripts')
<script>
$(document).ready(function() {
    // Toggle filter fields + lazy init Select2
    var exportFilterInit = {};

    $('.btn-group[data-toggle="buttons"] label').on('click', function() {
        var val = $(this).find('input').val();
        showExportFilter(val);
    });

    showExportFilter('');

    function showExportFilter(val) {
        $('#filter-field-container > div').hide();
        if (val === '') {
            $('#export-filter-none').show();
        } else if (val === 'po') {
            $('#export-filter-po').show();
            if (!exportFilterInit.po) {
                $('.select2-export-po').select2({
                    dropdownParent: $('#modalExportExcel'),
                    placeholder: 'Cari No PO...',
                    minimumInputLength: 1,
                    allowClear: true,
                    ajax: {
                        url: '{{ route("purchase-orders-in.search-pos") }}',
                        dataType: 'json',
                        delay: 300,
                        data: function(params) { return { q: params.term }; },
                        processResults: function(data) { return { results: data.results }; },
                        cache: true
                    }
                });
                exportFilterInit.po = true;
            }
        } else if (val === 'customer') {
            $('#export-filter-customer').show();
            if (!exportFilterInit.customer) {
                $('.select2-export-customer').select2({
                    dropdownParent: $('#modalExportExcel'),
                    placeholder: 'Cari Customer...',
                    minimumInputLength: 1,
                    allowClear: true,
                    ajax: {
                        url: '{{ route("purchase-orders-in.search-customers") }}',
                        dataType: 'json',
                        delay: 300,
                        data: function(params) { return { q: params.term }; },
                        processResults: function(data) { return { results: data.results }; },
                        cache: true
                    }
                });
                exportFilterInit.customer = true;
            }
        }
    }

    // Destroy Select2 on modal close
    $('#modalExportExcel').on('hidden.bs.modal', function() {
        if ($('.select2-export-po').data('select2')) {
            $('.select2-export-po').select2('destroy');
        }
        if ($('.select2-export-customer').data('select2')) {
            $('.select2-export-customer').select2('destroy');
        }
        exportFilterInit = {};
    });

    // Validate export date range max 1 year
    $('#modalExportExcel form').on('submit', function(e) {
        var from = new Date($('input[name="po_date_from"]', this).val());
        var to   = new Date($('input[name="po_date_to"]', this).val());
        var diff = (to - from) / (1000 * 60 * 60 * 24);
        if (diff > 365) {
            e.preventDefault();
            alert('Rentang tanggal maksimal 1 tahun (365 hari).');
        }
    });

});
</script>
@endpush

@push('scripts')
    <script>
$(document).ready(function() {
    @if(isset($isPPIC) && $isPPIC)
    let currentFilter = 'confirmed';
    @else
    let currentFilter = 'all';
    @endif

    // Initialize Select2 for advanced filters
    $('.adv-select2').select2({ placeholder: 'Pilih...', allowClear: true });

    let advFilters = {
        po_number_filter: '',
        customer_filter: 'all',
        brand_filter: 'all',
        supplier_filter: 'all',
        po_source_filter: 'all',
        po_category_filter: 'all',
        po_date_from: '',
        po_date_to: '',
        created_at_from: '',
        created_at_to: '',
        invoice_status: 'all',
    };

    const table = $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('purchase-orders-in.index') }}",
            data: function(d) {
                if(currentFilter !== 'all') {
                    d.filter = currentFilter;
                }
                $.extend(d, advFilters);
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, render: function(data, type, row) { return '<input type="checkbox" class="row-checkbox" value="' + row.id + '"> ' + data; } },
            { data: 'info_po', name: 'info_po', orderable: false },
            { data: 'info_invoice', name: 'info_invoice', orderable: false },
            { data: 'info_pengiriman', name: 'info_pengiriman', orderable: false },
            @can('view purchase order prices')
            { data: 'grand_total', name: 't_purchase_orders.grand_total', searchable: false, render: $.fn.dataTable.render.number('.', ',', 2, 'Rp ') },
            @endcan
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    // Apply advanced filters
    $('#apply-adv-filters').on('click', function() {
        advFilters = {
            po_number_filter: $('#filter-po-number').val(),
            customer_filter: $('#filter-customer').val() || 'all',
            brand_filter: $('#filter-brand').val() || 'all',
            supplier_filter: $('#filter-supplier').val() || 'all',
            po_source_filter: $('#filter-po-source').val() || 'all',
            po_category_filter: $('#filter-po-category').val() || 'all',
            po_date_from: $('#filter-po-date-from').val(),
            po_date_to: $('#filter-po-date-to').val(),
            created_at_from: $('#filter-created-from').val(),
            created_at_to: $('#filter-created-to').val(),
            invoice_status: $('#filter-invoice-status').val() || 'all',
        };
        table.ajax.reload();
    });

    // Reset advanced filters
    $('#reset-adv-filters').on('click', function() {
        $('#filter-po-number').val('');
        $('.adv-select2').val('all').trigger('change');
        $('#filter-po-date-from, #filter-po-date-to, #filter-created-from, #filter-created-to').val('');
        $('#filter-invoice-status').val('all');
        advFilters = {
            po_number_filter: '',
            customer_filter: 'all',
            brand_filter: 'all',
            supplier_filter: 'all',
            po_source_filter: 'all',
            po_category_filter: 'all',
            po_date_from: '',
            po_date_to: '',
            created_at_from: '',
            created_at_to: '',
            invoice_status: 'all',
        };
        table.ajax.reload();
    });

    // Toggle chevron icon
    $('[data-toggle="collapse"]').on('click', function() {
        $(this).find('.fa-chevron-down').toggleClass('fa-rotate-90');
    });

    // Handle card clicks
    $('.status-filter').on('click', function(e) {
        e.preventDefault();
        const status = $(this).data('status');
        
        // Update UI
        $('.status-filter').removeClass('active');
        $(this).addClass('active');

        // Update Filter and Reload Table
        currentFilter = status;
        table.ajax.reload();
    });

    // Select all checkbox functionality
    $('#select-all-checkbox').on('click', function() {
        $('.row-checkbox').prop('checked', this.checked);
    });

    // Update select-all when individual checkboxes change
    $(document).on('change', '.row-checkbox', function() {
        if (!this.checked) {
            $('#select-all-checkbox').prop('checked', false);
        } else if ($('.row-checkbox:not(:checked)').length === 0) {
            $('#select-all-checkbox').prop('checked', true);
        }
    });

    // Bulk Action Handler
    $('#btn-apply-bulk-action').on('click', function() {
        const action = $('#bulk-action-select').val();
        const selectedIds = $('.row-checkbox:checked').map(function() { return $(this).val(); }).get();
        
        if (!action) {
            Swal.fire('Peringatan', 'Silakan pilih aksi terlebih dahulu.', 'warning');
            return;
        }
        
        if (selectedIds.length === 0) {
            Swal.fire('Peringatan', 'Silakan pilih minimal satu PO.', 'warning');
            return;
        }
        
        const actionLabels = {
            'set-pending': 'Set Pending',
            'confirm': 'Konfirmasi',
            'process': 'Proses',
            'complete': 'Selesai',
            'reject': 'Tolak',
            'cancel': 'Cancel'
        };
        
        Swal.fire({
            title: 'Konfirmasi',
            text: 'Yakin ingin ' + actionLabels[action] + ' ' + selectedIds.length + ' PO terpilih?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Terapkan',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                applyBulkAction(action, selectedIds);
            }
        });
    });

    function applyBulkAction(action, ids) {
        const btn = $('#btn-apply-bulk-action');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        
        // Process each PO sequentially
        let processed = 0;
        let failed = 0;
        let stopped = false;
        
        // Show SweetAlert progress modal with stop button
        Swal.fire({
            title: 'Memproses...',
            html: 'Menyiapkan <strong>0/' + ids.length + '</strong> PO...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showCancelButton: true,
            showConfirmButton: false,
            cancelButtonText: 'Hentikan',
            cancelButtonColor: '#d33',
            didOpen: () => {
                Swal.showLoading();
                // Handle stop button click
                Swal.getPopup().querySelector('.swal2-cancel').addEventListener('click', function(e) {
                    e.preventDefault();
                    stopped = true;
                });
            }
        });
        
        function processNext(index) {
            // Check if stopped before processing next
            if (stopped) {
                btn.prop('disabled', false).html('<i class="fa fa-play"></i> Terapkan');
                $('#bulk-action-select').val('');
                $('#select-all-checkbox').prop('checked', false);
                table.ajax.reload();
                
                const skipped = ids.length - processed - failed;
                Swal.fire({
                    title: 'Dihentikan',
                    html: 'Berhasil: <strong>' + processed + '</strong><br>Gagal: <strong>' + failed + '</strong><br>Dilewati: <strong>' + skipped + '</strong>',
                    icon: 'warning',
                    confirmButtonText: 'OK'
                });
                return;
            }
            
            if (index >= ids.length) {
                btn.prop('disabled', false).html('<i class="fa fa-play"></i> Terapkan');
                $('#bulk-action-select').val('');
                $('#select-all-checkbox').prop('checked', false);
                table.ajax.reload();
                
                Swal.fire({
                    title: 'Selesai',
                    html: 'Berhasil: <strong>' + processed + '</strong><br>Gagal: <strong>' + failed + '</strong>',
                    icon: failed > 0 ? 'warning' : 'success',
                    confirmButtonText: 'OK'
                });
                return;
            }
            
            const id = ids[index];
            const skipNotification = action === 'complete' ? 1 : 0;
            const url = "{{ url('/portal/purchase-orders-in') }}/" + id + "/" + action + "?skip_notification=" + skipNotification;
            
            // Update SweetAlert progress
            Swal.update({
                html: 'Memproses PO <strong>' + (index + 1) + '/' + ids.length + '</strong> (ID: ' + id + ')...'
            });
            
            $.ajax({
                url: url,
                type: 'POST',
                data: { _token: "{{ csrf_token() }}", skip_notification: skipNotification },
                success: function(response) {
                    processed++;
                },
                error: function(xhr) {
                    failed++;
                    console.error('Error on PO ' + id + ':', xhr.responseJSON?.message);
                },
                complete: function() {
                    processNext(index + 1);
                }
            });
        }
        
        processNext(0);
    }

    $(document).on('click', '.btn-ajukan', function() {
        const id = $(this).data('id');
        const type = $(this).data('type');
        $('#req_po_id').val(id);
        $('#req_type').val(type);
        $('#requestModalLabel').text('Ajukan ' + (type === 'edit' ? 'Edit' : 'Cancel') + ' PO');
        $('#reason').val('');
        $('#requestModal').modal('show');
    });

    $('#requestForm').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#btnSubmitRequest');
        btn.prop('disabled', true).text('Submitting...');

        $.ajax({
            url: "{{ route('purchase-orders-in.requests.store') }}",
            type: "POST",
            data: $(this).serialize(),
            success: function(response) {
                $('#requestModal').modal('hide');
                table.ajax.reload();
                Swal.fire('Success', response.success, 'success');
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON.message || 'Something went wrong', 'error');
            },
            complete: function() {
                btn.prop('disabled', false).text('Submit Request');
            }
        });
    });
    $(document).on('click', '.btn-generate-invoice', function() {
        var id = $(this).data('id');
        var createUrl = "{{ route('invoices.create') }}" + '?po_id=' + id;
        window.location.href = createUrl;
    });
});

function prosesVerifikasi(id) {
    Swal.fire({
        title: 'Proses Verifikasi Formulasi',
        html: 'Proses ini akan dikirim ke divisi <strong>RND</strong> untuk verifikasi formulasi.<br><br>Anda akan mendapat notifikasi jika sudah selesai diverifikasi.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Proses',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "{{ url('/portal/purchase-orders-in') }}/" + id + "/process",
                type: 'POST',
                data: { _token: "{{ csrf_token() }}" },
                success: function(response) {
                    $('#po-table').DataTable().ajax.reload();
                    Swal.fire('Berhasil', 'Purchase Order sedang diproses untuk verifikasi formulasi.', 'success');
                },
                error: function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Something went wrong', 'error');
                }
            });
        }
    });
}

function cancelPO(id) {
    Swal.fire({
        title: 'Cancel Purchase Order?',
        text: 'Status PO akan diubah menjadi Canceled.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, Cancel',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "{{ url('/portal/purchase-orders-in') }}/" + id + "/cancel",
                type: 'POST',
                data: { _token: "{{ csrf_token() }}" },
                success: function(response) {
                    $('#po-table').DataTable().ajax.reload();
                    Swal.fire('Berhasil', response.message, 'success');
                },
                error: function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Something went wrong', 'error');
                }
            });
        }
    });
}

function deleteData(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "{{ url('/portal/purchase-orders-in') }}/" + id,
                type: 'DELETE',
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    $('#po-table').DataTable().ajax.reload();
                    if (response.success) {
                        Swal.fire(
                            'Deleted!',
                            response.message || 'Your file has been deleted.',
                            'success'
                        );
                    } else {
                        Swal.fire(
                            'Gagal!',
                            response.message || 'Something went wrong.',
                            'error'
                        );
                    }
                },
                error: function(xhr) {
                    Swal.fire(
                        'Error!',
                        'Something went wrong.',
                        'error'
                    )
                }
            });
        }
    })
}
</script>
@endpush
