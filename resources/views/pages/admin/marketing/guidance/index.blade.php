@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view guidance')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading"><h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3></div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-file-text-o"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">
                @can('create guidance')
                <div style="margin-bottom:15px;">
                    <a href="{{ route('marketing.guidance.create') }}" class="btn btn-success"><i class="fa fa-plus"></i> Buat Guidance</a>
                </div>
                @endcan
                <table id="guidance-table" class="table table-striped table-bordered" style="width:100%;">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Doc Number</th>
                            <th>Brand</th>
                            <th>Produk</th>
                            <th>Tanggal Berlaku</th>
                            <th>Status</th>
                            <th>Dibuat Oleh</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endif

<form id="delete-form" method="POST" style="display:none;">
    @csrf @method('DELETE')
</form>
@endsection

@push('styles')
<style>
#btn-export-excel.disabled { opacity:0.5; cursor:not-allowed !important; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    @can('view guidance')
    const table = $('#guidance-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('marketing.guidance.index') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'doc_number', name: 'doc_number' },
            { data: 'brand_name', name: 'brand_name', orderable: false },
            { data: 'product_name', name: 'product_name', orderable: false },
            { data: 'effective_date', name: 'effective_date' },
            { data: 'status_badge', name: 'status', orderable: false, searchable: false },
            { data: 'created_by', name: 'created_by', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [[0, 'desc']],
        pageLength: 10,
    });

    $(document).on('click', '.btn-delete', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Hapus Guidance?',
            text: 'Data yang dihapus tidak dapat dikembalikan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
        }).then((result) => {
            if (result.isConfirmed) {
                const form = $('#delete-form');
                form.attr('action', "{{ route('marketing.guidance.destroy', ':id') }}".replace(':id', id));
                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: form.serialize(),
                    success: function(res) {
                        if (res.success) {
                            Swal.fire('Berhasil', res.message, 'success');
                            table.ajax.reload();
                        }
                    },
                    error: function() {
                        Swal.fire('Error', 'Gagal menghapus data.', 'error');
                    }
                });
            }
        });
    });

    $(document).on('click', '.btn-copy-link', function() {
        const link = $(this).data('link');
        navigator.clipboard.writeText(link).then(() => {
            Swal.fire('Tersalin', 'Link berhasil disalin ke clipboard.', 'success');
        });
    });
    @endcan
});
</script>
@endpush
