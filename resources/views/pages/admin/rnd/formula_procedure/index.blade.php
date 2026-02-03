@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Formula Header Info -->
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-flask"></i> Informasi Formulasi
                </h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">No. Formulasi:</th>
                                <td><strong class="text-primary">{{ $formula->formula_no }}</strong></td>
                            </tr>
                            <tr>
                                <th>Nama Produk:</th>
                                <td><strong>{{ $formula->product_name }}</strong></td>
                            </tr>
                            <tr>
                                <th>Customer:</th>
                                <td>{{ $formula->customer ? $formula->customer->nama_customer : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">No Percobaan:</th>
                                <td><span class="badge badge-warning">{{ $formula->trial_no }}</span></td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td><span class="badge {{ $formula->status_color }}">{{ $formula->status_label }}</span></td>
                            </tr>
                            <tr>
                                <th>Tanggal Trial:</th>
                                <td>{{ $formula->trial_date ? $formula->trial_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Procedure Management -->
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-list-ol"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="panel-action mb-3">
                    <button type="button" class="btn btn-success btn-sm" id="add-procedure-btn">
                        <i class="fa fa-plus"></i> Tambah Step Prosedur
                    </button>
                    <button type="button" class="btn btn-info btn-sm" id="reorder-btn">
                        <i class="fa fa-sort"></i> Atur Urutan
                    </button>
                    <a href="{{ route('formula.show', $formula->id) }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali ke Formulasi
                    </a>
                </div>

                <table id="procedures-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="10%">Step</th>
                            <th>Deskripsi Prosedur</th>
                            <th width="15%">Waktu Input</th>
                            <th width="15%">Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Procedure Modal -->
<div class="modal fade" id="procedureModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Tambah Prosedur</h4>
            </div>
            <form id="procedureForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="description">Deskripsi Prosedur <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="description" name="description" rows="8" 
                                  placeholder="Masukkan deskripsi langkah prosedur pembuatan secara detail..."></textarea>
                        <small class="text-muted">Minimal 10 karakter. Jelaskan langkah kerja dengan detail.</small>
                    </div>
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> 
                        <strong>Tips:</strong> Jelaskan prosedur dengan detail termasuk suhu, waktu, dan kondisi khusus yang diperlukan.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan Prosedur
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Procedure Modal -->
<div class="modal fade" id="viewProcedureModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Detail Prosedur</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Step:</label>
                    <div id="view-step"></div>
                </div>
                <div class="form-group">
                    <label>Deskripsi Prosedur:</label>
                    <div id="view-description" class="well"></div>
                </div>
                <div class="form-group">
                    <label>Waktu Input:</label>
                    <div id="view-logged-time"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let formulaId = {{ $formula->id }};
    let editingId = null;
    
    const table = $('#procedures-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('formula.procedures.index', $formula->id) }}",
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
            { data: 'step_display', name: 'step_no' },
            { data: 'description_preview', name: 'description' },
            { data: 'logged_time', name: 'logged_at' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[0, 'asc']],
        pageLength: 25
    });

    // Add procedure
    $('#add-procedure-btn').on('click', function() {
        editingId = null;
        $('#procedureForm')[0].reset();
        $('.modal-title').text('Tambah Prosedur');
        $('#procedureModal').modal('show');
    });

    // Submit form
    $('#procedureForm').on('submit', function(e) {
        e.preventDefault();
        
        const url = editingId 
            ? "{{ route('formula.procedures.update', [$formula->id, ':id']) }}".replace(':id', editingId)
            : "{{ route('formula.procedures.store', $formula->id) }}";
        
        const method = editingId ? 'PUT' : 'POST';
        
        $.ajax({
            url: url,
            method: method,
            data: $(this).serialize() + '&_token={{ csrf_token() }}',
            success: function(response) {
                $('#procedureModal').modal('hide');
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                });
            },
            error: function(xhr) {
                let message = 'Terjadi kesalahan';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = xhr.responseJSON.errors;
                    message = Object.values(errors).flat().join('\n');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
                });
            }
        });
    });

    // View procedure
    $(document).on('click', '.view-procedure', function() {
        const id = $(this).data('id');
        
        $.ajax({
            url: "{{ route('formula.procedures.show', [$formula->id, ':id']) }}".replace(':id', id),
            method: 'GET',
            success: function(response) {
                $('#view-step').html('<span class="badge badge-primary">Step ' + response.step_no + '</span>');
                $('#view-description').html(response.description.replace(/\n/g, '<br>'));
                $('#view-logged-time').text(new Date(response.logged_at).toLocaleString('id-ID'));
                $('#viewProcedureModal').modal('show');
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal memuat data prosedur'
                });
            }
        });
    });

    // Edit procedure
    $(document).on('click', '.edit-procedure', function() {
        const id = $(this).data('id');
        editingId = id;
        
        $.ajax({
            url: "{{ route('formula.procedures.show', [$formula->id, ':id']) }}".replace(':id', id),
            method: 'GET',
            success: function(response) {
                $('#description').val(response.description);
                $('.modal-title').text('Edit Prosedur - Step ' + response.step_no);
                $('#procedureModal').modal('show');
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal memuat data prosedur'
                });
            }
        });
    });

    // Delete procedure
    $(document).on('click', '.delete-procedure', function() {
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Hapus Prosedur?',
            text: 'Prosedur yang dihapus tidak dapat dikembalikan dan akan mengubah urutan step!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('formula.procedures.destroy', [$formula->id, ':id']) }}".replace(':id', id),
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
});
</script>
@endpush