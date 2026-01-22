@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $ingredient->name }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('ingredient-master.update', $ingredient->id) }}" method="POST" enctype="multipart/form-data" id="ingredient-form">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Bahan <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="{{ $ingredient->name }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>CAS Number</label>
                                <input type="text" name="cas_number" class="form-control" value="{{ $ingredient->cas_number }}">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Usage Percentage</label>
                                <input type="text" name="usage_percentage" class="form-control" value="{{ $ingredient->usage_percentage }}" placeholder="Contoh: 0.1-5%">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Dosage Form</label>
                                <select name="dosage_form" class="form-control select2">
                                    <option value="">Pilih Dosage Form</option>
                                    <option value="2 Phase" {{ $ingredient->dosage_form == '2 Phase' ? 'selected' : '' }}>2 Phase</option>
                                    <option value="Padat" {{ $ingredient->dosage_form == 'Padat' ? 'selected' : '' }}>Padat</option>
                                    <option value="Cair" {{ $ingredient->dosage_form == 'Cair' ? 'selected' : '' }}>Cair</option>
                                    <option value="Cairan Kental" {{ $ingredient->dosage_form == 'Cairan Kental' ? 'selected' : '' }}>Cairan Kental</option>
                                    <option value="Serbuk" {{ $ingredient->dosage_form == 'Serbuk' ? 'selected' : '' }}>Serbuk</option>
                                    <option value="Serbuk Compact" {{ $ingredient->dosage_form == 'Serbuk Compact' ? 'selected' : '' }}>Serbuk Compact</option>
                                    <option value="Krim" {{ $ingredient->dosage_form == 'Krim' ? 'selected' : '' }}>Krim</option>
                                    <option value="Lotion" {{ $ingredient->dosage_form == 'Lotion' ? 'selected' : '' }}>Lotion</option>
                                    <option value="Krim Foam" {{ $ingredient->dosage_form == 'Krim Foam' ? 'selected' : '' }}>Krim Foam</option>
                                    <option value="Krim Gel" {{ $ingredient->dosage_form == 'Krim Gel' ? 'selected' : '' }}>Krim Gel</option>
                                    <option value="Gel" {{ $ingredient->dosage_form == 'Gel' ? 'selected' : '' }}>Gel</option>
                                    <option value="Paste" {{ $ingredient->dosage_form == 'Paste' ? 'selected' : '' }}>Paste</option>
                                    <option value="Clay" {{ $ingredient->dosage_form == 'Clay' ? 'selected' : '' }}>Clay</option>
                                    <option value="Oil" {{ $ingredient->dosage_form == 'Oil' ? 'selected' : '' }}>Oil</option>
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
                                        <option value="{{ $function->id }}" 
                                            {{ $ingredient->functions->contains('id', $function->id) ? 'selected' : '' }}>
                                            {{ $function->function_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Security Statement</label>
                                <textarea name="security_statement" class="form-control" rows="3" placeholder="Pernyataan keamanan bahan...">{{ $ingredient->security_statement }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>CIR File</label>
                                @if($ingredient->cir_file_path)
                                    <div class="mb-2">
                                        <a href="{{ Storage::url($ingredient->cir_file_path) }}" target="_blank" class="btn btn-info btn-sm">
                                            <i class="fa fa-download"></i> Download File Saat Ini
                                        </a>
                                    </div>
                                @endif
                                <input type="file" name="cir_file" class="form-control" accept=".pdf,.doc,.docx">
                                <small class="text-muted">Format: PDF, DOC, DOCX. Maksimal 10MB. Kosongkan jika tidak ingin mengubah file.</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <button type="submit" class="btn btn-warning">
                                    <i class="fa fa-save"></i> Update
                                </button>
                                <a href="{{ route('ingredient-master.show', $ingredient->id) }}" class="btn btn-info">
                                    <i class="fa fa-eye"></i> Lihat Detail
                                </a>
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
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message,
                    timer: 2000
                }).then(() => {
                    window.location.href = "{{ route('ingredient-master.index') }}";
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