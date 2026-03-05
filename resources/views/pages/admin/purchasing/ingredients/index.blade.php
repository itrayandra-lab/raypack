@extends('layouts.admin.app')
@section('title', 'PO Bahan Baku')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Data Purchase Order Bahan Baku</h3>
            </div>
            <div class="panel-body">
                
                @can('create purchase orders')
                    <div class="mb-3" style="margin-bottom: 15px;">
                        <a href="{{ route('purchasing.ingredients.create') }}" class="btn btn-primary">
                            <i class="fa fa-plus"></i> Buat PO Bahan Baku
                        </a>
                    </div>
                @endcan

                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="ingredients-po-table">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Tanggal</th>
                                <th>No. PO</th>
                                <th>Supplier</th>
                                <th>Status</th>
                                <th width="10%">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    const table = $('#ingredients-po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('purchasing.ingredients.index') }}"
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'date', name: 'po_date' },
            { data: 'po_number_link', name: 'po_number' },
            { data: 'supplier_name', name: 'supplier.nama_supplier' },
            { data: 'status_label', name: 'status.name' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[1, 'desc']]
    });
});

function deleteData(id) {
    Swal.fire({
        title: 'Apakah Anda yakin?',
        text: "Data yang dihapus tidak dapat dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "{{ url('portal/purchasing/ingredients') }}/" + id,
                type: 'DELETE',
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Terhapus!',
                        text: 'PO Bahan Baku berhasil dihapus.',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(function() {
                        $('#ingredients-po-table').DataTable().ajax.reload();
                    });
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan.'
                    });
                }
            });
        }
    });
}
</script>
@endpush
