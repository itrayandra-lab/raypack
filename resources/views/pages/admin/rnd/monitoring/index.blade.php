@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('monitoring formulas')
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
                        <h3 class="text-danger">
                            @php
                                $pendingRequests = \App\Models\SampleRequest::select('id')
                                    ->where('status', 'release')
                                    ->whereDoesntHave('formulas')->count();
                            @endphp
                            {{ $pendingRequests }}
                        </h3>
                        <p class="mb-0">Pending</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <!-- Advanced Filters -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <a data-toggle="collapse" href="#advancedFilters" aria-expanded="false" class="collapsed">
                                <i class="fa fa-filter"></i> Advanced Filters
                                <span class="pull-right">
                                    <i class="fa fa-chevron-down"></i>
                                </span>
                            </a>
                        </h4>
                    </div>
                    <div id="advancedFilters" class="panel-collapse collapse">
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-2">
                                    <label for="status-filter">Status:</label>
                                    <select id="status-filter" class="form-control select2" style="width: 100%;">
                                        <option value="all">Semua Status</option>
                                        <option value="draft">Draft</option>
                                        <option value="checking">Checking</option>
                                        <option value="release">Release</option>
                                        <option value="update">Update</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="supplier-filter">Supplier:</label>
                                    <select id="supplier-filter" class="form-control select2" style="width: 100%;">
                                        <option value="all">Semua Supplier</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}">{{ $supplier->full_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="customer-filter">Customer:</label>
                                    <select id="customer-filter" class="form-control select2" style="width: 100%;">
                                        <option value="all">Semua Customer</option>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}">{{ $customer->full_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="brand-filter">Brand:</label>
                                    <select id="brand-filter" class="form-control select2" style="width: 100%;">
                                        <option value="all">Semua Brand</option>
                                        @foreach($brands as $brand)
                                            <option value="{{ $brand->id }}">{{ $brand->brand_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="formulator-filter">Formulator:</label>
                                    <select id="formulator-filter" class="form-control select2" style="width: 100%;">
                                        <option value="all">Semua Formulator</option>
                                        @foreach($formulators as $formulator)
                                            <option value="{{ $formulator->id }}">{{ $formulator->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2" style="display: none;">
                                    <label for="operator-filter">Operator:</label>
                                    <select id="operator-filter" class="form-control select2" style="width: 100%;">
                                        <option value="all">Semua Operator</option>
                                        @foreach($operators as $operator)
                                            <option value="{{ $operator->id }}">{{ $operator->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="ingredient-filter">Bahan Baku:</label>
                                    <select id="ingredient-filter" class="form-control select2" style="width: 100%;">
                                        <option value="all">Semua Bahan Baku</option>
                                        @foreach($ingredients as $ingredient)
                                            <option value="{{ $ingredient->id }}">{{ $ingredient->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row" style="margin-top: 15px;">
                                <div class="col-md-3">
                                    <label for="start-date">Tanggal Mulai:</label>
                                    <input type="date" id="start-date" class="form-control">
                                </div>
                                <div class="col-md-3">
                                    <label for="end-date">Tanggal Akhir:</label>
                                    <input type="date" id="end-date" class="form-control">
                                </div>
                                <div class="col-md-3">
                                    <label>&nbsp;</label>
                                    <button type="button" id="apply-filters" class="btn btn-primary btn-block">
                                        <i class="fa fa-search"></i> Terapkan Filter
                                    </button>
                                </div>
                                <div class="col-md-3">
                                    <label>&nbsp;</label>
                                    <button type="button" id="reset-filters" class="btn btn-default btn-block">
                                        <i class="fa fa-refresh"></i> Reset
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <table id="monitoring-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="3%">No</th>
                            <th width="22%">Info Formulasi</th>
                            <th width="25%">Produk & Status</th>
                            <th width="20%">Bahan Baku</th>
                            @can('view formulas percentage')
                            <th width="12%">Persen</th>
                            @endcan
                            <th width="18%">Supplier</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcan
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">
<style>
.select2-container--default .select2-selection--single {
    height: 34px;
    border: 1px solid #ccc;
    border-radius: 4px;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px;
    padding-left: 12px;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px;
}

.table th {
    font-size: 12px;
    font-weight: 600;
    text-align: center;
    vertical-align: middle;
}

.table td {
    font-size: 11px;
    vertical-align: top;
}

.mb-4 {
    margin-bottom: 1.5rem;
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
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2
    $('.select2').select2({
        placeholder: 'Pilih...',
        allowClear: true
    });

    let currentFilters = {
        status_filter: 'all',
        supplier_filter: 'all',
        customer_filter: 'all',
        brand_filter: 'all',
        formulator_filter: 'all',
        operator_filter: 'all',
        ingredient_filter: 'all',
        start_date: '',
        end_date: ''
    };
    
    var table = $('#monitoring-table').DataTable({
        processing: true,
        serverSide: true,
        deferRender: true,
        ajax: {
            url: '{{ route("monitoring-rnd.index") }}',
            type: 'GET',
            data: function(d) {
                $.extend(d, currentFilters);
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
            { data: 'formula_info', name: 'formula.formula_no' },
            { data: 'product_info', name: 'formula.product_name' },
            { data: 'ingredient_info', name: 'ingredientMaster.name' },
            @can('view formulas percentage')
            { data: 'percentage_info', name: 'percentage' },
            @endcan
            { data: 'supplier_info', name: 'supplier.supplier_name' }
        ],
        order: [[1, 'desc']],
        pageLength: 50,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        drawCallback: function(settings) {
            var api = this.api();
            var rows = api.rows({page: 'current'}).nodes();
            var formulaGroups = {};
            
            $(rows).each(function(i) {
                var formulaId = $(this).find('.formula-id').data('formula-id');
                if (!formulaGroups[formulaId]) {
                    formulaGroups[formulaId] = [];
                }
                formulaGroups[formulaId].push(i);
            });
            
            Object.keys(formulaGroups).forEach(function(formulaId) {
                var indices = formulaGroups[formulaId];
                if (indices.length > 1) {
                    var firstRow = $(rows).eq(indices[0]);
                    
                    // Apply rowspan to formula info and product info columns
                    firstRow.find('td:eq(1)').attr('rowspan', indices.length).css({
                        'vertical-align': 'middle',
                        'border-bottom': '2px solid #ddd'
                    });
                    
                    firstRow.find('td:eq(2)').attr('rowspan', indices.length).css({
                        'vertical-align': 'middle',
                        'border-bottom': '2px solid #ddd'
                    });
                    
                    for (var j = 1; j < indices.length; j++) {
                        var row = $(rows).eq(indices[j]);
                        row.find('td:eq(1)').remove(); // Remove formula info
                        row.find('td:eq(1)').remove(); // Remove product info (now at index 1 after first removal)
                        
                        if (j === indices.length - 1) {
                            row.find('td').css('border-bottom', '2px solid #ddd');
                        }
                    }
                }
            });
        },
        language: {
            processing: "Memproses...",
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            loadingRecords: "Memuat...",
            zeroRecords: "Tidak ada data yang ditemukan",
            emptyTable: "Tidak ada data tersedia",
            paginate: {
                first: "Pertama",
                previous: "Sebelumnya",
                next: "Selanjutnya",
                last: "Terakhir"
            }
        },
        responsive: true,
        autoWidth: false,
        scrollX: true
    });

    // Apply filters
    $('#apply-filters').on('click', function() {
        currentFilters = {
            status_filter: $('#status-filter').val(),
            supplier_filter: $('#supplier-filter').val(),
            customer_filter: $('#customer-filter').val(),
            brand_filter: $('#brand-filter').val(),
            formulator_filter: $('#formulator-filter').val(),
            operator_filter: $('#operator-filter').val(),
            ingredient_filter: $('#ingredient-filter').val(),
            start_date: $('#start-date').val(),
            end_date: $('#end-date').val()
        };
        table.ajax.reload();
    });

    // Reset filters
    $('#reset-filters').on('click', function() {
        $('.select2').val('all').trigger('change');
        $('#start-date, #end-date').val('');
        currentFilters = {
            status_filter: 'all',
            supplier_filter: 'all',
            customer_filter: 'all',
            brand_filter: 'all',
            formulator_filter: 'all',
            operator_filter: 'all',
            ingredient_filter: 'all',
            start_date: '',
            end_date: ''
        };
        table.ajax.reload();
    });

    // Update status counts
    function updateStatusCounts() {
        $.ajax({
            url: '{{ route("monitoring-rnd.index") }}?get_counts=1',
            method: 'GET',
            success: function(response) {
                // Update counts if needed
            }
        });
    }

    // Refresh counts every 30 seconds
    setInterval(function() {
        updateStatusCounts();
    }, 30000);

    // Toggle chevron icon
    $('[data-toggle="collapse"]').on('click', function() {
        $(this).find('.fa-chevron-down').toggleClass('collapsed');
    });
});
</script>
@endpush