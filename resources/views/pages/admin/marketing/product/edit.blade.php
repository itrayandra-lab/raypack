@extends('layouts.admin.app')

@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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
        padding: 8px 15px;
        font-weight: bold;
        margin: 15px 0;
        border-radius: 4px;
        font-size: 16px;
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
    .net-weight-item .input-group-addon {
        cursor: pointer;
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form id="productForm" action="{{ route('product.update', $product->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h4 class="group-title">Detail Produk</h4>
                            <div class="form-group">
                                <label for="formulation_id" class="required">Nomor Formulasi (ACC)</label>
                                <select id="formulation_id" name="formulation_id" class="form-control select2-ajax" required data-route="{{ route('product.formulations') }}" data-placeholder="Cari No. Formulasi (Success)">
                                    @if($product->formulation)
                                        <option value="{{ $product->formulation_id }}" selected>{{ $product->formulation->code }}</option>
                                    @endif
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="brand_id" class="required">Merek (Brand)</label>
                                <select id="brand_id" name="brand_id" class="form-control" required 
                                    data-route="{{ route('product.brands') }}" 
                                    data-placeholder="Pilih/Ketik Brand Baru"
                                    data-tags="true"
                                >
                                @if($product->brand)
                                    <option value="{{ $product->brand_id }}" selected>{{ $product->brand->name }}</option>
                                @endif
                                </select>
                                
                                <input type="hidden" name="rename_original_id" id="rename_original_id" value="{{ old('rename_original_id', $product->brand_id) }}">
                                <small class="text-danger" id="rename-warning" style="display: none;">
                                    Peringatan: Anda sedang mengetik nama baru. Ini akan me-RENAME brand master asli.
                                </small>
                            </div>

                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="name" class="required">Nama Produk Baru</label>
                                        <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $product->name) }}" required placeholder="Masukkan nama produk final">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="notification_number">No. Notifikasi (NA)</label>
                                        <input type="text" id="notification_number" name="notification_number" class="form-control" value="{{ old('notification_number', $product->notification_number) }}" placeholder="Contoh: NA18XXXXXXXXX">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="net_weight" class="required">Netto & Satuan Kemasan</label>
                                <div id="netWeightsContainer">
                                    @php
                                        $netWeightsData = old('net_weights', $product->netWeights);
                                    @endphp
                                    
                                    @foreach($netWeightsData as $index => $nw)
                                        @php
                                            $isOld = is_array($nw);
                                            $net_weight_val = $isOld ? $nw['net_weight'] : $nw->net_weight;
                                            $unit = $isOld ? $nw['unit'] : $nw->unit;
                                            
                                            $display_weight = (float)$net_weight_val;
                                            if ($display_weight == (int)$display_weight) {
                                                $display_weight = (int)$display_weight;
                                            }
                                        @endphp
                                        <div class="row net-weight-item" id="net-weight-row-{{ $index }}">
                                            <div class="col-md-8">
                                                <div class="form-group">
                                                    <div class="input-group">
                                                        <input type="number" step="0.01" min="0.01" class="form-control" name="net_weights[{{ $index }}][net_weight]" placeholder="Contoh: 100" value="{{ $display_weight }}" required />
                                                        <span class="input-group-addon bg-primary text-white b-0">/</span>
                                                        <select name="net_weights[{{ $index }}][unit]" class="form-control" required>
                                                            <option value="">Satuan</option>
                                                            @foreach(['GR', 'ML', 'G', 'KG', 'PCS'] as $unitOption)
                                                                <option value="{{ $unitOption }}" {{ $unit == $unitOption ? 'selected' : '' }}>{{ $unitOption }}</option>
                                                            @endforeach
                                                        </select>
                                                        <span class="input-group-addon btn btn-danger remove-net-weight" data-index="{{ $index }}">
                                                            <i class="fa fa-times"></i>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <button type="button" class="btn btn-info btn-xs" id="addNetWeightBtn">
                                    <i class="fa fa-plus"></i> Tambah Netto
                                </button>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h4 class="group-title">Preview Formulasi Dipilih</h4>
                            <div class="panel panel-info">
                                <div class="panel-body" id="formulation-preview">
                                    @if($product->formulation && $product->formulation->request)
                                        <table class="table table-bordered table-sm">
                                            <tr><th>No. Formulasi</th><td><span class="text-primary">{{ $product->formulation->code }}</span></td></tr>
                                            <tr><th>Customer</th><td>{{ $product->formulation->request->customer->name ?? 'N/A' }}</td></tr>
                                            <tr><th>Brand</th><td>{{ $product->formulation->request->brand->name ?? 'N/A' }}</td></tr>
                                            <tr><th>Nama Produk Awal</th><td>{{ $product->formulation->request->product_name ?? 'N/A' }}</td></tr>
                                            <tr><th>Tipe Formulasi</th><td>{{ $product->formulation->formulation_type ?? 'N/A' }}</td></tr>
                                            <tr><th>Trial Ke-</th><td>{{ $product->formulation->trial ?? 'N/A' }}</td></tr>
                                        </table>
                                    @else
                                        <p class="text-muted">Pilih **Nomor Formulasi (ACC)** di sebelah kiri untuk melihat detail preview.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="text-right">
                        <a href="{{ route('product.index') }}" class="btn btn-default">Batal</a>
                        <button type="submit" class="btn btn-success" id="saveBtn">Simpan Perubahan</button>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const NET_WEIGHT_UNITS = ['GR', 'ML', 'G', 'KG', 'PCS'];

    function initSelect2Ajax(selector) {
        $(selector).select2({
            placeholder: $(selector).data('placeholder') || 'Pilih opsi',
            allowClear: true,
            minimumInputLength: 0,
            ajax: {
                url: $(selector).data('route'),
                dataType: 'json',
                delay: 250,
                data: function(params) { return { term: params.term, page: params.page || 1 }; },
                processResults: function(data, params) {
                    params.page = params.page || 1;
                    return { results: data.results, pagination: { more: data.pagination.more } };
                },
                cache: true
            }
        });
    }

    function initSelect2AjaxWithTags(selector) {
        $(selector).select2({
            placeholder: $(selector).data('placeholder') || 'Pilih opsi',
            allowClear: true,
            tags: $(selector).data('tags') || false,
            minimumInputLength: 0,
            ajax: {
                url: $(selector).data('route'),
                dataType: 'json',
                delay: 250,
                data: function(params) { return { term: params.term }; },
                processResults: function(data) { return { results: data }; },
                cache: true
            },
            createTag: function (params) {
                var term = $.trim(params.term);
                if (term === '') {
                    return null;
                }
                return {
                    id: term.toUpperCase(),
                    text: term.toUpperCase(),
                    newTag: true
                }
            }
        });
    }

    function addNetWeightField(nettoValue = '', unitValue = '', index) {
        const container = $('#netWeightsContainer');
        const unitOptions = NET_WEIGHT_UNITS.map(unit => 
            `<option value="${unit}" ${unitValue === unit ? 'selected' : ''}>${unit}</option>`
        ).join('');

        const netWeightHtml = `
            <div class="row net-weight-item" id="net-weight-row-${index}">
                <div class="col-md-8">
                    <div class="form-group">
                        <div class="input-group">
                            <input type="number" step="0.01" min="0.01" class="form-control" name="net_weights[${index}][net_weight]" placeholder="Contoh: 100" value="${nettoValue}" required />
                            <span class="input-group-addon bg-primary text-white b-0">/</span>
                            <select name="net_weights[${index}][unit]" class="form-control" required>
                                <option value="">Satuan</option>
                                ${unitOptions}
                            </select>
                            <span class="input-group-addon btn btn-danger remove-net-weight" data-index="${index}">
                                <i class="fa fa-times"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        `;
        container.append(netWeightHtml);
    }

    $(document).ready(function() {
        initSelect2Ajax('#formulation_id');
        initSelect2AjaxWithTags('#brand_id');

        $('#netWeightsContainer').on('click', '.remove-net-weight', function() {
            if ($('.net-weight-item').length > 1) {
                $(this).closest('.net-weight-item').remove();
            } else {
                Swal.fire({ icon: 'warning', title: 'Minimal 1 Netto', text: 'Setiap produk harus memiliki setidaknya satu Netto / Satuan.' });
            }
        });

        $('#addNetWeightBtn').on('click', function() { 
            const newIndex = ($('#netWeightsContainer .net-weight-item').length > 0) ? 
                             (Math.max(...$('#netWeightsContainer .net-weight-item').map(function() { return $(this).attr('id').split('-')[3]; }).get()) + 1) : 
                             0;
            addNetWeightField('', '', newIndex);
        });

        $('#formulation_id').on('select2:select', function(e) {
            const data = e.params.data;
            const detail = data.detail;
            const $preview = $('#formulation-preview');
            const $brandSelect = $('#brand_id');
            
            $preview.html(`
                <table class="table table-bordered table-sm">
                    <tr><th>No. Formulasi</th><td><span class="text-primary">${data.text}</span></td></tr>
                    <tr><th>Customer</th><td>${detail.customer_name}</td></tr>
                    <tr><th>Brand</th><td>${detail.brand_name}</td></tr>
                    <tr><th>Nama Produk Awal</th><td>${detail.product_name}</td></tr>
                    <tr><th>Tipe Formulasi</th><td>${detail.formulation_type || 'N/A'}</td></tr>
                    <tr><th>Trial Ke-</th><td>${detail.trial || 'N/A'}</td></tr>
                </table>
                <p class="text-warning">Pastikan **Nama Produk Baru** dan **Netto** diisi di kolom kiri.</p>
            `);

            if (detail.brand_id && detail.brand_name) {
                if ($brandSelect.find("option[value='" + detail.brand_id + "']").length) {
                    $brandSelect.val(detail.brand_id).trigger('change');
                } else {
                    const newOption = new Option(detail.brand_name, detail.brand_id, true, true);
                    $brandSelect.append(newOption).trigger('change');
                }
                $('#rename_original_id').val(detail.brand_id);
            } else {
                $brandSelect.val(null).trigger('change');
                $('#rename_original_id').val('');
            }

            $('#netWeightsContainer').empty();
            addNetWeightField('', '', 0);
            
        }).on('select2:unselect', function (e) {
            $('#formulation-preview').html('<p class="text-muted">Pilih **Nomor Formulasi (ACC)** di sebelah kiri untuk melihat detail preview.</p>');
            $('#brand_id').val(null).trigger('change');
            $('#rename_original_id').val('');
            $('#rename-warning').hide();
        });

        $('#brand_id').on('change', function() {
            const selectedValue = $(this).val();
            const originalId = $('#rename_original_id').val();
            
            if (isNaN(selectedValue) && selectedValue && originalId) {
                $('#rename-warning').show();
            } 
            else if (!isNaN(selectedValue)) {
                $('#rename_original_id').val(''); 
                $('#rename-warning').hide();
            }
            else {
                 $('#rename-warning').hide();
            }
        });
        
        $('#productForm').on('submit', function(e) {
            e.preventDefault();
            const $form = $(this);
            const $saveBtn = $('#saveBtn');
            const $submitBtn = $('#submitBtn');

            if ($('.net-weight-item').length === 0) {
                 Swal.fire({ icon: 'warning', title: 'Netto Kosong', text: 'Mohon tambahkan setidaknya satu Netto / Satuan.' });
                return;
            }

            if (!$('#name').val() || !$('#formulation_id').val() || !$('#brand_id').val()) {
                Swal.fire({ icon: 'error', title: 'Data Kurang', text: 'Harap lengkapi semua kolom yang wajib diisi (*).' });
                return;
            }

            $saveBtn.hide();
            $submitBtn.show();
            
            $form.get(0).submit();
        });
    });
</script>
@endpush