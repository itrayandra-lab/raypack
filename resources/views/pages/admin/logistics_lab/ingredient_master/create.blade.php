@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('ingredient-master.store') }}" method="POST" enctype="multipart/form-data" id="ingredient-form">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Bahan <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>CAS Number</label>
                                <input type="text" name="cas_number" class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Usage Percentage</label>
                                <input type="text" name="usage_percentage" class="form-control" placeholder="Contoh: 0.1-5%">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Dosage Form</label>
                                <select name="dosage_form" class="form-control select2">
                                    <option value="">Pilih Dosage Form</option>
                                    <option value="2 Phase">2 Phase</option>
                                    <option value="Padat">Padat</option>
                                    <option value="Cair">Cair</option>
                                    <option value="Cairan Kental">Cairan Kental</option>
                                    <option value="Serbuk">Serbuk</option>
                                    <option value="Serbuk Compact">Serbuk Compact</option>
                                    <option value="Krim">Krim</option>
                                    <option value="Lotion">Lotion</option>
                                    <option value="Krim Foam">Krim Foam</option>
                                    <option value="Krim Gel">Krim Gel</option>
                                    <option value="Gel">Gel</option>
                                    <option value="Paste">Paste</option>
                                    <option value="Clay">Clay</option>
                                    <option value="Oil">Oil</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Fungsi <span class="text-danger">*</span></label>
                                <select name="function_ids[]" class="form-control select2" multiple required>
                                    @foreach($functions as $function)
                                        <option value="{{ $function->id }}">{{ $function->function_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Security Statement</label>
                                <textarea name="security_statement" class="form-control" rows="3" placeholder="Pernyataan keamanan bahan..."></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>CIR File</label>
                                <input type="file" name="cir_file" class="form-control" accept=".pdf,.doc,.docx">
                                <small class="text-muted">Format: PDF, DOC, DOCX. Maksimal 10MB</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-save"></i> Simpan
                                </button>
                                <a href="{{ route('ingredient-master.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>


@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.select2-container--default .select2-selection--single {
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    height: 34px !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px !important;
    padding-left: 12px !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}
.select2-container--default.select2-container--focus .select2-selection--single {
    border-color: #66afe9 !important;
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075), 0 0 8px rgba(102, 175, 233, .6) !important;
}
</style>

<script>
$(document).ready(function() {
    let ingredientId = null;

    $('.select2').select2({
        width: '100%'
    });

    $('#ingredient-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        
        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                var ingredientId = response.ingredient_id;
                
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(function() {
                    window.location.href = '/portal/ingredient-master/' + ingredientId;
                });
            },
            error: function(xhr) {
                var errors = xhr.responseJSON?.errors;
                var message = xhr.responseJSON?.message || 'Terjadi kesalahan';
                
                if (errors) {
                    var errorList = Object.values(errors).flat().join('\n');
                    message = errorList;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
                });
            }
        });
    });
});
</script>
@endpush