@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view pending requests')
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
        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-info-circle"></i> Sample Request yang Sudah Disetujui</h4>
            <p><strong>Halaman ini menampilkan sample request yang sudah disetujui R&D tetapi belum dibuat formulasinya.</strong></p>
            <p>Klik tombol "Buat Formulasi" untuk memulai proses formulasi dari sample request yang dipilih.</p>
        </div>
        
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - Belum Dikerjakan</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    <a href="{{ route('formulas.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> <span>Kembali ke Formulasi</span>
                    </a>
                    @can('create formulasi request')
                    <a href="{{ route('formulas.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>Buat Formulasi Inovasi</span>
                    </a>
                    @endcan
                </div>

                <table id="pending-requests-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Request</th>
                            <th>Customer</th>
                            <th>Brand</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Sales</th>
                            <th>Tanggal Disetujui</th>
                            <th>Status</th>
                            @can('create formulasi request')
                            <th>Action</th>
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
<script>
$(document).ready(function() {
    @if(auth()->user()->can('view pending requests'))
    const table = $('#pending-requests-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('formulas.pending-requests') }}",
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
            { data: 'sales_name', name: 'sales_name' },
            { data: 'approved_date', name: 'updated_at' },
            { data: 'status_badge', name: 'status' }
            @if(auth()->user()->can('create formulasi request'))
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endif
        ],
        order: [[7, 'desc']] // Order by approved date desc
    });
    @endif
});
</script>
@endpush