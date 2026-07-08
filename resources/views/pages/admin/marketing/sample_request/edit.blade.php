@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-warning alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-exclamation-triangle"></i> {{ __('page.sample_alert_title') }}</h4>
            <p><strong>{{ __('page.sample_alert_msg_1') }}</strong></p>
            <p>{{ __('page.sample_alert_msg_2') }} {{ __('page.sample_alert_msg_3') }}</p>
        </div>
        
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">{{ __('page.sample_title_edit') }} - {{ $sampleRequest->no_request }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('marketing.sample-requests.update', $sampleRequest->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    
                    <!-- Basic Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-info-circle"></i> {{ __('page.sample_section_basic') }}</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_request_no') }}</label>
                                <input type="text" class="form-control" value="{{ $sampleRequest->no_request }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_current_status') }}</label>
                                <select name="status" class="form-control">
                                    @if($sampleRequest->status === 'new')
                                        <option value="new" selected>New</option>
                                        <option value="cancel">Cancel</option>
                                    @elseif($sampleRequest->status === 'pending')
                                        <option value="pending" selected>Sedang Ditinjau</option>
                                        <option value="cancel">Cancel</option>
                                    @elseif($sampleRequest->status === 'cancel')
                                        <option value="cancel" selected>Cancel</option>
                                        <option value="new">New</option>
                                    @else
                                        <option value="{{ $sampleRequest->status }}" selected>{{ $sampleRequest->status }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_created_at') }}</label>
                                <input type="text" class="form-control" value="{{ $sampleRequest->created_at->format('d/m/Y H:i') }}" readonly>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_customer') }} <span class="text-danger">*</span></label>
                                <select name="customer_id" class="form-control select2" required>
                                    <option value="">{{ __('page.sample_placeholder_customer') }}</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ $sampleRequest->customer_id == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_brand') }}</label>
                                <select name="brand_id" class="form-control select2">
                                    <option value="">{{ __('page.sample_placeholder_brand') }}</option>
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
                                <label>{{ __('page.sample_label_category') }} <span class="text-danger">*</span></label>
                                <select name="category_id" class="form-control select2" required>
                                    <option value="">{{ __('page.sample_placeholder_category') }}</option>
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
                                <label>{{ __('page.sample_label_product_name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="product_name" class="form-control" value="{{ $sampleRequest->product_name }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_product_line') }} <span class="text-danger">*</span></label>
                                <select name="type_request" class="form-control select2" required>
                                    <option value="">{{ __('page.sample_placeholder_product_line') }}</option>
                                    @foreach(type_request_samples() as $type)
                                        <option value="{{ $type }}" {{ $sampleRequest->type_request == $type ? 'selected' : '' }}>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Product Details -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-cube"></i> {{ __('page.sample_section_details') }}</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_purpose') }} <span class="text-danger">*</span></label>
                                <select name="product_purpose" class="form-control select2" required>
                                    <option value="">{{ __('page.sample_placeholder_purpose') }}</option>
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
                                <label>{{ __('page.sample_label_target_price') }}</label>
                                <input type="number" name="target_price" class="form-control" value="{{ $sampleRequest->target_price }}" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_launch') }}</label>
                                <input type="date" name="launching_schedule" class="form-control" value="{{ $sampleRequest->launching_schedule ? $sampleRequest->launching_schedule->format('Y-m-d') : '' }}">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_distribution') }}</label>
                                <input type="text" name="distribution_channel" class="form-control" value="{{ $sampleRequest->distribution_channel }}" placeholder="Contoh: BPOM, Klinik, Online, MLM, dll">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_skin_type') }}</label>
                                <select name="skin_type" class="form-control">
                                    <option value="">{{ __('page.sample_placeholder_skin_type') }}</option>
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
                                <label>{{ __('page.sample_label_app_area') }}</label>
                                <input type="text" name="product_application" class="form-control" value="{{ $sampleRequest->product_application }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_benchmark') }}</label>
                                <input type="text" name="benchmark" class="form-control" value="{{ $sampleRequest->benchmark }}" placeholder="{{ __('page.sample_placeholder_benchmark') }}">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Product Specifications -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-flask"></i> {{ __('page.sample_section_specs') }}</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_color') }}</label>
                                <input type="text" name="color" class="form-control" value="{{ $sampleRequest->color }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_scent') }}</label>
                                <input type="text" name="fragrance" class="form-control" value="{{ $sampleRequest->fragrance }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_texture') }}</label>
                                <select name="formulation" class="form-control select2">
                                    <option value="">{{ __('page.sample_placeholder_texture') }}</option>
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
                                <label>{{ __('page.sample_label_netto') }}</label>
                                <input type="number" name="netto_value" class="form-control" value="{{ $sampleRequest->netto_value }}" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_unit') }}</label>
                                <select name="netto_uom_id" class="form-control select2">
                                    <option value="">{{ __('page.sample_placeholder_unit') }}</option>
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
                                <label>{{ __('page.sample_label_active_ingredients') }}</label>
                                <textarea name="active_ingredients" class="form-control" rows="2">{{ $sampleRequest->active_ingredients }}</textarea>
                                <small class="text-muted">{{ __('page.sample_note_ingredients') }}</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Packaging -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-archive"></i> {{ __('page.sample_section_packaging') }}</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_packaging') }}</label>
                                <select name="primary_pkg_ids[]" class="form-control select2" required>
                                    <option value="">{{ __('page.sample_placeholder_packaging') }}</option>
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
                                    {{ __('page.sample_note_packaging_select') }}
                                    <a href="javascript:void(0)" class="text-primary" data-toggle="modal" data-target="#createPackagingModal" data-type="Primary Master">
                                        Belum ada data?
                                    </a>
                                </small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_mechanism') }}</label>
                                <select name="app_mech_id" class="form-control select2">
                                    <option value="">{{ __('page.sample_placeholder_mechanism') }}</option>
                                    @foreach($appMechs as $attr)
                                        <option value="{{ $attr->id }}" {{ $sampleRequest->app_mech_id == $attr->id ? 'selected' : '' }}>
                                            {{ $attr->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_finishing') }}</label>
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
                                    {{ __('page.sample_note_finishing_select') }} 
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
                            <h4 class="text-primary"><i class="fa fa-file-text"></i> {{ __('page.sample_section_additional') }}</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_claims') }}</label>
                                <textarea name="claim" class="form-control" rows="3">{{ $sampleRequest->claim }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_usage') }}</label>
                                <textarea name="how_to_use" class="form-control" rows="3">{{ $sampleRequest->how_to_use }}</textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_rd_note') }}</label>
                                <textarea name="note_marketing" class="form-control" rows="3">{{ $sampleRequest->note_marketing }}</textarea>
                                <small class="text-muted">{{ __('page.sample_placeholder_rd_note') }}</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Color Reference File -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-file-image-o"></i> Color Reference</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Color Reference File</label>
                                
                                @if($sampleRequest->color_reference_file)
                                    <div style="background: #f9f9f9; border: 1px solid #ddd; padding: 15px; border-radius: 4px; margin-bottom: 10px;">
                                        <strong>Current File:</strong>
                                        @php
                                            $fileExtension = strtolower(pathinfo($sampleRequest->color_reference_file, PATHINFO_EXTENSION));
                                            $isImage = in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                        @endphp
                                        
                                        @if($isImage)
                                            <div class="text-center" style="margin-top: 10px;">
                                                <img src="{{ asset('storage/' . $sampleRequest->color_reference_file) }}" 
                                                     alt="Color Reference" 
                                                     class="img-responsive" 
                                                     style="max-width: 300px; max-height: 300px; border: 1px solid #ddd; border-radius: 4px;">
                                            </div>
                                        @else
                                            <div class="text-center" style="margin-top: 10px;">
                                                <i class="fa fa-file-pdf-o fa-3x text-danger"></i>
                                                <p style="margin-top: 5px;">
                                                    <strong>{{ basename($sampleRequest->color_reference_file) }}</strong>
                                                </p>
                                            </div>
                                        @endif
                                        
                                        <div class="text-center" style="margin-top: 10px;">
                                            <a href="{{ asset('storage/' . $sampleRequest->color_reference_file) }}" 
                                               target="_blank" 
                                               class="btn btn-sm btn-info">
                                                <i class="fa fa-download"></i> Download Current File
                                            </a>
                                        </div>
                                    </div>
                                @endif
                                
                                <input type="file" name="color_reference_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                                <small class="text-muted">
                                    Upload new color reference file (JPG, JPEG, PNG, PDF - Max 5MB)
                                    @if($sampleRequest->color_reference_file)
                                        <br><span class="text-warning">Uploading a new file will replace the existing one</span>
                                    @endif
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <a href="{{ route('marketing.sample-requests.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> {{ __('page.sample_btn_back') }}
                                </a>
                                <button type="submit" class="btn btn-warning">
                                    <i class="fa fa-save"></i> {{ __('page.sample_btn_update') }}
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
                                            <option value="Packaging Features">Packaging Features (Finishing & Aksesori)</option>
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

.select2-results__options {
    max-height: 200px !important;
    overflow-y: auto !important;
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });
    
    $('select[multiple]').select2({
        width: '100%',
        placeholder: '{{ __('page.sample_placeholder_packaging') }}',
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
            url: "{{ route('marketing.sample-requests.store-packaging') }}",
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