@extends('layouts.admin.app')
@section('title', 'Edit ' . $page . ': ' . $rawMaterial->name)

@push('styles')
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
@endpush

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Edit {{ $page }}: {{ $rawMaterial->name }}</h3>
                </div>
                <div class="panel-body">
                    
                    <form action="{{ route('material.update', $rawMaterial->id) }}" method="POST" enctype="multipart/form-data" id="edit-material-form">
                        @csrf
                        @method('PUT')
                        
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <strong>Whoops!</strong> Ada beberapa masalah dengan inputan Anda.<br><br>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Nama <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" placeholder="Masukkan nama bahan baku" value="{{ old('name', $rawMaterial->name) }}" required>
                                </div>

                                <div class="form-group">
                                    <label>Kode <span class="text-danger">*</span></label>
                                    <input type="text" name="code" class="form-control" placeholder="Contoh: MAT-001" value="{{ old('code', $rawMaterial->code) }}" required>
                                </div>

                                <div class="form-group">
                                    <label>Persentase Kemurnian (%) <span class="text-danger">*</span></label>
                                    <input type="number" name="percentage" min="0.01" max="100" step="0.01" class="form-control" value="{{ old('percentage', $rawMaterial->percentage) }}" required>
                                    <small class="text-muted">100 = bahan murni, kurang dari 100 = campuran</small>
                                </div>

                                <div class="form-group">
                                    <label>Fungsi Material <span class="text-danger">*</span></label>
                                    <select name="function_materials_id" class="form-control select2-basic" required data-placeholder="Pilih fungsi material">
                                        <option value=""></option>
                                        @foreach($functionMaterials as $function)
                                            <option value="{{ $function->id }}" {{ old('function_materials_id', $rawMaterial->function_materials_id) == $function->id ? 'selected' : '' }}>
                                                {{ $function->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>CAS Number</label>
                                    <input type="text" name="cas_number" class="form-control" placeholder="Masukkan CAS Number" value="{{ old('cas_number', $rawMaterial->cas_number) }}">
                                </div>

                                <div class="form-group">
                                    <label>Dosage Form/Bentuk Kesediaan</label>
                                    <select name="dosage_form" class="form-control select2-basic" data-placeholder="Pilih bentuk sediaan">
                                        <option value=""></option>
                                        @foreach (form_types() as $item)
                                            <option value="{{ $item }}" {{ old('dosage_form', $rawMaterial->dosage_form) == $item ? 'selected' : '' }}>
                                                {{ $item }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Percentage Usage</label>
                                    <input type="text" name="percentage_usage" class="form-control" placeholder="Contoh: 0.1-1.0%" value="{{ old('percentage_usage', $rawMaterial->percentage_usage) }}">
                                </div>

                                <div class="form-group">
                                    <label>Upload CES File</label>
                                    <input type="file" name="ces_file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                    <small class="text-muted">Opsional. Kosongkan jika tidak ingin mengganti. Max: 2MB</small>
                                    @if($cesFile ?? '')
                                        <p class="help-block" style="margin-top: 10px;">
                                            <strong>File saat ini:</strong> 
                                            <a href="{{ asset('storage/' . $cesFile->file_path) }}" target="_blank">{{ $cesFile->name }}</a>
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="panel-footer text-right" style="border-top: 1px solid #ddd; margin-top: 20px; padding-top: 15px;">
                            <a href="{{ route('material.index') }}" class="btn btn-default">Kembali</a>
                            <button type="submit" class="btn btn-primary" id="edit-submit-btn">
                                <i class="fa fa-save"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.select2-basic').select2({
                allowClear: true
            });

            
        });
    </script>
@endpush