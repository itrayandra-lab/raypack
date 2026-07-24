@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view ingredients technical')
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
            <h4><i class="fa fa-info-circle"></i> Informasi Bahan Teknis</h4>
            <p><strong>Database Bahan Kimia R&D</strong> - Sistem ini menyimpan spesifikasi teknis dan legalitas bahan baku untuk pengembangan produk:</p>
            <ul class="mb-0">
                <li><strong>Spesifikasi Teknis</strong> - CAS number, appearance, pH range</li>
                <li><strong>Dokumentasi</strong> - MSDS dan COA untuk keamanan dan kualitas</li>
                <li><strong>Legalitas</strong> - Status sertifikasi halal dan compliance</li>
                <li><strong>Storage Info</strong> - Shelf life dan catatan penyimpanan khusus</li>
            </ul>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create ingredients technical')
                    <a href="{{ route('ingredients-technical.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </a>
                    @endcan
                </div>

                <table id="ingredients-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Bahan</th>
                            <th>Master Bahan</th>
                            <th>CAS Number</th>
                            <th>Fungsi</th>
                            <th>Supplier</th>
                            <th>Status Halal</th>
                            <th>Tipe Stok</th>
                            <th>Unlimited</th>
                            <th>Status Bahan</th>
                            @canany(['edit ingredients technical', 'delete ingredients technical'])
                            <th>Action</th>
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
<script>
$(document).ready(function() {
    @can('view ingredients technical')
    const table = $('#ingredients-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ingredients-technical.index') }}",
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
            { data: 'ingredient_code', name: 'ingredient_code' },
            { data: 'master_name', name: 'master_name', orderable: false },
            { data: 'cas_number', name: 'cas_number', orderable: false, searchable: false },
            { data: 'function_names', name: 'function_names', orderable: false },
            { data: 'supplier_name', name: 'supplier_name', orderable: false },
            { data: 'halal_status', name: 'halal_status', orderable: false, searchable: false },
            { data: 'type_stock', name: 'type_stock', orderable: false, searchable: false },
            { data: 'is_unlimited', name: 'is_unlimited', orderable: false, searchable: false },
            { data: 'status', name: 'status', orderable: false, searchable: false }
            @canany(['edit ingredients technical', 'delete ingredients technical'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ]
    });
    @endcan

    @can('delete ingredients technical')
    $(document).on('click', '.delete-ingredient', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('ingredients-technical.index') }}/" + id,
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        table.ajax.reload();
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
});
</script>
@endpush