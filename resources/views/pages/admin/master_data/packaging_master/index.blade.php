@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view packaging types')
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
        @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fa fa-check"></i> {{ session('success') }}
        </div>
        @endif

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-cube"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                @can('create packaging types')
                <div class="mb-3">
                    <a href="{{ route('packaging-master.create') }}" class="btn btn-primary">
                        <i class="fa fa-plus"></i> Tambah Master Kemasan
                    </a>
                </div>
                @endcan

                <div class="table-responsive">
                    <table id="packaging-master-table" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Nama</th>
                                <th width="15%">Digunakan</th>
                                @canany(['edit packaging types', 'delete packaging types'])
                                <th width="10%">Aksi</th>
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
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap.min.css">
@endpush

@push('scripts')
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap.min.js"></script>
<script>
$(document).ready(function() {
    @can('view packaging types')
    var table = $('#packaging-master-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('packaging-master.index') }}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'usage_count', name: 'usage_count', orderable: false }
            @canany(['edit packaging types', 'delete packaging types'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ],
        order: [[1, 'asc']]
    });
    @endcan

    @can('delete packaging types')
    // Handle delete
    $('#packaging-master-table').on('click', '.btn-delete', function() {
        var id = $(this).data('id');
        
        Swal.fire({
            title: 'Yakin ingin menghapus?',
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
                    url: '{{ url('portal/packaging-master') }}/' + id,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 2000
                        });
                        table.ajax.reload();
                    },
                    error: function(xhr) {
                        var errorMsg = 'Terjadi kesalahan';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: errorMsg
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
