@extends('layouts.admin.app')
@section('title', 'Edit ' . $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-info-circle"></i> Edit Bahan Teknis Supplier</h4>
            <p>Form ini digunakan untuk mengubah data teknis bahan dari supplier tertentu.</p>
        </div>

        <div class="panel panel-default">
            <div class="panel-body" style="padding: 30px;">
                <form action="{{ route('ingredients-technical.update', $ingredient->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="form-section">
                        <h4 class="section-title"><i class="fa fa-flask"></i> Informasi Bahan</h4>
                        <hr class="section-divider">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Master Bahan Global <span class="text-danger">*</span></label>
                                    <select name="ingredient_master_id" class="form-control select2" required>
                                        <option value="">Pilih Master Bahan</option>
                                        @foreach($ingredientMasters as $master)
                                            <option value="{{ $master->id }}" {{ old('ingredient_master_id', $ingredient->ingredient_master_id) == $master->id ? 'selected' : '' }}>
                                                {{ $master->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('ingredient_master_id')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Ingredient Name / Nama Bahan <span class="text-danger">*</span></label>
                                    <input type="text" name="ingredient_name" class="form-control" placeholder="Pilih Master Bahan terlebih dahulu" value="{{ old('ingredient_name', $ingredient->ingredient_name) }}" required>
                                    @error('ingredient_name')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>CAS Number / Nomor CAS</label>
                                    <input type="text" name="cas_number" id="cas_number" class="form-control auto-field" placeholder="Dari master bahan global" value="{{ old('cas_number', $ingredient->ingredientMaster->cas_number ?? '') }}" readonly>
                                    <small class="text-muted"><i class="fa fa-magic"></i> Otomatis dari master bahan global</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Dosage Form / Bentuk Sediaan</label>
                                    <input type="text" name="dosage_form" id="dosage_form" class="form-control auto-field" placeholder="Dari master bahan global" value="{{ old('dosage_form', $ingredient->ingredientMaster->dosage_form ?? '') }}" readonly>
                                    <small class="text-muted"><i class="fa fa-magic"></i> Otomatis dari master bahan global</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Tipe Stok</label>
                                    <select name="type_stock" class="form-control">
                                        <option value="">-- Pilih Tipe Stok --</option>
                                        <option value="gudang" {{ old('type_stock', $ingredient->type_stock) == 'gudang' ? 'selected' : '' }}>Gudang</option>
                                        <option value="sample" {{ old('type_stock', $ingredient->type_stock) == 'sample' ? 'selected' : '' }}>Sample</option>
                                    </select>
                                    @error('type_stock')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="">-- Pilih Status --</option>
                                        <option value="Available" {{ old('status', $ingredient->status ?? 'Available') == 'Available' ? 'selected' : '' }}>Tersedia</option>
                                        <option value="Depleted" {{ old('status', $ingredient->status) == 'Depleted' ? 'selected' : '' }}>Habis</option>
                                        <option value="Discontinued" {{ old('status', $ingredient->status) == 'Discontinued' ? 'selected' : '' }}>Tidak Dipakai</option>
                                    </select>
                                    @error('status')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="checkbox checkbox-primary">
                                        <input type="checkbox" id="is_unlimited" name="is_unlimited" value="1" {{ old('is_unlimited', $ingredient->is_unlimited) ? 'checked' : '' }}>
                                        <label for="is_unlimited">
                                            <i class="fa fa-infinity" style="color:#5bc0de;"></i> <strong>Unlimited (Stok otomatis)</strong>
                                        </label>
                                    </div>
                                    <small class="text-muted"><i class="fa fa-info-circle"></i> Stok akan dibuat otomatis saat booking jika kurang</small>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>NOI / NO</label>
                                    <input type="text" name="noi" class="form-control" placeholder="Nomor / NO" value="{{ old('noi', $ingredient->noi) }}">
                                    @error('noi')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fa fa-truck"></i> Informasi Supplier</h4>
                        <hr class="section-divider">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Supplier / Pemasok <span class="text-danger">*</span></label>
                                    <select name="supplier_id" class="form-control select2" required>
                                        <option value="">Pilih Supplier</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}" {{ old('supplier_id', $ingredient->supplier_id) == $supplier->id ? 'selected' : '' }}>
                                                {{ $supplier->getFullNameAttribute() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('supplier_id')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Producer Country / Negara Produsen</label>
                                    <select name="producer_country" class="form-control select2">
                                        <option value="">Pilih Negara</option>
                                        @foreach(\App\Models\IngredientsTechnical::getAsianCountries() as $key => $country)
                                            <option value="{{ $key }}" {{ old('producer_country', $ingredient->producer_country) == $key ? 'selected' : '' }}>
                                                {{ $country }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('producer_country')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Manufacturer / Produsen</label>
                                    <input type="text" name="manufacturer" class="form-control" placeholder="Nama produsen/manufacturer bahan" value="{{ old('manufacturer', $ingredient->manufacturer) }}">
                                    @error('manufacturer')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fa fa-eye"></i> Karakteristik Fisik</h4>
                        <hr class="section-divider">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Appearance / Penampilan</label>
                                    <input type="text" name="appearance" class="form-control" placeholder="e.g., Clear Liquid, White Powder" value="{{ old('appearance', $ingredient->appearance) }}">
                                    @error('appearance')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Odor / Bau</label>
                                    <input type="text" name="odor" class="form-control" placeholder="Deskripsi aroma bahan" value="{{ old('odor', $ingredient->odor) }}">
                                    @error('odor')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>pH Range / Rentang pH</label>
                                    <input type="text" name="ph_range" class="form-control" placeholder="e.g., 5.5-7.0" value="{{ old('ph_range', $ingredient->ph_range) }}">
                                    @error('ph_range')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Shelf Life / Masa Simpan (Bulan)</label>
                                    <input type="number" name="shelf_life_months" class="form-control" placeholder="Masa simpan dalam bulan" min="1" value="{{ old('shelf_life_months', $ingredient->shelf_life_months) }}">
                                    @error('shelf_life_months')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fa fa-certificate"></i> Sertifikasi & Legalitas</h4>
                        <hr class="section-divider">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Halal Status / Status Halal <span class="text-danger">*</span></label>
                                    <select name="halal_status" class="form-control select2" required>
                                        <option value="Belum" {{ old('halal_status', $ingredient->halal_status) == 'Belum' ? 'selected' : '' }}>Belum</option>
                                        <option value="Halal" {{ old('halal_status', $ingredient->halal_status) == 'Halal' ? 'selected' : '' }}>Halal</option>
                                    </select>
                                    @error('halal_status')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Halal Certification Body / Lembaga Sertifikasi Halal</label>
                                    <input type="text" name="halal_certification_body" class="form-control" placeholder="Nama lembaga sertifikasi halal" value="{{ old('halal_certification_body', $ingredient->halal_certification_body) }}">
                                    @error('halal_certification_body')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Halal Certificate Number / Nomor Sertifikat Halal</label>
                                    <input type="text" name="halal_certificate_number" class="form-control" placeholder="Nomor sertifikat halal" value="{{ old('halal_certificate_number', $ingredient->halal_certificate_number) }}">
                                    @error('halal_certificate_number')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Halal Certificate Start Date / Tanggal Terbit Sertifikat</label>
                                    <input type="date" name="halal_certificate_start_date" class="form-control" value="{{ old('halal_certificate_start_date', $ingredient->halal_certificate_start_date ? $ingredient->halal_certificate_start_date->format('Y-m-d') : '') }}">
                                    @error('halal_certificate_start_date')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Halal Certificate Expired Date / Tanggal Kedaluwarsa Sertifikat</label>
                                    <input type="date" name="halal_certificate_expired_date" class="form-control" value="{{ old('halal_certificate_expired_date', $ingredient->halal_certificate_expired_date ? $ingredient->halal_certificate_expired_date->format('Y-m-d') : '') }}">
                                    @error('halal_certificate_expired_date')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Halal Certificate File / File Sertifikat Halal</label>
                                    @if($ingredient->halal_certificate_file_path)
                                        <div class="mb-2" style="margin-bottom:6px;">
                                            <small class="text-info">
                                                <i class="fa fa-paperclip"></i>
                                                <a href="{{ asset('storage/' . $ingredient->halal_certificate_file_path) }}" target="_blank">
                                                    {{ basename($ingredient->halal_certificate_file_path) }}
                                                </a>
                                            </small>
                                        </div>
                                    @endif
                                    <div class="file-upload-wrapper">
                                        <input type="file" name="halal_certificate_file" class="form-control file-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                        <small class="text-muted"><i class="fa fa-upload"></i> Upload file sertifikat halal baru (PDF, DOC, DOCX, JPG, PNG) - kosongkan jika tidak ingin mengubah</small>
                                    </div>
                                    @error('halal_certificate_file')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fa fa-file-pdf-o"></i> Dokumentasi Teknis</h4>
                        <hr class="section-divider">

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>MSDS File / File MSDS</label>
                                    @if($ingredient->msds_file_path)
                                        <div class="mb-2" style="margin-bottom:6px;">
                                            <small class="text-info">
                                                <i class="fa fa-paperclip"></i>
                                                <a href="{{ asset('storage/' . $ingredient->msds_file_path) }}" target="_blank">
                                                    {{ basename($ingredient->msds_file_path) }}
                                                </a>
                                            </small>
                                        </div>
                                    @endif
                                    <div class="file-upload-wrapper">
                                        <input type="file" name="msds_file" class="form-control file-input" accept=".pdf,.doc,.docx">
                                        <small class="text-muted"><i class="fa fa-upload"></i> Upload file MSDS baru (PDF, DOC, DOCX) - kosongkan jika tidak ingin mengubah</small>
                                    </div>
                                    @error('msds_file')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>COA Sample File / File Contoh COA</label>
                                    @if($ingredient->coa_sample_path)
                                        <div class="mb-2" style="margin-bottom:6px;">
                                            <small class="text-info">
                                                <i class="fa fa-paperclip"></i>
                                                <a href="{{ asset('storage/' . $ingredient->coa_sample_path) }}" target="_blank">
                                                    {{ basename($ingredient->coa_sample_path) }}
                                                </a>
                                            </small>
                                        </div>
                                    @endif
                                    <div class="file-upload-wrapper">
                                        <input type="file" name="coa_file" class="form-control file-input" accept=".pdf,.doc,.docx">
                                        <small class="text-muted"><i class="fa fa-upload"></i> Upload contoh file COA baru (PDF, DOC, DOCX) - kosongkan jika tidak ingin mengubah</small>
                                    </div>
                                    @error('coa_file')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Specification File / File Spesifikasi</label>
                                    @if($ingredient->specification_file_path)
                                        <div class="mb-2" style="margin-bottom:6px;">
                                            <small class="text-info">
                                                <i class="fa fa-paperclip"></i>
                                                <a href="{{ asset('storage/' . $ingredient->specification_file_path) }}" target="_blank">
                                                    {{ basename($ingredient->specification_file_path) }}
                                                </a>
                                            </small>
                                        </div>
                                    @endif
                                    <div class="file-upload-wrapper">
                                        <input type="file" name="specification_file" class="form-control file-input" accept=".pdf,.doc,.docx">
                                        <small class="text-muted"><i class="fa fa-upload"></i> Upload file spesifikasi baru (PDF, DOC, DOCX) - kosongkan jika tidak ingin mengubah</small>
                                    </div>
                                    @error('specification_file')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fa fa-sticky-note-o"></i> Catatan Tambahan</h4>
                        <hr class="section-divider">

                        <div class="form-group">
                            <label>Technical Note / Catatan Teknis</label>
                            <textarea name="technical_note" class="form-control" rows="4" placeholder="Catatan khusus R&D (cara penyimpanan, sensitivitas cahaya, dll)">{{ old('technical_note', $ingredient->technical_note) }}</textarea>
                            @error('technical_note')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('ingredients-technical.index') }}" class="btn btn-default btn-lg">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary btn-lg" id="submit-btn">
                            <i class="fa fa-save"></i> Update Data
                        </button>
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
/* Form Sections */
.form-section {
    margin-bottom: 35px;
}

.section-title {
    color: #2c3e50;
    font-weight: 600;
    margin-bottom: 15px;
    font-size: 16px;
}

.section-divider {
    border: 0;
    height: 2px;
    background: linear-gradient(to right, #3498db, transparent);
    margin-bottom: 25px;
}

/* Auto-filled fields */
.auto-field {
    background-color: #f8f9fa !important;
    border-left: 4px solid #17a2b8 !important;
}

/* Field updated animation */
.field-updated {
    background-color: #d4edda !important;
    border-color: #28a745 !important;
    transition: all 0.3s ease;
}

/* Select2 Styling */
.select2-container--default .select2-selection--single {
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    height: 38px !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 36px !important;
    padding-left: 12px !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px !important;
}

.select2-container--default.select2-container--focus .select2-selection--single {
    border-color: #66afe9 !important;
    outline: 0 !important;
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075), 0 0 8px rgba(102, 175, 233, .6) !important;
}

/* File Upload Styling */
.file-upload-wrapper {
    position: relative;
}

.file-input {
    padding: 8px 12px;
    border: 2px dashed #ddd;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.file-input:hover {
    border-color: #3498db;
    background-color: #f8f9fa;
}

/* Form Actions */
.form-actions {
    margin-top: 40px;
    padding-top: 25px;
    border-top: 2px solid #ecf0f1;
    text-align: right;
}

.form-actions .btn {
    margin-left: 10px;
    padding: 10px 25px;
}

/* Panel Styling */
.panel-default {
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-radius: 8px;
}

.panel-body {
    background: #fff;
    border-radius: 8px;
}

/* Form Groups */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 8px;
}

.form-control {
    border-radius: 4px;
    border: 1px solid #ddd;
    padding: 10px 12px;
    font-size: 14px;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #3498db;
    box-shadow: 0 0 8px rgba(52, 152, 219, 0.3);
}

/* Text Muted */
.text-muted {
    font-size: 12px;
    color: #7f8c8d !important;
}

.text-muted i {
    margin-right: 5px;
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });

    // Handle ingredient master selection
    $('select[name="ingredient_master_id"]').on('change', function() {
        var masterId = $(this).val();
        var selectedText = $(this).find('option:selected').text().trim();

        if (masterId) {
            $('input[name="ingredient_name"]').val(selectedText);

            $.ajax({
                url: '/portal/ingredient-master/' + masterId,
                method: 'GET',
                success: function(data) {
                    $('#cas_number').val(data.cas_number || '');
                    $('#dosage_form').val(data.dosage_form || '');

                    $('.auto-field').addClass('field-updated');
                    $('input[name="ingredient_name"]').addClass('field-updated');
                    setTimeout(function() {
                        $('.auto-field').removeClass('field-updated');
                        $('input[name="ingredient_name"]').removeClass('field-updated');
                    }, 1000);
                },
                error: function(xhr) {
                    console.log('Error fetching ingredient master data:', xhr);
                }
            });
        } else {
            $('input[name="ingredient_name"]').val('');
            $('#cas_number').val('');
            $('#dosage_form').val('');
        }
    });

    // AJAX submit with loading button
    $('form').on('submit', function(e) {
        e.preventDefault();

        const btn = $('#submit-btn');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        const formData = new FormData(this);
        formData.append('_method', 'PUT');

        $.ajax({
            url: this.action,
            method: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(res) {
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function() {
                        window.location.href = res.redirect;
                    });
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(originalHtml);

                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                    const errors = xhr.responseJSON.errors;
                    let html = '<ul style="text-align:left;">';
                    Object.values(errors).forEach(function(msgs) {
                        msgs.forEach(function(msg) { html += '<li>' + msg + '</li>'; });
                    });
                    html += '</ul>';
                    Swal.fire({ icon: 'error', title: 'Validasi Gagal', html: html });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan, silakan coba lagi.'
                    });
                }
            }
        });
    });
});
</script>
@endpush
