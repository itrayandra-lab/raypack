@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-robot"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="mb-3">
                    <a href="{{ route('custom-ai.create') }}" class="btn btn-primary btn-sm">
                        <i class="fa fa-plus"></i> Tambah Prompt
                    </a>
                </div>

                <table id="custom-ai-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="4%">No</th>
                            <th>Modul</th>
                            <th>Prompt (Preview)</th>
                            <th width="10%">Status</th>
                            <th width="15%">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {
    var table = $('#custom-ai-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route("custom-ai.index") }}',
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'modul' },
            { data: 'prompt_preview', orderable: false },
            { data: 'status', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false },
        ],
        language: {
            processing: 'Memproses...',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            zeroRecords: 'Tidak ada data',
            emptyTable: 'Belum ada data',
            paginate: { previous: 'Sebelumnya', next: 'Selanjutnya' }
        }
    });

    $(document).on('click', '.btn-delete', function () {
        var id = $(this).data('id');
        var modul = $(this).data('modul');
        Swal.fire({
            title: 'Hapus Prompt?',
            text: 'Modul: ' + modul,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/portal/custom-ai/' + id,
                    type: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function (res) {
                        Swal.fire('Berhasil', res.message, 'success');
                        table.ajax.reload();
                    },
                    error: function () {
                        Swal.fire('Error', 'Gagal menghapus data.', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush
