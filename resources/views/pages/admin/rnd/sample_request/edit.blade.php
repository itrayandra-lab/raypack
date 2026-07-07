@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-warning alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-exclamation-triangle"></i> Perhatian!</h4>
            <p><strong>Sebagai R&D, Anda dapat mengedit request dan mengubah status.</strong></p>
            <p>Pastikan semua informasi sudah benar sebelum mengubah status atau menyimpan perubahan.</p>
        </div>
        
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $sampleRequest->no_request }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('rnd.sample-requests.update', $sampleRequest->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <!-- Basic Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Dasar</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>No. Request</label>
                                <input type="text" class="form-control" value="{{ $sampleRequest->no_request }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control" required>
                                    <option value="new" {{ $sampleRequest->status == 'new' ? 'selected' : '' }}>Baru</option>
                                    <option value="pending" {{ $sampleRequest->status == 'pending' ? 'selected' : '' }}>Menunggu Review</option>
                                    <option value="release" {{ $sampleRequest->status == 'release' ? 'selected' : '' }}>Disetujui</option>
                                    <option value="reject" {{ $sampleRequest->status == 'reject' ? 'selected' : '' }}>Ditolak</option>
                                    <option value="cancel" {{ $sampleRequest->status == 'cancel' ? 'selected' : '' }}>Dibatalkan</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Dibuat Oleh</label>
                                <input type="text" class="form-control" value="{{ $sampleRequest->creator->name ?? '-' }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Dibuat Tanggal</label>
                                <input type="text" class="form-control" value="{{ $sampleRequest->created_at->format('d/m/Y H:i') }}" readonly>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Customer <span class="text-danger">*</span></label>
                                <select name="customer_id" class="form-control select2" required>
                                    <option value="">Pilih Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ $sampleRequest->customer_id == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->nama_customer }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Brand</label>
                                <select name="brand_id" class="form-control select2">
                                    <option value="">Pilih Brand</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}" {{ $sampleRequest->brand_id == $brand->id ? 'selected' : '' }}>
                                            {{ $brand->brand_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kategori Produk <span class="text-danger">*</span></label>
                                <select name="category_id" class="form-control select2" required>
                                    <option value="">Pilih Kategori</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ $sampleRequest->category_id == $category->id ? 'selected' : '' }}>
                                            {{ $category->category_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Produk <span class="text-danger">*</span></label>
                                <input type="text" name="product_name" class="form-control" value="{{ $sampleRequest->product_name }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Type Request <span class="text-danger">*</span></label>
                                <select name="type_request" class="form-control select2" required>
                                    <option value="">Pilih Type Request</option>
                                    @foreach(type_request_samples() as $type)
                                        <option value="{{ $type }}" {{ $sampleRequest->type_request == $type ? 'selected' : '' }}>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Mekanisme Aplikasi</label>
                                <select name="app_mech_id" class="form-control select2">
                                    <option value="">Pilih Mekanisme Aplikasi</option>
                                    @foreach($appMechs as $attr)
                                        <option value="{{ $attr->id }}" {{ $sampleRequest->app_mech_id == $attr->id ? 'selected' : '' }}>
                                            {{ $attr->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Product Details -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-cube"></i> Detail Produk</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Tujuan Produk <span class="text-danger">*</span></label>
                                <select name="product_purpose" class="form-control select2" required>
                                    <option value="">Pilih Tujuan Produk</option>
                                    @foreach(product_purposeds() as $purpose)
                                        <option value="{{ $purpose }}" {{ $sampleRequest->product_purpose == $purpose ? 'selected' : '' }}>{{ $purpose }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Target Price (HPP per unit)</label>
                                <input type="number" name="target_price" class="form-control" value="{{ $sampleRequest->target_price }}" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Launching Schedule</label>
                                <input type="date" name="launching_schedule" class="form-control" value="{{ $sampleRequest->launching_schedule ? $sampleRequest->launching_schedule->format('Y-m-d') : '' }}">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Distribution Channel</label>
                                <input type="text" name="distribution_channel" class="form-control" value="{{ $sampleRequest->distribution_channel }}" placeholder="Contoh: BPOM, Klinik, Online, MLM, dll">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Skin Type</label>
                                <select name="skin_type" class="form-control">
                                    <option value="">Pilih Skin Type</option>
                                    @foreach(skin_types() as $skinType)
                                        <option value="{{ $skinType }}" {{ $sampleRequest->skin_type == $skinType ? 'selected' : '' }}>{{ $skinType }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Product Application</label>
                                <input type="text" name="product_application" class="form-control" value="{{ $sampleRequest->product_application }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Benchmark</label>
                                <input type="text" name="benchmark" class="form-control" value="{{ $sampleRequest->benchmark }}" placeholder="Produk referensi kompetitor">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Product Specifications -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-flask"></i> Spesifikasi Produk</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Color</label>
                                <input type="text" name="color" class="form-control" value="{{ $sampleRequest->color }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Fragrance</label>
                                <input type="text" name="fragrance" class="form-control" value="{{ $sampleRequest->fragrance }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Formulasi/Sediaan</label>
                                <select name="formulation" class="form-control select2">
                                    <option value="">Pilih Formulasi</option>
                                    @foreach(form_types() as $formType)
                                        <option value="{{ $formType }}" {{ $sampleRequest->formulation == $formType ? 'selected' : '' }}>{{ $formType }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Netto Value</label>
                                <input type="number" name="netto_value" class="form-control" value="{{ $sampleRequest->netto_value }}" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Satuan (UOM)</label>
                                <select name="netto_uom_id" class="form-control select2">
                                    <option value="">Pilih Satuan</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}" {{ $sampleRequest->netto_uom_id == $uom->id ? 'selected' : '' }}>{{ $uom->symbol }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Active Ingredients (Bahan Aktif)</label>
                                <textarea name="active_ingredients" class="form-control" rows="2">{{ $sampleRequest->active_ingredients }}</textarea>
                                <small class="text-muted">Gunakan koma (,) untuk memisahkan multiple bahan aktif</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Packaging -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-archive"></i> Kemasan</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Primary Packaging</label>
                                <select name="primary_pkg_ids[]" class="form-control select2" multiple>
                                    @foreach($primaryPackaging as $packaging)
                                        @php
                                            $selectedPrimary = $sampleRequest->primary_pkg_id ? explode(',', $sampleRequest->primary_pkg_id) : [];
                                        @endphp
                                        <option value="{{ $packaging->id }}" {{ in_array($packaging->id, $selectedPrimary) ? 'selected' : '' }}>
                                            {{ $packaging->package_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">
                                    Pilih satu atau lebih primary packaging. 
                                    <a href="javascript:void(0)" class="text-primary" data-toggle="modal" data-target="#createPackagingModal" data-type="Primary Master">
                                        Belum ada data?
                                    </a>
                                </small>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Finishing & Aksesori</label>
                                <div class="row">
                                    @foreach($finishingAccessories->chunk(ceil($finishingAccessories->count() / 4)) as $chunk)
                                        <div class="col-md-3">
                                            @foreach($chunk as $item)
                                                <div class="checkbox checkbox-primary">
                                                    <input id="finishing_{{ $item->id }}" name="secondary_pkg_ids[]" type="checkbox" value="{{ $item->id }}" 
                                                        {{ in_array($item->id, old('secondary_pkg_ids', $sampleRequest->secondary_packaging_array)) ? 'checked' : '' }}>
                                                    <label for="finishing_{{ $item->id }}">
                                                        {{ $item->package_name }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                                <small class="text-muted">
                                    Pilih satu atau lebih finishing & aksesori. 
                                    <a href="javascript:void(0)" class="text-primary" data-toggle="modal" data-target="#createPackagingModal" data-type="Packaging Features">
                                        Belum ada data?
                                    </a>
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Additional Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-file-text"></i> Informasi Tambahan</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Klaim Produk</label>
                                <textarea name="claim" class="form-control" rows="3">{{ $sampleRequest->claim }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Cara Pemakaian</label>
                                <textarea name="how_to_use" class="form-control" rows="3">{{ $sampleRequest->how_to_use }}</textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Notes -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-comments"></i> Catatan</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan Marketing</label>
                                <textarea name="note_marketing" class="form-control" rows="3">{{ $sampleRequest->note_marketing }}</textarea>
                                <small class="text-muted">Catatan dari tim Marketing</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan R&D</label>
                                <textarea name="note_rnd" class="form-control" rows="3">{{ $sampleRequest->note_rnd }}</textarea>
                                <small class="text-muted">Feedback, saran, atau alasan approve/reject</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <a href="{{ route('rnd.sample-requests.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-warning">
                                    <i class="fa fa-save"></i> Update Sample Request
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Create Packaging -->
<div class="modal fade" id="createPackagingModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="createPackagingForm">
                @csrf
                <div class="modal-header">
                    <h4 class="modal-title">Tambah Packaging Baru</h4>
                    <button type="button" class="close" data-dismiss="modal">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="packaging_type" name="type" value="Primary Master">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <div class="form-group">
                                        <label>Package Name / Nama Kemasan <span class="text-danger">*</span></label>
                                        <input type="text" name="package_name" class="form-control" placeholder="Contoh: Bottle Amber, Ivory Box Glossy" required>
                                        <small class="text-muted">Masukkan nama kemasan yang jelas dan deskriptif</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Material / Bahan <span class="text-danger">*</span></label>
                                        <select name="material_id" class="form-control select2-modal" required>
                                            <option value="">Pilih Material</option>
                                            @foreach($materials as $material)
                                                <option value="{{ $material->id }}">{{ $material->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Type / Tipe Kemasan <span class="text-danger">*</span></label>
                                        <select name="type" class="form-control select2-modal" required disabled>
                                            <option value="">Pilih Tipe</option>
                                            <option value="Primary Master">Primary Master (Kemasan Utama)</option>
                                            <option value="Secondary Master">Secondary Master (Kemasan Pelindung)</option>
                                        </select>
                                        <small class="text-muted">Primary: langsung bersentuhan dengan produk | Secondary: kemasan pelindung</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <div class="form-group">
                                        <label>Capacity Value / Nilai Kapasitas</label>
                                        <input type="number" name="capacity_value" class="form-control" step="0.01" min="0" placeholder="Contoh: 20, 50, 100">
                                        <small class="text-muted">Masukkan nilai numerik kapasitas (opsional)</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>UOM / Satuan</label>
                                        <select name="uom_id" class="form-control select2-modal">
                                            <option value="">Pilih Satuan</option>
                                            @foreach($uoms as $uom)
                                                <option value="{{ $uom->id }}">{{ $uom->name }} ({{ $uom->symbol }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Legacy Capacity / Kapasitas Lama</label>
                                        <input type="text" name="capacity" class="form-control" placeholder="Contoh: 20ml, 50g (opsional)">
                                        <small class="text-muted">Untuk data lama yang belum terpisah (opsional)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan Data
                    </button>
                </div>
            </form>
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
    min-height: 34px !important;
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
    outline: 0 !important;
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075), 0 0 8px rgba(102, 175, 233, .6) !important;
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });
    
    $('select[multiple]').select2({
        width: '100%',
        placeholder: 'Pilih satu atau lebih...',
        allowClear: true
    });
    
    $('[data-target="#createPackagingModal"]').on('click', function() {
        const type = $(this).data('type');
        $('#packaging_type').val(type);
        $('.modal-title').text('Tambah ' + type + ' Packaging Baru');
        $('#createPackagingForm')[0].reset();
        $('#packaging_type').val(type);
        
        $('select[name="type"]').val(type).trigger('change');
        
        setTimeout(function() {
            $('.select2-modal').select2({
                width: '100%',
                dropdownParent: $('#createPackagingModal')
            });
        }, 100);
    });
    
    $('#createPackagingModal').on('hidden.bs.modal', function() {
        $('.select2-modal').select2('destroy');
    });
    
    $('#createPackagingForm').on('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        
        $.ajax({
            url: "{{ route('rnd.sample-requests.create-packaging') }}",
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                if (response.success) {
                    const packaging = response.packaging;
                    const type = packaging.type;
                    
                    const selectElement = type === 'Primary Master' ? 
                        $('select[name="primary_pkg_ids[]"]') : 
                        $('select[name="secondary_pkg_ids[]"]');
                    
                    const newOption = new Option(packaging.package_name, packaging.id, true, true);
                    selectElement.append(newOption).trigger('change');
                    
                    $('#createPackagingModal').modal('hide');
                    $('#createPackagingForm')[0].reset();
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Terjadi kesalahan'
                    });
                }
            },
            error: function(xhr) {
                let errorMessage = 'Terjadi kesalahan sistem';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = xhr.responseJSON.errors;
                    errorMessage = Object.values(errors).flat().join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    html: errorMessage
                });
            },
            complete: function() {
                submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });
});
</script>
@endpush