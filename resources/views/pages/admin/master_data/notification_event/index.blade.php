@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Manajemen {{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    Atur ke divisi mana saja setiap jenis notifikasi dikirim. Pengaturan ini belum
                    memengaruhi pengiriman notifikasi yang sedang berjalan.
                </div>

                <div class="panel-action">
                    @can('manage notification events')
                    <button class="btn btn-success btn-sm" id="btn-create-notification-event">
                        <i class="fa fa-plus"></i> Tambah Konfigurasi
                    </button>
                    @endcan
                </div>

                <table id="notification-events-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Event</th>
                            <th>Nama Notifikasi</th>
                            <th>Modul</th>
                            <th>Divisi Sumber</th>
                            <th>Divisi Penerima</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="notificationEventModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="notificationEventModalTitle">Tambah Konfigurasi Notifikasi</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="notification-event-form">
                @csrf
                <input type="hidden" name="_method" id="notification-event-method" value="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Event <span class="text-danger">*</span></label>
                                <input type="text" name="event_key" id="event_key" class="form-control" placeholder="Contoh: po.created" required>
                                <small class="text-muted">Kode unik, digunakan di kode program.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Notifikasi <span class="text-danger">*</span></label>
                                <input type="text" name="event_name" id="event_name" class="form-control" placeholder="Contoh: PO Baru Dibuat" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Modul</label>
                                <input type="text" name="module" id="module" class="form-control" placeholder="Contoh: Purchase Order">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Divisi Sumber</label>
                                <select name="source_division_id" id="source_division_id" class="form-control select2" style="width:100%">
                                    <option value="">-- Tidak ada --</option>
                                    @foreach($divisions as $division)
                                        <option value="{{ $division->id }}">{{ $division->division_name }} ({{ $division->code_div }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" id="description" class="form-control" rows="2" placeholder="Keterangan singkat notifikasi ini"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Divisi Penerima</label>
                        <div class="checkbox checkbox-primary" style="margin-bottom:10px;">
                            <input type="checkbox" id="select-all-divisions">
                            <label for="select-all-divisions"><strong>Pilih Semua Divisi</strong></label>
                        </div>
                        <div class="row" id="division-checklist" style="max-height:240px; overflow-y:auto; border:1px solid #eee; padding:10px; margin:0;">
                            @foreach($divisions as $division)
                                <div class="col-md-4">
                                    <div class="checkbox checkbox-success">
                                        <input type="checkbox" class="division-checkbox" id="division-{{ $division->id }}" name="division_ids[]" value="{{ $division->id }}">
                                        <label for="division-{{ $division->id }}">
                                            {{ $division->division_name }}
                                            <small class="text-muted">({{ $division->code_div }})</small>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="checkbox checkbox-primary">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                            <label for="is_active">Aktif</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="notification-event-submit">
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
$(document).ready(function() {
    const table = $('#notification-events-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('notification-events.index') }}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'event_key', name: 'event_key' },
            { data: 'event_name', name: 'event_name' },
            { data: 'module', name: 'module' },
            { data: 'source_division_id', name: 'source_division_id', orderable: false, searchable: false },
            { data: 'targets', name: 'targets', orderable: false, searchable: false },
            { data: 'is_active', name: 'is_active' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    const $modal = $('#notificationEventModal');
    const $form = $('#notification-event-form');

    $('#source_division_id').select2({
        dropdownParent: $modal,
        placeholder: '-- Pilih Divisi Sumber --',
        allowClear: true
    });

    function resetForm() {
        $form[0].reset();
        $form.attr('action', '{{ route('notification-events.store') }}');
        $('#notification-event-method').val('POST');
        $('#notificationEventModalTitle').text('Tambah Konfigurasi Notifikasi');
        $('.division-checkbox').prop('checked', false);
        $('#select-all-divisions').prop('checked', false);
        $('#is_active').prop('checked', true);
        $('#source_division_id').val('').trigger('change');
    }

    $('#btn-create-notification-event').on('click', function() {
        resetForm();
        $modal.modal('show');
    });

    $('#select-all-divisions').on('change', function() {
        $('.division-checkbox').prop('checked', this.checked);
    });

    $(document).on('change', '.division-checkbox', function() {
        const total = $('.division-checkbox').length;
        const checked = $('.division-checkbox:checked').length;
        $('#select-all-divisions')
            .prop('checked', total > 0 && total === checked)
            .prop('indeterminate', checked > 0 && checked < total);
    });

    $(document).on('click', '.edit-notification-event', function() {
        const id = $(this).data('id');

        $.get('{{ url('portal/notification-events') }}/' + id, function(event) {
            resetForm();
            $form.attr('action', '{{ url('portal/notification-events') }}/' + id);
            $('#notification-event-method').val('PUT');
            $('#notificationEventModalTitle').text('Edit Konfigurasi Notifikasi');

            $('#event_key').val(event.event_key);
            $('#event_name').val(event.event_name);
            $('#module').val(event.module);
            $('#description').val(event.description);
            $('#source_division_id').val(event.source_division_id).trigger('change');
            $('#is_active').prop('checked', !!event.is_active);

            const targetIds = (event.divisions || []).map(function(division) {
                return String(division.id);
            });
            $('.division-checkbox').each(function() {
                $(this).prop('checked', targetIds.includes(String(this.value)));
            });
            $('.division-checkbox').first().trigger('change');

            $modal.modal('show');
        });
    });

    $form.on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#notification-event-submit').prop('disabled', true);

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            success: function(response) {
                $modal.modal('hide');
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    timer: 2000
                });
            },
            error: function(xhr) {
                const errors = xhr.responseJSON?.errors;
                let errorMsg = xhr.responseJSON?.message || 'Terjadi kesalahan';

                if (errors) {
                    errorMsg = Object.values(errors).map(function(error) {
                        return error[0];
                    }).join('<br>');
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    html: errorMsg
                });
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    $(document).on('click', '.delete-notification-event', function(e) {
        e.preventDefault();
        const $form = $(this).closest('form');

        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Konfigurasi notifikasi yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                success: function(response) {
                    table.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: 'Terhapus!',
                        text: response.message,
                        timer: 2000
                    });
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: xhr.responseJSON?.message || 'Gagal menghapus data'
                    });
                }
            });
        });
    });
});
</script>
@endpush
