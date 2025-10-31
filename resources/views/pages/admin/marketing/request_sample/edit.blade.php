@extends('layouts.admin.app')

@section('title', 'Edit ' . $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="{{ asset('dist/plugins/bootstrap-datepicker/css/bootstrap-datepicker.min.css') }}" rel="stylesheet">
<style>
    .form-group {
        margin-bottom: 15px;
    }
    .select2-container {
        width: 100% !important;
    }
    .form-group label.required:after {
        content: " *";
        color: red;
    }
    .panel-primary > .panel-heading {
        background-color: #337ab7;
        color: white;
    }
    .group-title {
        background-color: #337ab7;
        color: white;
        padding: 12px 18px;
        font-weight: bold;
        margin: 30px 0 15px 0;
        border-radius: 6px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        font-size: 18px;
        position: relative;
    }
    .group-title::before {
        content: "";
        position: absolute;
        top: 100%;
        left: 20px;
        border-width: 8px;
        border-style: solid;
        border-color: #337ab7 transparent transparent transparent;
    }
    .btn-loading::after {
        content: "";
        position: absolute;
        width: 16px;
        height: 16px;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        border: 2px solid #fff;
        border-top-color: transparent;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        0% { transform: translate(-50%, -50%) rotate(0deg); }
        100% { transform: translate(-50%, -50%) rotate(360deg); }
    }
    #submitBtn {
        display: none;
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Edit {{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form id="requestSampleForm" action="{{ route('request-samples.update', $requestSample->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <!-- Customer, Brand, Product Name, Type -->
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="customer_id" class="required">Customer</label>
                                <select id="customer_id" name="customer_id" class="form-control select2" required>
                                    <option value="">Pilih Customer</option>
                                    @foreach($customers as $id => $full_name)
                                        <option value="{{ $id }}" {{ old('customer_id', $requestSample->customer_id) == $id ? 'selected' : '' }}>{{ $full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="brand_id">Brand</label>
                                <select id="brand_id" name="brand_id" class="form-control select2">
                                    <option value="">Pilih Brand</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="product_name" class="required">Product Name</label>
                                <input type="text" id="product_name" name="product_name" class="form-control" value="{{ old('product_name', $requestSample->product_name) }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="type_of_product">Type</label>
                                <select id="type_of_product" name="type_of_product" class="form-control select2">
                                    <option value="">Pilih Kemasan</option>
                                    @foreach(type_request_samples() as $name)
                                        <option value="{{ $name }}" {{ old('type_of_product', $requestSample->type_of_product) == $name ? 'selected' : '' }}>{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- === PRODUCT BACKGROUND === -->
                        <div class="col-md-6">
                            <h4 class="group-title">Product Background</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="product_purpose">Product Purpose</label>
                                        <select id="product_purpose" name="product_purpose" class="form-control select2">
                                            <option value="">Pilih Kemasan</option>
                                            @foreach(product_purposeds() as $name)
                                                <option value="{{ $name }}" {{ old('product_purpose', $requestSample->product_purpose) == $name ? 'selected' : '' }}>{{ $name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="category_id">Product Category</label>
                                        <select id="category_id" name="category_id" class="form-control select2">
                                            <option value="">Pilih Kategori</option>
                                            @foreach($categories as $id => $name)
                                                <option value="{{ $id }}" {{ old('category_id', $requestSample->category_id) == $id ? 'selected' : '' }}>{{ $name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="distribution_channel">Distribution Channel</label>
                                        <input type="text" id="distribution_channel" name="distribution_channel" class="form-control" value="{{ old('distribution_channel', $requestSample->distribution_channel) }}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="launch_schedule">Launching Schedule</label>
                                        <input type="text" id="launch_schedule" name="launch_schedule" class="form-control datepicker" value="{{ old('launch_schedule', $requestSample->launch_schedule) }}" readonly>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="product_application">Product Application</label>
                                        <textarea id="product_application" name="product_application" class="form-control" rows="3">{{ old('product_application', $requestSample->product_application) }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- === PRODUCT CONCEPT === -->
                        <div class="col-md-6">
                            <h4 class="group-title">Product Concept</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="benchmark">Bench Mark</label>
                                        <input type="text" id="benchmark" name="benchmark" class="form-control" value="{{ old('benchmark', $requestSample->benchmark) }}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="target_price">Target Price</label>
                                        <input type="text" id="target_price" name="target_price" class="form-control" value="{{ old('target_price', $requestSample->target_price) }}" placeholder="contoh: 150000">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="skin_type">Skin type</label>
                                        <select id="skin_type" name="skin_type" class="form-control select2">
                                            <option value="">Pilih Kemasan</option>
                                            @foreach(skin_types() as $name)
                                                <option value="{{ $name }}" {{ old('skin_type', $requestSample->skin_type) == $name ? 'selected' : '' }}>{{ $name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="claim">Claim</label>
                                        <textarea id="claim" name="claim" class="form-control" rows="3">{{ old('claim', $requestSample->claim) }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="how_to_use">How to use</label>
                                <textarea id="how_to_use" name="how_to_use" class="form-control" rows="3">{{ old('how_to_use', $requestSample->how_to_use) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- === PRODUCT SPECIFICATION === -->
                        <div class="col-md-6">
                            <h4 class="group-title">Product Specification</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="formulation">Formulasi/Sediaan</label>
                                        <select id="formulation" name="formulation" class="form-control select2">
                                            <option value="">Pilih Kemasan</option>
                                            @foreach(form_types() as $name)
                                                <option value="{{ $name }}" {{ old('formulation', $requestSample->formulation) == $name ? 'selected' : '' }}>{{ $name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="color">Color</label>
                                        <input type="text" id="color" name="color" class="form-control" value="{{ old('color', $requestSample->color) }}">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="fragrance">Fragrance</label>
                                        <input type="text" id="fragrance" name="fragrance" class="form-control" value="{{ old('fragrance', $requestSample->fragrance) }}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Netto / Satuan</label>
                                        <div>
                                            <div class="input-group">
                                                <input type="number" class="form-control" name="netto" value="{{ old('netto', $requestSample->netto) }}" />
                                                <span class="input-group-addon bg-primary text-white b-0">/</span>
                                                <select id="unit" name="unit" class="form-control">
                                                    <option value="">- Pilih -</option>
                                                    <option value="GR" {{ old('unit', $requestSample->unit) == 'GR' ? 'selected' : '' }}>GR</option>
                                                    <option value="ML" {{ old('unit', $requestSample->unit) == 'ML' ? 'selected' : '' }}>ML</option>
                                                    <option value="G" {{ old('unit', $requestSample->unit) == 'G' ? 'selected' : '' }}>G</option>
                                                    <option value="KG" {{ old('unit', $requestSample->unit) == 'KG' ? 'selected' : '' }}>KG</option>
                                                    <option value="PCS" {{ old('unit', $requestSample->unit) == 'PCS' ? 'selected' : '' }}>PCS</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="primary_packaging_id">Primary Packaging</label>
                                        <select id="primary_packaging_id" name="primary_packaging_id" class="form-control select2">
                                            <option value="">Pilih Kemasan</option>
                                            @foreach($packPrimary as $id => $name)
                                                <option value="{{ $id }}" {{ old('primary_packaging_id', $requestSample->primary_packaging_id) == $id ? 'selected' : '' }}>{{ $name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="secondary_packaging_id">Secondary Packaging</label>
                                        <select id="secondary_packaging_id" name="secondary_packaging_id[]" class="form-control select2" multiple>
                                            <option value="">Pilih Kemasan</option>
                                            @php
                                                $secondary = json_decode(old('secondary_packaging_id', $requestSample->secondary_packaging_id), true) ?? [];
                                            @endphp
                                            @foreach($packSecondary as $id => $name)
                                                <option value="{{ $id }}" {{ in_array($id, $secondary) ? 'selected' : '' }}>{{ $name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="active_ingredients">Active Ingredients ( Bahan Aktif )</label>
                                        <textarea id="active_ingredients" name="active_ingredients" class="form-control" rows="3">{{ old('active_ingredients', $requestSample->active_ingredients) }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- === NOTE === -->
                        <div class="col-md-6">
                            <h4 class="group-title">Note</h4>
                            <div class="form-group">
                                <textarea id="note" name="note" class="form-control" rows="4" placeholder="Catatan tambahan...">{{ old('note', $requestSample->note) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="text-right">
                        <a href="{{ route('request-samples.index') }}" class="btn btn-default">Batal</a>
                        <button type="button" class="btn btn-success" id="saveBtn">Simpan Dan Kirim</button>
                        <button type="button" class="btn btn-success btn-loading" id="submitBtn" disabled>Menyimpan...</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="{{ asset('dist/plugins/bootstrap-datepicker/js/bootstrap-datepicker.min.js') }}"></script>
<script>
$(document).ready(function() {
    // Inisialisasi Select2
    $('.select2').select2({
        placeholder: function() {
            return $(this).data('placeholder') || 'Pilih opsi';
        },
        allowClear: true
    });

    // Datepicker
    $('.datepicker').datepicker({
        format: 'yyyy-mm-dd',
        autoclose: true,
        todayHighlight: true,
        orientation: "bottom auto"
    });

    // Format angka target_price
    $('#target_price').on('input', function() {
        let value = $(this).val().replace(/\D/g, '');
        if (value) {
            $(this).val(parseInt(value).toLocaleString('id-ID'));
        }
    });

    // Fetch brands based on selected customer
    function fetchBrands(customerId) {
        if (!customerId) {
            $('#brand_id').empty().append(new Option('Pilih Brand', '', true, true)).trigger('change');
            return;
        }

        $.ajax({
            url: '{{ url("portal/brands/get-by-customer") }}/' + customerId,
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                $('#brand_id').empty();
                $('#brand_id').append(new Option('Pilih Brand', '', true, true));

                if (Object.keys(data).length === 0) {
                    $('#brand_id').append(new Option('Tidak ada brand terkait, silakan buat di tabel brand', '', false, false));
                } else {
                    $.each(data, function(id, full_name) {
                        $('#brand_id').append(new Option(full_name, id));
                    });
                }

                // Select old value if exists
                var oldBrand = '{{ old("brand_id", $requestSample->brand_id) }}';
                if (oldBrand) {
                    $('#brand_id').val(oldBrand);
                }
                $('#brand_id').trigger('change');
            },
            error: function() {
                $('#brand_id').empty().append(new Option('Pilih Brand', '', true, true)).trigger('change');
            }
        });
    }

    // On customer change
    $('#customer_id').on('change', function() {
        var customerId = $(this).val();
        fetchBrands(customerId);
    });

    // Initial load if old customer exists
    var initialCustomer = $('#customer_id').val();
    if (initialCustomer) {
        fetchBrands(initialCustomer);
    }

    // Submit dengan loading + SweetAlert
    $('#saveBtn').on('click', function() {
        const $saveBtn = $(this);
        const $submitBtn = $('#submitBtn');
        $saveBtn.hide();
        $submitBtn.show();

        $.ajax({
            url: $('#requestSampleForm').attr('action'),
            type: 'POST',
            data: $('#requestSampleForm').serialize(),
            success: function(response) {
                $submitBtn.hide();
                $saveBtn.show();
                Swal.fire({
                    icon: 'success',
                    title: 'Sukses!',
                    text: response.success || 'Request Sample berhasil diupdate.',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    window.history.back();
                });
            },
            error: function(xhr) {
                $submitBtn.hide();
                $saveBtn.show();
                let errors = xhr.responseJSON?.errors || {};
                let msg = 'Terjadi kesalahan.';
                if (errors) {
                    msg = Object.values(errors).flat().join('<br>');
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    html: msg,
                    confirmButtonText: 'OK'
                });
            }
        });
    });
});
</script>
@endpush