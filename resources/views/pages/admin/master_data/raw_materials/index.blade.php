@extends('layouts.admin.app')
@section('title', $page)
@push('styles')
@endpush
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Manajemen {{ $page }}</h3>
                </div>
                <div class="panel-body">
                    @can('create material')
                        <div class="panel-action">
                            <a href="{{ route('material.create') }}" class="btn btn-success btn-sm">
                                <i class="fa fa-plus"></i> <span>Tambah Data</span>
                            </a>
                            @can('import material')
                            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#importRawMaterialModal" id="import-raw-material-btn">
                                <i class="fa fa-upload"></i> <span>Impor Excel</span>
                            </button>
                            @endcan
                        </div>
                    @else
                        <div class="panel-action">
                            <p class="text-muted">Anda tidak memiliki izin untuk menambah data bahan baku.</p>
                        </div>
                    @endcan

                    @can('view material')
                        <table id="raw-materials-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Kode</th>
                                    <th>Percentage</th>
                                    <th>Keterangan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    @else
                        <p class="text-danger">Anda tidak memiliki izin untuk melihat data bahan baku.</p>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="importRawMaterialModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">
                        <i class="fa fa-upload"></i> Impor Bahan Baku dari Excel
                    </h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>

                <form id="import-raw-material-form" 
                    action="{{ route('material.import') }}" 
                    method="POST" 
                    enctype="multipart/form-data"> 
                    @csrf

                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>File Excel <span class="text-danger">*</span></label>
                                    <input type="file" 
                                        name="file" 
                                        class="form-control" 
                                        accept=".xlsx,.xls" 
                                        required> <small class="text-muted">
                                        Format: .xlsx atau .xls (maks 10MB)
                                    </small>
                                </div>

                                <div class="form-group text-center mb-4">
                                    <a href="{{ route('material.template') }}" 
                                    class="btn btn-info btn-sm">
                                        <i class="fa fa-download"></i> Download Template Excel
                                    </a>
                                </div>

                                <div class="alert alert-info">
                                    <strong>Urutan & Format Kolom di Excel (wajib sesuai):</strong>
                                    <ol class="mb-0 pl-4 mt-2">
                                        <li><strong>No</strong> → Nomor urut (boleh kosong)</li>
                                        <li><strong>Name</strong> → Nama bahan baku <span class="text-danger">(wajib)</span></li>
                                        <li><strong>Code</strong> → Kode unik, contoh: B001, B002 <span class="text-danger">(wajib & unik)</span></li>
                                        <li><strong>Percentage</strong> → Kemurnian (1–100, default 100)</li>
                                        <li><strong>Function Material Name</strong> → Nama fungsi persis seperti di sistem 
                                            <span class="text-danger">(wajib)</span><br>
                                            <small>Contoh: Active Pharmaceutical Ingredient, Excipient, Lubricant, dll</small>
                                        </li>
                                        <li><strong>CAS Number</strong> → Opsional</li>
                                        <li><strong>Dosage Form</strong> → Contoh: Tablet, Capsule, dll (opsional)</li>
                                        <li><strong>Percentage Usage</strong> → Contoh: 0.5-2% (opsional)</li>
                                        <li><strong>CAS Files (Google Drive Link)</strong> → Link <strong>sharing publik</strong> file PDF/Doc/Xls<br>
                                            <small class="text-success">
                                                <i class="fa fa-check"></i> Sistem akan otomatis download & simpan file CES
                                            </small>
                                        </li>
                                    </ol>
                                </div>

                                <div class="alert alert-warning">
                                    <i class="fa fa-exclamation-triangle"></i>
                                    <strong>Penting:</strong> Link Google Drive di kolom terakhir harus di-set <strong>"Anyone with the link"</strong> 
                                    agar bisa di-download otomatis.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">
                            Batal
                        </button>
                        <button type="submit" class="btn btn-primary" id="import-submit-btn">
                            <i class="fa fa-spinner fa-spin" style="display: none;"></i>
                            <span>Impor Data</span>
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
            const table = $('#raw-materials-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('material.index') }}',
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'name', name: 'name' },
                    { data: 'code', name: 'code' },
                    { data: 'percentage', name: 'percentage' },
                    { data: 'keterangan', name: 'keterangan' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ]
            });

            $(document).on('click', '.delete-raw-material', function(e) {
                e.preventDefault();
                const $form = $(this).closest('form');
                const $btn = $(this);
                $btn.addClass('btn-loading').prop('disabled', true);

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
                            method: 'DELETE',
                            data: $form.serialize(),
                            success: function(response) {
                                table.ajax.reload();
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: response.message,
                                    timer: 2000
                                });
                            },
                            error: function(xhr) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: xhr.responseJSON?.message || 'Terjadi kesalahan!'
                                });
                            },
                            complete: function() {
                                $btn.removeClass('btn-loading').prop('disabled', false);
                            }
                        });
                    } else {
                        $btn.removeClass('btn-loading').prop('disabled', false);
                    }
                });
            });

            
            $('#import-raw-material-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#import-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);

                var formData = new FormData(this);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        $('#importRawMaterialModal').modal('hide');
                        if (typeof table !== 'undefined') {
                            table.ajax.reload();
                        }
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 2000
                        });
                        $('#import-raw-material-form')[0].reset();
                    },
                    error: function(xhr) {
                        let errorText = xhr.responseJSON?.message || 'Terjadi kesalahan saat mengimpor!';
                        
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            errorText += '<br><ul class="text-left" style="margin-top: 10px;">';
                            let errors = xhr.responseJSON.errors;

                            if (Array.isArray(errors)) {
                                errors.forEach(function(err) {
                                    errorText += '<li>' + err + '</li>';
                                });
                            } else {
                                $.each(errors, function(key, value) {
                                    errorText += '<li>' + (Array.isArray(value) ? value[0] : value) + '</li>';
                                });
                            }
                            errorText += '</ul>';
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            html: errorText
                        });
                    },
                    complete: function() {
                        $btn.removeClass('btn-loading').prop('disabled', false);
                    }
                });
            });
        });

    </script>
@endpush