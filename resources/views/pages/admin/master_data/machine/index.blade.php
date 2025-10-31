@extends('layouts.admin.app')
@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading d-flex justify-content-between align-items-center">
                <h3 class="panel-title">Manajemen {{ $page }}</h3>
            </div>

            <div class="panel-body">
                @can('create machine')
                <div class="panel-action">
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createMachineModal" id="create-machine-btn">
                        <i class="fa fa-plus"></i> Tambah Data
                    </button>
                </div>
                @endcan

                @can('view machine')
                    <table id="machine-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Mesin</th>
                                <th>Batas (Limit)</th>
                                <th>Satuan</th>
                                <th>Dibuat Pada</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                    </table>
                @else
                    <p class="text-danger">Anda tidak memiliki izin untuk melihat data mesin.</p>
                @endcan
            </div>
        </div>
    </div>
</div>

<!-- Create Machine Modal -->
<div class="modal fade" id="createMachineModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Tambah Machine</h4></div>
            <form id="create-machine-form" action="{{ route('machine.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Mesin</label>
                        <input type="text" name="name" id="create_name" class="form-control"
                               placeholder="Masukkan nama mesin" required
                               oninput="this.value = this.value.toUpperCase()">
                    </div>
                    <div class="form-group">
                        <label>Batas (Limit)</label>
                        <input type="number" name="limit" id="create_limit" class="form-control"
                               placeholder="Masukkan batas" required min="0">
                    </div>
                    <div class="form-group">
                        <label>Satuan</label>
                        <input type="text" name="unit" id="create_unit" class="form-control"
                               placeholder="Masukkan satuan" required oninput="this.value = this.value.toUpperCase()">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="create-submit-btn">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Machine Modal -->
<div class="modal fade" id="editMachineModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Edit Machine</h4></div>
            <form id="edit-machine-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Mesin</label>
                        <input type="text" name="name" id="edit_name" class="form-control"
                               placeholder="Masukkan nama mesin" required
                               oninput="this.value = this.value.toUpperCase()">
                    </div>
                    <div class="form-group">
                        <label>Batas (Limit)</label>
                        <input type="number" name="limit" id="edit_limit" class="form-control"
                               placeholder="Masukkan batas" required min="0">
                    </div>
                    <div class="form-group">
                        <label>Satuan</label>
                        <input type="text" name="unit" id="edit_unit" class="form-control"
                               placeholder="Masukkan satuan" required
                               oninput="this.value = this.value.toUpperCase()">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="edit-submit-btn">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = $('#machine-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('machine.index') }}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'limit', name: 'limit' },
            { data: 'unit', name: 'unit' },
            { data: 'created_at', name: 'created_at' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    // CREATE
    $('#create-machine-form').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#create-submit-btn').prop('disabled', true);

        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#createMachineModal').modal('hide');
                $('#create-machine-form')[0].reset();
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 2000 });
            },
            error: function(xhr) {
                Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Terjadi kesalahan!' });
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    // EDIT OPEN
    $(document).on('click', '.edit-machine', function() {
        const id = $(this).data('id');
        $('#edit-machine-form').attr('action', '/portal/machine/' + id);
        $('#edit_name').val($(this).data('name'));
        $('#edit_limit').val($(this).data('limit'));
        $('#edit_unit').val($(this).data('unit'));
        $('#editMachineModal').modal('show');
    });

    // UPDATE
    $('#edit-machine-form').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#edit-submit-btn').prop('disabled', true);

        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#editMachineModal').modal('hide');
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 2000 });
            },
            error: function(xhr) {
                Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Terjadi kesalahan!' });
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    // DELETE
    $(document).on('click', '.delete-machine', function(e) {
        e.preventDefault();
        const $form = $(this).closest('form');

        Swal.fire({
            title: "Apakah Anda yakin?",
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Ya, hapus!",
            cancelButtonText: "Batal"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: $form.attr('action'),
                    method: 'POST', 
                    data: $form.serialize(),
                    success: function(res) {
                        table.ajax.reload();
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 2000 });
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Terjadi kesalahan!' });
                    }
                });
            }
        });
    });
});
</script>
@endpush
