@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view sample acc bpom')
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
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-check-circle"></i> {{ $page }}
                    <span class="badge badge-success pull-right" style="font-size: 10px;">MKT</span>
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Fitur ini digunakan untuk melakukan ACC terhadap sampel yang telah dibuat dan mengajukan request pendaftaran BPOM. 
                    Pilih formulasi yang akan di-ACC, sistem akan otomatis menampilkan informasi customer dan produk terkait.
                </div>

                <div class="panel-action mb-3">
                    @can('create sample acc bpom')
                    <a href="{{ route('marketing.sample-acc-bpom.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Buat ACC & Request BPOM
                    </a>
                    @endcan
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered dt-responsive nowrap" id="acc-bpom-table" style="width:100%">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th width="15%">Tanggal Request</th>
                                <th width="20%">Formula</th>
                                <th width="15%">Customer</th>
                                <th width="20%">Info BPOM</th>
                                <th width="10%">Status</th>
                                @canany(['edit sample acc bpom', 'delete sample acc bpom'])
                                <th width="15%">Action</th>
                                @endcanany
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endcannot
@endsection

@push('styles')
<style>
.badge {
    font-size: 11px;
    padding: 4px 8px;
}

.panel-action {
    margin-bottom: 20px;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    @can('view sample acc bpom')
    // Initialize DataTable
    const table = $('#acc-bpom-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('marketing.sample-acc-bpom.index') }}",
            type: 'GET',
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
            { data: 'formatted_request_date', name: 'request_date' },
            { data: 'formula_info', name: 'formula.formula_no', orderable: false },
            { data: 'customer_info', name: 'formula.sampleRequest.customer.nama_customer', orderable: false },
            { data: 'bpom_info', name: 'bpom_brand_name', orderable: false },
            { data: 'status_info', name: 'status_acc' }
            @canany(['edit sample acc bpom', 'delete sample acc bpom'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ],
        order: [[1, 'desc']], // Data terbaru di atas berdasarkan tanggal request
        pageLength: 25,
        language: {
            processing: "Memuat data...",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            zeroRecords: "Data tidak ditemukan",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    // Refresh table function
    function refreshTable() {
        table.ajax.reload(null, false);
    }

    // Auto refresh every 30 seconds
    setInterval(refreshTable, 30000);
    @endcan
});
</script>
@endpush