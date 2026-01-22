@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view procedures')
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
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-list-ol"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Halaman ini menampilkan semua prosedur pembuatan yang telah dibuat, dikelompokkan berdasarkan nomor formulasi. Anda dapat menambah prosedur baru, melihat detail, atau mengedit prosedur yang sudah ada.
                </div>

                <div class="panel-action mb-3">
                    @can('create procedures')
                    <a href="{{ route('procedures.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Buat Prosedur Baru
                    </a>
                    @endcan
                </div>

                <table id="procedures-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="25%">Formulasi</th>
                            <th width="20%">Customer</th>
                            <th width="10%">Jumlah Step</th>
                            <th width="10%">Status</th>
                            <th width="15%">Terakhir Update</th>
                            @if(auth()->user()->can('edit procedures') || auth()->user()->can('delete procedures'))
                            <th width="15%">Action</th>
                            @endif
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
    @if(auth()->user()->can('view procedures'))
    const table = $('#procedures-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('procedures.index') }}",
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
            { data: 'formula_info', name: 'formula_no' },
            { data: 'customer_info', name: 'customer.nama_customer' },
            { data: 'procedure_count', name: 'procedure_count', orderable: false },
            { data: 'status_info', name: 'status' },
            { data: 'last_updated', name: 'last_updated', orderable: false }
            @if(auth()->user()->can('edit procedures') || auth()->user()->can('delete procedures'))
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endif
        ],
        order: [[1, 'desc']],
        pageLength: 25
    });
    @endif

    @if(auth()->user()->can('delete procedures'))
    // Delete all procedures for a formula
    $(document).on('click', '.delete-procedures', function() {
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Hapus Semua Prosedur?',
            text: 'Semua prosedur untuk formulasi ini akan dihapus dan tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus Semua!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('procedures.destroy', ':id') }}".replace(':id', id),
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
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Gagal menghapus prosedur'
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