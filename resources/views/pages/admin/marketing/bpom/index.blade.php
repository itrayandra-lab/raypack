@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" />
@endpush

@section('content')

@cannot('view bpom')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-danger">
            <strong>Akses Ditolak!</strong> Anda tidak memiliki izin untuk melihat halaman ini.
        </div>
    </div>
</div>
@else

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create bpom')
                    <a href="{{ route('marketing.bpom.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>Pengajuan BPOM</span>
                    </a>
                    @endcan
                </div>

                <table id="bpom-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="20%">Kode</th>
                            <th width="15%">Tanggal</th>
                            <th width="25%">Brand & Customer</th>
                            <th width="15%">Jumlah Produk</th>
                            @canany(['edit bpom', 'delete bpom'])
                            <th width="20%">Aksi</th>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    @can('view bpom')
    const table = $('#bpom-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('marketing.bpom.index') }}",
            type: 'GET',
            error: function(xhr, error, code) {
                console.log('Error:', xhr.responseText);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat memuat data'
                });
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'code_info', name: 'code' },
            { data: 'formatted_request_date', name: 'request_date' },
            { data: 'brand_info', name: 'brand_info', orderable: false },
            { data: 'product_count', name: 'product_count', orderable: false, searchable: false }
            @canany(['edit bpom', 'delete bpom'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ],
        order: [[2, 'desc']]
    });

    $(document).on('click', '.delete-bpom', function(e) {
        e.preventDefault();
        const bpomId = $(this).data('id');
        
        Swal.fire({
            title: 'Hapus BPOM?',
            text: "Data BPOM dan semua produknya akan dihapus!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/marketing/bpom') }}/" + bpomId,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        if (response.success) {
                            table.ajax.reload();
                            Swal.fire('Terhapus!', response.message, 'success');
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan saat menghapus data', 'error');
                    }
                });
            }
        });
    });
    @endcan
});
</script>
@endpush
