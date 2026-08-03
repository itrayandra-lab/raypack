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

                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-6">
                        <a href="{{ route('prices.index', ['tab' => $tabSlug]) }}" class="btn btn-default btn-sm">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                    <div class="col-md-6 text-right">
                        @can('create raw hargas')
                        <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#addMoqModal">
                            <i class="fa fa-plus"></i> Tambah Harga
                        </button>
                        @endcan
                    </div>
                </div>

                <div class="well">
                    <div class="row">
                        <div class="col-md-12">
                            <h4 style="margin-top:0;">{{ $itemName }}</h4>
                            <span class="label label-primary">{{ $contextLabels[$contextType] ?? $contextType }}</span>
                        </div>
                    </div>
                </div>

                <table class="table table-bordered table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th style="width:50px">#</th>
                            <th>Qty Awal</th>
                            <th>Qty Akhir</th>
                            <th>Harga</th>
                            <th>Status</th>
                            <th style="width:150px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($prices as $idx => $moq)
                        <tr class="{{ $moq->status === 'non_active' ? 'text-muted' : '' }}">
                            <td>{{ $idx + 1 }}</td>
                            <td>{{ number_format($moq->start_qty, 0, ',', '.') }}</td>
                            <td>{{ number_format($moq->end_qty, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($moq->price, 0, ',', '.') }}</td>
                            <td>
                                @if($moq->status === 'active')
                                    <span class="badge badge-success">Active</span>
                                @else
                                    <span class="badge badge-secondary">Non Active</span>
                                @endif
                            </td>
                            <td>
                                @if($moq->status === 'active')
                                    @can('edit raw hargas')
                                    <button class="btn btn-primary btn-sm btn-edit-moq"
                                        data-id="{{ $moq->id }}"
                                        data-start-qty="{{ $moq->start_qty }}"
                                        data-end-qty="{{ $moq->end_qty }}"
                                        data-price="{{ $moq->price }}">
                                        <i class="fa fa-pencil"></i> Edit
                                    </button>
                                    @endcan
                                    @can('delete raw hargas')
                                    <button class="btn btn-danger btn-sm btn-delete-moq" data-id="{{ $moq->id }}">
                                        <i class="fa fa-trash"></i> Hapus
                                    </button>
                                    @endcan
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">Belum ada data harga</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

            </div>
        </div>
    </div>
</div>

{{-- Add MOQ Modal --}}
@can('create raw hargas')
<div class="modal fade" id="addMoqModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="addMoqForm">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title">Tambah Harga</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Qty Awal <span class="text-danger">*</span></label>
                                <input type="number" name="start_qty" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Qty Akhir <span class="text-danger">*</span></label>
                                <input type="number" name="end_qty" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Harga <span class="text-danger">*</span></label>
                        <input type="number" name="price" class="form-control" step="0.01" min="0" required>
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
@endcan

{{-- Edit MOQ Modal --}}
@can('edit raw hargas')
<div class="modal fade" id="editMoqModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="editMoqForm">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title">Edit Harga</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Qty Awal <span class="text-danger">*</span></label>
                                <input type="number" name="start_qty" id="edit-start-qty" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Qty Akhir <span class="text-danger">*</span></label>
                                <input type="number" name="end_qty" id="edit-end-qty" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Harga <span class="text-danger">*</span></label>
                        <input type="number" name="price" id="edit-price" class="form-control" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    var contextType = '{{ $contextType }}';
    var contextId = '{{ $contextId }}';
    var baseUrl = '{{ url("portal/prices") }}/' + contextType + '/' + contextId;
    var csrfToken = '{{ csrf_token() }}';

    $('#addMoqForm').on('submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('button[type=submit]');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: baseUrl,
            type: 'POST',
            data: $(this).serialize(),
        })
        .done(function (res) {
            window.location.href = res.redirect;
        })
        .fail(function (xhr) {
            var msg = xhr.responseJSON?.message || 'Gagal menyimpan data.';
            Swal.fire('Error', msg, 'error');
        })
        .always(function () {
            $btn.prop('disabled', false).html('Simpan');
        });
    });

    $(document).on('click', '.btn-edit-moq', function (e) {
        e.preventDefault();
        var btn = $(this);
        $('#edit-start-qty').val(btn.data('start-qty'));
        $('#edit-end-qty').val(btn.data('end-qty'));
        $('#edit-price').val(btn.data('price'));
        $('#editMoqForm').attr('action', baseUrl + '/' + btn.data('id'));
        $('#editMoqModal').modal('show');
    });

    $('#editMoqForm').on('submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('button[type=submit]');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize() + '&_method=PUT',
        })
        .done(function (res) {
            window.location.href = res.redirect;
        })
        .fail(function (xhr) {
            var msg = xhr.responseJSON?.message || 'Gagal menyimpan data.';
            Swal.fire('Error', msg, 'error');
        })
        .always(function () {
            $btn.prop('disabled', false).html('Simpan Perubahan');
        });
    });

    $(document).on('click', '.btn-delete-moq', function (e) {
        e.preventDefault();
        var id = $(this).data('id');
        Swal.fire({
            title: 'Hapus Harga?',
            text: 'Status akan berubah menjadi non active.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.isConfirmed) {
                $.ajax({
                    url: baseUrl + '/' + id,
                    type: 'POST',
                    data: { _token: csrfToken, _method: 'DELETE' }
                })
                .done(function () {
                    window.location.reload();
                })
                .fail(function (xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghapus data.', 'error');
                });
            }
        });
    });
});
</script>
@endpush
