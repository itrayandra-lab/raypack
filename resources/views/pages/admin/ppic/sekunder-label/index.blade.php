@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<style>
    .table-responsive { overflow-x: visible; }
    .table-responsive .dropdown-menu { position: absolute !important; }
</style>
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title" style="margin:0;"><i class="fa fa-tags"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div style="margin-bottom:12px;">
                    @can('ppic.sekunder-label.create')
                    <a href="{{ route('ppic.sekunder-label.create') }}" class="btn btn-success btn-sm"><i class="fa fa-plus"></i> <span>Tambah Sekunder Label</span></a>
                    @endcan
                </div>
                @if(session('success'))
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {{ session('success') }}
                </div>
                @endif
                @if(session('error'))
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {{ session('error') }}
                </div>
                @endif

                <div class="table-responsive">
                    <table id="sekunder-label-table" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width:40px;">No</th>
                                <th>Batch</th>
                                <th>Produk</th>
                                <th style="width:140px;">Qty Dikerjakan</th>
                                <th style="width:150px;">Label Dus</th>
                                <th style="width:190px;">Draft / Dikirim / Diterima</th>
                                <th style="width:120px;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(function () {
    var table = $('#sekunder-label-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('ppic.sekunder-label.index') }}'
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch_no', name: 'batch_no', searchable: false },
            { data: 'produk', name: 'produk', searchable: false },
            { data: 'qty_dikerjakan', name: 'qty_dikerjakan', orderable: false, searchable: false, className: 'text-right' },
            { data: 'label_dus', name: 'label_dus', orderable: false, searchable: false, className: 'text-center' },
            { data: 'status_gudang', name: 'status_gudang', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: { first: "Pertama", last: "Terakhir", next: "Selanjutnya", previous: "Sebelumnya" }
        }
    });

    // Hapus seluruh label satu batch via SweetAlert + AJAX (seperti produksi)
    $(document).on('click', '.btn-delete-label', function () {
        var deleteUrl = $(this).data('delete-url');
        var batch = $(this).data('batch');
        var dus = $(this).data('dus');
        Swal.fire({
            icon: 'question',
            title: 'Hapus label batch ini?',
            text: 'Batch ' + batch + ' (' + dus + ' dus) akan dihapus permanen. Hanya bisa jika semua dus masih Draft.',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonText: 'Batal',
            confirmButtonText: 'Ya, Hapus'
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: deleteUrl,
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    success: function (res) {
                        if (res.success) {
                            Swal.fire('Berhasil', res.message, 'success');
                            table.ajax.reload();
                        } else {
                            Swal.fire('Error', res.message || 'Gagal menghapus label.', 'error');
                        }
                    },
                    error: function (xhr) {
                        var msg = 'Gagal menghapus label.';
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush
@endsection
