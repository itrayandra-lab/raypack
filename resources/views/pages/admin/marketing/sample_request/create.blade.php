@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-lightbulb-o"></i> {{ __('page.sample_tips_title') }}</h4>
            <ul class="mb-0">
                <li>{{ __('page.sample_tip_1') }}</li>
                <li>{{ __('page.sample_tip_2') }}</li>
                <li>{{ __('page.sample_tip_3') }}</li>
                <li>{{ __('page.sample_tip_4') }}</li>
            </ul>
        </div>
        
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">{{ __('page.sample_title_create') }}</h3>
            </div>
            <div class="panel-body">
                <form id="sampleRequestCreateForm" action="{{ route('marketing.sample-requests.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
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
                                <label>{{ __('page.sample_label_customer') }} <span class="text-danger">*</span></label>
                                <select name="customer_id" class="form-control select2" required>
                                    <option value="">{{ __('page.sample_placeholder_customer') }}</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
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
                                        <option value="{{ $brand->id }}" {{ old('brand_id') == $brand->id ? 'selected' : '' }}>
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
                                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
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
                                <input type="text" name="product_name" class="form-control" value="{{ old('product_name') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_product_line') }} <span class="text-danger">*</span></label>
                                <select name="type_request" class="form-control select2" required>
                                    <option value="">{{ __('page.sample_placeholder_product_line') }}</option>
                                    @foreach(type_request_samples() as $type)
                                        <option value="{{ $type }}" {{ old('type_request') == $type ? 'selected' : '' }}>{{ $type }}</option>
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
                                        <option value="{{ $purpose }}" {{ old('product_purpose') == $purpose ? 'selected' : '' }}>{{ $purpose }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_target_price') }}</label>
                                <input type="text" name="target_price" class="form-control" value="{{ old('target_price') }}" placeholder="{{ __('page.sample_placeholder_price') }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_launch') }}</label>
                                <input type="date" name="launching_schedule" class="form-control" value="{{ old('launching_schedule') }}">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_distribution') }}</label>
                                <select name="distribution_channel" class="form-control select2">
                                    <option value="">{{ __('page.sample_placeholder_distribution') }}</option>
                                    <option value="Online" {{ old('distribution_channel') == 'Online' ? 'selected' : '' }}>Online</option>
                                    <option value="Offline" {{ old('distribution_channel') == 'Offline' ? 'selected' : '' }}>Offline</option>
                                    <option value="Online & Offline" {{ old('distribution_channel') == 'Online & Offline' ? 'selected' : '' }}>Online & Offline</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_skin_type') }}</label>
                                <select name="skin_type" class="form-control">
                                    <option value="">{{ __('page.sample_placeholder_skin_type') }}</option>
                                    @foreach(skin_types() as $skinType)
                                        <option value="{{ $skinType }}" {{ old('skin_type') == $skinType ? 'selected' : '' }}>{{ $skinType }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_app_area') }}</label>
                                <input type="text" name="product_application" class="form-control" value="{{ old('product_application') }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_benchmark') }}</label>
                                <input type="text" name="benchmark" class="form-control" value="{{ old('benchmark') }}" placeholder="{{ __('page.sample_placeholder_benchmark') }}">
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
                                <input type="text" name="color" class="form-control" value="{{ old('color') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_scent') }}</label>
                                <input type="text" name="fragrance" class="form-control" value="{{ old('fragrance') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_texture') }}</label>
                                <select name="formulation" class="form-control select2">
                                    <option value="">{{ __('page.sample_placeholder_texture') }}</option>
                                    @foreach(form_types() as $formType)
                                        <option value="{{ $formType }}" {{ old('formulation') == $formType ? 'selected' : '' }}>{{ $formType }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_netto') }}</label>
                                <input type="text" name="netto_value" id="netto_value" class="form-control" value="{{ old('netto_value') }}" placeholder="{{ __('page.sample_placeholder_netto') }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_unit') }}</label>
                                <select name="netto_uom_id" class="form-control select2">
                                    <option value="">{{ __('page.sample_placeholder_unit') }}</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}" {{ old('netto_uom_id') == $uom->id ? 'selected' : '' }}>{{ $uom->symbol }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_active_ingredients') }}</label>
                                <textarea name="active_ingredients" class="form-control" rows="2">{{ old('active_ingredients') }}</textarea>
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
                                        <option value="{{ $packaging->id }}" {{ in_array($packaging->id, old('primary_pkg_ids', [])) ? 'selected' : '' }}>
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
                                        <option value="{{ $attr->id }}" {{ old('app_mech_id') == $attr->id ? 'selected' : '' }}>{{ $attr->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_finishing') }}</label>
                                <div class="row">
                                    @foreach($finishingAccessories->chunk(ceil($finishingAccessories->count() / 4)) as $chunk)
                                        <div class="col-md-3">
                                            @foreach($chunk as $item)
                                                <div class="checkbox checkbox-primary">
                                                    <input id="finishing_{{ $item->id }}" name="secondary_pkg_ids[]" type="checkbox" value="{{ $item->id }}" {{ in_array($item->id, old('secondary_pkg_ids', [])) ? 'checked' : '' }}>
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
                                <textarea name="claim" class="form-control" rows="3">{{ old('claim') }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_usage') }}</label>
                                <textarea name="how_to_use" class="form-control" rows="3">{{ old('how_to_use') }}</textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>{{ __('page.sample_label_rd_note') }}</label>
                                <textarea name="note_marketing" class="form-control" rows="3">{{ old('note_marketing') }}</textarea>
                                <small class="text-muted">{{ __('page.sample_placeholder_rd_note') }}</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Referensi Warna (Color Reference)</label>
                                <input type="file" name="color_reference_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                                <small class="text-muted">Upload file gambar atau PDF sebagai referensi warna produk. Max: 5MB. Format: JPG, PNG, PDF</small>
                                @error('color_reference_file')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <a href="{{ route('marketing.sample-requests.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> {{ __('page.sample_btn_back') }}
                                </a>
                                <button type="submit" id="sampleRequestSubmitBtn" class="btn btn-success" data-loading-text="<i class='fa fa-spinner fa-spin'></i> Menyimpan...">
                                    <i class="fa fa-save"></i> {{ __('page.sample_btn_submit') }}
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
                                        <select name="type" id="packaging_type_select" class="form-control select2-modal" required disabled>
                                            <option value="">Pilih Tipe</option>
                                            <option value="Primary Master">Primary Master (Kemasan Utama)</option>
                                            <option value="Secondary Master">Secondary Master (Kemasan Pelindung)</option>
                                            <option value="Packaging Features">Packaging Features (Finishing & Aksesori)</option>
                                        </select>
                                        <small class="text-muted">Primary: langsung bersentuhan dengan produk | Secondary: kemasan pelindung | Packaging Features: finishing & aksesori</small>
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
    
    // Number formatting for Rupiah (target_price)
    $('input[name="target_price"]').on('input', function() {
        let value = $(this).val().replace(/\D/g, '');
        if (value) {
            $(this).val(parseInt(value).toLocaleString('id-ID'));
        }
    });
    
    // Number formatting for Netto
    $('#netto_value').on('input', function() {
        let value = $(this).val().replace(/\D/g, '');
        if (value) {
            $(this).val(parseInt(value).toLocaleString('id-ID'));
        }
    });
    
    // Proper case formatting (ucwords) - on blur
    $('input[name="product_name"], input[name="color"], input[name="fragrance"], textarea[name="active_ingredients"]').on('blur', function() {
        let value = $(this).val();
        if (value) {
            $(this).val(value.toLowerCase().replace(/\b\w/g, l => l.toUpperCase()));
        }
    });
    
    // Capitalize (ucfirst) formatting - on blur
    $('input[name="product_application"], input[name="benchmark"], textarea[name="claim"], textarea[name="how_to_use"], textarea[name="note_marketing"]').on('blur', function() {
        let value = $(this).val();
        if (value) {
            $(this).val(value.charAt(0).toUpperCase() + value.slice(1).toLowerCase());
        }
    });
    
    // Remove formatting before form submit to store raw numbers
    $('form').on('submit', function() {
        $('input[name="target_price"]').val(function() {
            return $(this).val().replace(/\./g, '');
        });
        $('#netto_value').val(function() {
            return $(this).val().replace(/\./g, '');
        });
    });

    // Submit sample request via AJAX + cegah double click
    let isSubmittingSampleRequest = false;

    $('#sampleRequestCreateForm').on('submit', function(e) {
        e.preventDefault();

        if (isSubmittingSampleRequest) {
            return false;
        }

        const form = this;
        const submitBtn = $('#sampleRequestSubmitBtn');
        const originalBtnHtml = submitBtn.html();
        const loadingStartedAt = Date.now();
        const minimumLoadingMs = 500;

        const restoreButton = function() {
            isSubmittingSampleRequest = false;
            submitBtn.prop('disabled', false)
                .removeAttr('aria-busy')
                .html(originalBtnHtml);
        };

        const afterMinimumLoading = function(callback) {
            const remaining = Math.max(0, minimumLoadingMs - (Date.now() - loadingStartedAt));
            window.setTimeout(callback, remaining);
        };

        isSubmittingSampleRequest = true;
        submitBtn.prop('disabled', true)
            .attr('aria-busy', 'true')
            .html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $(form).attr('action'),
            method: 'POST',
            data: new FormData(form),
            processData: false,
            contentType: false,
            headers: {
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response.success === false) {
                    afterMinimumLoading(function() {
                        restoreButton();

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: response.message || 'Terjadi kesalahan'
                        });
                    });
                    return;
                }

                afterMinimumLoading(function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message || 'Sample Request berhasil dibuat',
                        timer: 1200,
                        showConfirmButton: false
                    }).then(function() {
                        window.location.href = response.redirect || "{{ route('marketing.sample-requests.index') }}";
                    });
                });
            },
            error: function(xhr) {
                afterMinimumLoading(function() {
                    restoreButton();

                    let errorMessage = 'Terjadi kesalahan sistem';

                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        errorMessage = Object.values(xhr.responseJSON.errors)
                            .flat()
                            .join('<br>');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal',
                        html: errorMessage
                    });
                });
            }
        });
    });
    
    $('[data-target="#createPackagingModal"]').on('click', function() {
        const type = $(this).data('type');
        $('#packaging_type').val(type);
        $('.modal-title').text('Tambah ' + type + ' Packaging Baru');
        $('#createPackagingForm')[0].reset();
        $('#packaging_type').val(type);
        
        $('#packaging_type_select').val(type).prop('disabled', false);
        
        setTimeout(function() {
            $('.select2-modal').select2({
                width: '100%',
                dropdownParent: $('#createPackagingModal')
            });
            $('#packaging_type_select').val(type).trigger('change').prop('disabled', true);
        }, 100);
    });
    
    $('#createPackagingModal').on('hidden.bs.modal', function() {
        $('.select2-modal').select2('destroy');
    });
    
    $('#createPackagingForm').on('submit', function(e) {
        e.preventDefault();
        
        $('#packaging_type_select').prop('disabled', false);
        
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
                    
                    if (type === 'Primary Master') {
                        const selectElement = $('select[name="primary_pkg_ids[]"]');
                        const newOption = new Option(packaging.package_name, packaging.id, true, true);
                        selectElement.append(newOption).trigger('change');
                    } else if (type === 'Packaging Features') {
                        const checkboxHtml = `
                            <div class="checkbox checkbox-primary">
                                <input id="finishing_${packaging.id}" name="secondary_pkg_ids[]" type="checkbox" value="${packaging.id}" checked>
                                <label for="finishing_${packaging.id}">
                                    ${packaging.package_name}
                                </label>
                            </div>
                        `;
                        
                        const finishingContainer = $('label:contains("{{ __("page.sample_label_finishing") }}")').closest('.form-group').find('.row .col-md-3').first();
                        finishingContainer.append(checkboxHtml);
                    } else {
                        const selectElement = $('select[name="secondary_pkg_ids[]"]');
                        const newOption = new Option(packaging.package_name, packaging.id, true, true);
                        selectElement.append(newOption).trigger('change');
                    }
                    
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