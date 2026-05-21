@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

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

                <div class="mb-3" style="margin-bottom:15px;">
                    <a href="{{ route('ppic.produksi.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> Tambah Produksi</a>
                </div>

                <div class="table-responsive">
                    <table id="produksi-table" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 30px;">#</th>
                                <th>Produk</th>
                                <th>Batch</th>
                                <th>Netto & Qty</th>
                                <th>Estimasi Produk</th>
                                <th>Tgl Produksi</th>
                                <th>Status</th>
                                <th style="width: 80px;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="aturRencanaModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="aturRencanaForm" method="POST">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Atur Rencana Produksi</h4>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info" id="batch-info-display"></div>
                    <div class="form-group">
                        <label>Tanggal Produksi</label>
                        <input type="date" name="production_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control" required>
                            <option value="pending">Pending</option>
                            <option value="planned">Planned</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.tt-hover {
    visibility: hidden;
    opacity: 0;
    position: absolute;
    bottom: calc(100% + 6px);
    left: 50%;
    transform: translateX(-50%);
    background: #333;
    color: #fff;
    font-size: 11px;
    white-space: nowrap;
    padding: 4px 10px;
    border-radius: 4px;
    z-index: 999;
    pointer-events: none;
    transition: opacity 0.1s ease;
}
.tt-hover::after {
    content: '';
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    border: 5px solid transparent;
    border-top-color: #333;
}
.btn-atur-rencana:hover .tt-hover {
    visibility: visible;
    opacity: 1;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    const table = $('#produksi-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('ppic.produksi.index') }}",
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'product_info', name: 'product_info' },
            { data: 'batch_info', name: 'batch_info' },
            { data: 'netto_qty', name: 'netto_qty', orderable: false, searchable: false },
            { data: 'estimasi', name: 'estimasi', orderable: false, searchable: false },
            { data: 'tgl_produksi', name: 'tgl_produksi', orderable: true, searchable: false },
            { data: 'status', orderable: false },
            { data: 'action', orderable: false, searchable: false },
        ],
        order: [[6, 'desc']],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data produksi",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    $(document).on('click', '.btn-atur-rencana', function () {
        const id = $(this).data('id');
        const batch = $(this).data('batch');
        const currentDate = $(this).data('production-date') || '';
        const currentStatus = $(this).data('status') || 'pending';

        $('#batch-info-display').text('Batch: ' + batch);
        $('input[name="production_date"]').val(currentDate);
        $('select[name="status"]').val(currentStatus);
        $('#aturRencanaForm').attr('action', '{{ route("ppic.produksi.update-rencana", ":id") }}'.replace(':id', id));
        $('#aturRencanaModal').modal('show');
    });

    $('#aturRencanaForm').on('submit', function (e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function () {
                $('#aturRencanaModal').modal('hide');
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Rencana produksi berhasil diperbarui.', timer: 2000, showConfirmButton: false });
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
            },
            complete: function () {
                btn.prop('disabled', false).html('Simpan');
            }
        });
    });
});
</script>
@endpush
