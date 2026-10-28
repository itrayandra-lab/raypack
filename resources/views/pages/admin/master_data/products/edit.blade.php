@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-edit"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <form id="productForm" action="{{ route('products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">Informasi Dasar</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="status">Status <span class="text-danger">*</span></label>
                                        <select class="form-control select2-status" id="status" name="status" required>
                                            @foreach($statuses as $status)
                                                <option value="{{ $status->name }}" {{ $product->status == $status->name ? 'selected' : '' }}>
                                                    {{ $status->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="formulation_id">No Formulasi</label>
                                        <select class="form-control select2" id="formulation_id" name="formulation_id">
                                            <option value="">-- Tanpa Formulasi --</option>
                                            @if($product->formulation)
                                                <option value="{{ $product->formulation_id }}" selected>
                                                    {{ $product->formulation->formula_no }} - {{ $product->formulation->product_name }}
                                                </option>
                                            @endif
                                        </select>
                                        <div id="bpom-info" style="display: none; margin-top: 5px;">
                                            <small class="text-success">
                                                <i class="fa fa-file-text-o"></i> Terdeteksi Nama BPOM: 
                                                <span id="bpom-name-text" style="cursor: pointer;" title="Klik untuk isi ke nama produk"></span>
                                                <i class="fa fa-hand-pointer-o" style="margin-left: 3px; color: #007bff;"></i>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="brand_id">Brand</label>
                                        <select class="form-control select2-brand" id="brand_id" name="brand_id">
                                                <option value="{{ $product->brand_id }}" selected>
                                                    {{ $product->brand->brand_name ?? '' }}
                                                </option>
                                        </select>
                                        <div>
                                            <a href="javascript:void(0)" id="createBrandBtn" class="text-primary" style="font-size: 12px;">
                                                <i class="fa fa-plus-circle"></i> Tambah data baru?
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name">Nama Produk </label><span class="text-danger">*</span>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="{{ $product->name }}" placeholder="Masukkan nama produk lengkap" required>
                                        <small class="text-muted"><i class="fa fa-info-circle"></i> Isi dengan nama BPOM atau nama formulasi</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="category_id">Kategori Produk</label>
                                        <select class="form-control select2-category" id="category_id" name="category_id">
                                            <option value="{{ $product->category_id }}" selected>
                                                {{ $product->category?->category_name }}
                                            </option>
                                        </select>
                                        <div style="margin-top: 5px;">
                                            <a href="javascript:void(0)" id="createCategoryBtn" class="text-primary" style="font-size: 12px;">
                                                <i class="fa fa-plus-circle"></i> Tambah data baru?
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="sku_code">SKU Code</label>
                                        <input type="text" class="form-control" id="sku_code" name="sku_code" 
                                               value="{{ $product->sku_code }}" placeholder="Masukkan SKU Code (opsional)">
                                        <small class="text-muted">Stock Keeping Unit - kode unik produk</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Nomor Legal Produk (Pendaftar + Nomor + Masa Berlaku & Bukti File) -->
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h4 class="panel-title"><i class="fa fa-certificate"></i> Nomor Legal Produk</h4>
                                </div>
                                <div class="panel-body">
                                    @php
                                        $legalTypes = [
                                            'bpom' => ['label' => 'No BPOM', 'placeholder' => 'Masukkan nomor BPOM'],
                                            'halal' => ['label' => 'No Halal', 'placeholder' => 'Masukkan nomor Halal'],
                                            'kemenkes' => ['label' => 'No Kemenkes', 'placeholder' => 'Masukkan nomor Kemenkes'],
                                        ];
                                    @endphp

                                    @foreach($legalTypes as $vtype => $vconf)
                                        <div class="row" style="border-top:1px solid #eee;padding-top:12px;margin-top:12px;">
                                            <div class="col-md-12">
                                                <strong class="text-primary" @if($vtype === 'bpom') id="no-bpom-heading" @endif><i class="fa fa-certificate" style="margin-right:3px;"></i>{{ $vconf['label'] }}</strong>
                                            </div>
                                            @if($vtype === 'bpom')
                                                <div class="col-md-6">
                                                    <div class="form-group" style="margin-bottom:10px;">
                                                        <label for="pendaftar_bpom">Pabrik/Manufactured <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" id="pendaftar_bpom" name="pendaftar_bpom"
                                                               list="pendaftar-list" value="{{ $product->pendaftar_bpom }}"
                                                               placeholder="Ketik atau pilih nama pabrik/manufactured" required>
                                                        <datalist id="pendaftar-list">
                                                            @foreach($companies as $company)
                                                                <option value="{{ $company->nama }}">
                                                            @endforeach
                                                        </datalist>
                                                        <small class="text-muted"><i class="fa fa-info-circle"></i> Ketik nama pabrik/manufactured atau pilih dari saran yang muncul</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group" style="margin-bottom:10px;">
                                                        <label for="notification_applicant_company">Perusahaan Pemohon Notifikasi</label>
                                                        <input type="text" class="form-control" id="notification_applicant_company" name="notification_applicant_company"
                                                               list="notification-applicant-list" value="{{ $product->notification_applicant_company }}"
                                                               placeholder="Ketik atau pilih nama perusahaan pemohon">
                                                        <small class="text-muted"><i class="fa fa-info-circle"></i> Ketik nama perusahaan pemohon notifikasi</small>
                                                        <datalist id="notification-applicant-list">
                                                            @foreach($companies as $company)
                                                                <option value="{{ $company->nama }}">
                                                            @endforeach
                                                        </datalist>
                                                    </div>
                                                </div>
                                            @endif
                                            <div class="col-md-4">
                                                <div class="form-group" style="margin-bottom:10px;">
                                                    <label for="no_{{ $vtype }}">Nomor</label>
                                                    <input type="text" class="form-control" id="no_{{ $vtype }}" name="no_{{ $vtype }}"
                                                           value="{{ $product->{'no_'.$vtype} }}" placeholder="{{ $vconf['placeholder'] }}">
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group" style="margin-bottom:10px;">
                                                    <label for="{{ $vtype }}_start_date">Mulai Berlaku</label>
                                                    <input type="date" class="form-control" id="{{ $vtype }}_start_date" name="{{ $vtype }}_start_date"
                                                           value="{{ $product->{$vtype.'_start_date'} ? \Illuminate\Support\Carbon::parse($product->{$vtype.'_start_date'})->format('Y-m-d') : '' }}">
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group" style="margin-bottom:10px;">
                                                    <label for="{{ $vtype }}_end_date">Sampai Dengan</label>
                                                    <input type="date" class="form-control" id="{{ $vtype }}_end_date" name="{{ $vtype }}_end_date"
                                                           value="{{ $product->{$vtype.'_end_date'} ? \Illuminate\Support\Carbon::parse($product->{$vtype.'_end_date'})->format('Y-m-d') : '' }}">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group" style="margin-bottom:10px;">
                                                    <label for="{{ $vtype }}_attachment">Bukti File</label>
                                                    @if($product->{$vtype.'_attachment'})
                                                        <div style="margin-bottom:5px;">
                                                            <a href="{{ asset('storage/' . $product->{$vtype.'_attachment'}) }}" target="_blank" class="text-primary">
                                                                <i class="fa fa-paperclip"></i> File terakhir: {{ basename($product->{$vtype.'_attachment'}) }}
                                                            </a>
                                                        </div>
                                                    @endif
                                                    <input type="file" class="form-control" id="{{ $vtype }}_attachment" name="{{ $vtype }}_attachment" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                                    <small class="text-muted">PDF/DOC/JPG - max 10MB</small>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="description">Deskripsi Produk</label>
                                <textarea class="form-control" id="description" name="description" rows="3" 
                                          placeholder="Masukkan deskripsi produk (opsional)">{{ $product->description }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-heading" style="display:flex;align-items:center;justify-content:space-between;">
                            <h4 class="panel-title">Varian Ukuran Produk</h4>
                            <button type="button" class="btn btn-info btn-sm" id="btn-pakai-bpom">
                                <i class="fa fa-database"></i> Pakai Data BPOM
                            </button>
                        </div>
                        <div class="panel-body">
                            <div class="alert alert-info">
                                <i class="fa fa-info-circle"></i> 
                                Tambahkan satu atau lebih varian ukuran untuk produk ini. Setiap varian memiliki netto dan satuan yang berbeda.
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="variants-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 40%">Netto <span class="text-danger">*</span></th>
                                            <th style="width: 50%">Satuan <span class="text-danger">*</span></th>
                                            <th style="width: 10%" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="variants-container">
                                        @forelse($product->variants as $index => $variant)
                                        <tr class="variant-entry" data-index="{{ $index }}">
                                            <td>
                                                <input type="number" step="0.001" class="form-control" 
                                                       name="variants[{{ $index }}][netto]" value="{{ $variant->netto ?? '' }}" placeholder="Contoh: 50" required>
                                            </td>
                                            <td>
                                                <select class="form-control select2-uom" name="variants[{{ $index }}][uom_id]" required>
                                                    <option value="{{ $variant->uom_id }}" selected>{{ $variant->uom->name ?? '' }} ({{ $variant->uom->symbol ?? '' }})</option>
                                                </select>
                                                <div style="margin-top: 5px;">
                                                    <a href="javascript:void(0)" class="create-uom-btn text-primary" style="font-size: 12px;">
                                                        <i class="fa fa-plus-circle"></i> Tambah baru
                                                    </a>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                @if($index == 0)
                                                <button type="button" class="btn btn-success btn-sm add-variant-btn">
                                                    <i class="fa fa-plus"></i>
                                                </button>
                                                @else
                                                <button type="button" class="btn btn-danger btn-sm remove-variant-btn">
                                                    <i class="fa fa-minus"></i>
                                                </button>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr class="variant-entry" data-index="0">
                                            <td>
                                                <input type="number" step="0.001" class="form-control" 
                                                       name="variants[0][netto]" value="" placeholder="Contoh: 50" required>
                                            </td>
                                            <td>
                                                <select class="form-control select2-uom" name="variants[0][uom_id]" required>
                                                    <option value="">-- Pilih Satuan --</option>
                                                </select>
                                                <div style="margin-top: 5px;">
                                                    <a href="javascript:void(0)" class="create-uom-btn text-primary" style="font-size: 12px;">
                                                        <i class="fa fa-plus-circle"></i> Tambah baru
                                                    </a>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-success btn-sm add-variant-btn">
                                                    <i class="fa fa-plus"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-warning">
                            <i class="fa fa-save"></i> Update Produk
                        </button>
                        <a href="{{ route('products.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="categoryModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Kategori Produk</h4>
            </div>
            <form id="categoryForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="category_modal_name">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="category_modal_name" required>
                    </div>
                    <div class="form-group">
                        <label for="category_modal_code">Kode Kategori <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="category_modal_code" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="brandModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Brand</h4>
            </div>
            <form id="brandForm">
                <div class="modal-body">
                    <input type="hidden" id="brand_modal_customer_id">
                    <div class="form-group">
                        <label for="brand_modal_name">Nama Brand <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="brand_modal_name" required>
                    </div>
                    <div class="form-group">
                        <label for="brand_modal_code">Kode Brand <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="brand_modal_code" required>
                    </div>
                    <div class="form-group">
                        <label for="brand_modal_haki">Nomor HAKI</label>
                        <input type="text" class="form-control" id="brand_modal_haki">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="uomModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Satuan (UoM)</h4>
            </div>
            <form id="uomForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="uom_modal_name">Nama Satuan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="uom_modal_name" required>
                    </div>
                    <div class="form-group">
                        <label for="uom_modal_symbol">Simbol <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="uom_modal_symbol" required>
                    </div>
                    <div class="form-group">
                        <label for="uom_modal_description">Deskripsi</label>
                        <textarea class="form-control" id="uom_modal_description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal BPOM --}}
<div class="modal fade" id="bpomModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-database"></i> Pilih Produk BPOM</h4>
            </div>
            <div class="modal-body">
                <div class="form-group" id="bpom-search-wrap">
                    <input type="text" id="bpom-search" class="form-control" placeholder="Cari nama produk atau brand...">
                </div>
                <div id="bpom-results" style="max-height:350px;overflow-y:auto;">
                    <p class="text-muted text-center">Ketik untuk mencari...</p>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.variant-entry {
    margin-bottom: 15px;
    padding: 15px;
    border: 1px solid #e3e3e3;
    border-radius: 4px;
    background-color: #fafafa;
}

.variant-entry:first-child {
    margin-bottom: 0;
}

.select2-container {
    width: 100% !important;
}

# status {
    background-color: #d9edf7;
    border-color: #bce8f1;
    color: #31708f;
    font-weight: bold;
}

.form-control, .select2-container--default .select2-selection--single, .select2-container--default .select2-selection--multiple {
    border-radius: 8px !important;
}

.input-group-addon {
    border-radius: 0 8px 8px 0 !important;
}

.input-group .form-control:first-child, .input-group-addon:first-child {
    border-radius: 8px 0 0 8px !important;
}

#status option[value="menunggu"] {
    background-color: #d9edf7;
    color: #31708f;
    font-weight: bold;
}

#status option[value="active"] {
    background-color: #dff0d8;
    color: #3c763d;
}

#status option[value="inactive"] {
    background-color: #fcf8e3;
    color: #8a6d3b;
}

#status option[value="discontinued"] {
    background-color: #f2dede;
    color: #a94442;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    let variantIndex = {{ max(count($product->variants), 1) }};
    let currentCustomerId = {{ optional($product->formulation)->customer_id ?? 'null' }};

    $('.variant-entry input[name*="[netto]"]').each(function() {
        const netto = parseFloat($(this).val());

        if (!isNaN(netto)) {
            $(this).val(String(netto));
        }
    });
    
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    
    $('#formulation_id').select2({
        placeholder: '-- Pilih Formulasi --',
        allowClear: true,
        ajax: {
            url: "{{ route('products.search-formulations') }}",
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    q: params.term
                };
            },
            processResults: function (data) {
                return {
                    results: data.results || []
                };
            },
            cache: true
        },
        minimumInputLength: 0
    });
    
    $('.select2-category').select2({
        placeholder: '-- Pilih Kategori --',
        allowClear: true,
        ajax: {
            url: "{{ route('products.search-categories') }}",
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    q: params.term
                };
            },
            processResults: function (data) {
                return {
                    results: data.results || []
                };
            },
            cache: true
        },
        minimumInputLength: 0
    });
    
    $('.select2-status').select2({
        placeholder: '-- Pilih Status --',
        allowClear: false
    });

    
    $('.select2-brand').select2({
        placeholder: '-- Pilih Brand --',
        allowClear: true,
        ajax: {
            url: "{{ route('products.search-brands-by-customer') }}",
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    q: params.term,
                    customer_id: currentCustomerId
                };
            },
            processResults: function (data) {
                return {
                    results: data.results || []
                };
            },
            cache: true
        },
        minimumInputLength: 0
    });
    
    $('.select2-uom').select2({
        placeholder: '-- Pilih Satuan --',
        allowClear: true,
        ajax: {
            url: "{{ route('products.search-uoms') }}",
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    q: params.term
                };
            },
            processResults: function (data) {
                return {
                    results: data.results || []
                };
            },
            cache: true
        },
        minimumInputLength: 0
    });
    
    $('#formulation_id').on('select2:select', function (e) {
        const data = e.params.data;
        currentCustomerId = data.customer_id;

        $('#brand_id').val(null).trigger('change');
        $('#createBrandBtn').toggle(!!currentCustomerId);

        $.ajax({
            url: '{{ route("products.get-bpom-by-formula") }}',
            method: 'GET',
            data: { formula_id: data.id },
            success: function(res) {
                if (res && res.product_name && res.brand_name) {
                    var fullName = res.product_name;
                    $('#bpom-name-text').text(fullName);
                    $('#bpom-info').show();
                } else {
                    $('#bpom-info').hide();
                }
            }
        });
    });
    
    $('#formulation_id').on('select2:clear', function (e) {
        currentCustomerId = null;
        $('#brand_id').val(null).trigger('change');
        $('#createBrandBtn').hide();
        $('#bpom-info').hide();
    });

    $(document).on('click', '#bpom-name-text', function() {
        var text = $(this).text().trim();
        if (text) {
            $('#name').val(text).trigger('input');
        }
    });
    
    $('#createCategoryBtn').on('click', function() {
        $('#categoryModal .modal-title').text('Buat Kategori Baru');
        $('#categoryForm')[0].reset();
        $('#categoryModal').modal('show');
    });
    
    $('#createBrandBtn').on('click', function() {
        if (!currentCustomerId) {
            Swal.fire('Error', 'Pilih formulasi terlebih dahulu', 'error');
            return;
        }
        $('#brandModal .modal-title').text('Buat Brand Baru');
        $('#brand_modal_customer_id').val(currentCustomerId);
        $('#brandForm')[0].reset();
        $('#brandModal').modal('show');
    });
    
    $(document).on('click', '.create-uom-btn', function() {
        $('#uomModal .modal-title').text('Buat Satuan Baru');
        $('#uomForm')[0].reset();
        $('#uomModal').modal('show');
    });
    
    $('#categoryForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            category_name: $('#category_modal_name').val(),
            code_cat: $('#category_modal_code').val()
        };
        
        $.ajax({
            url: "{{ route('products.store-category') }}",
            method: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    const newOption = new Option(response.category.text, response.category.id, true, true);
                    $('.select2-category').append(newOption).trigger('change');
                    
                    $('#categoryModal').modal('hide');
                    Swal.fire('Berhasil', 'Kategori berhasil disimpan', 'success');
                }
            },
            error: function(xhr) {
                const errors = xhr.responseJSON?.errors;
                let errorMessage = 'Terjadi kesalahan';
                if (errors) {
                    errorMessage = Object.values(errors).flat().join(', ');
                }
                Swal.fire('Error', errorMessage, 'error');
            }
        });
    });
    
    $('#brandForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            customer_id: $('#brand_modal_customer_id').val(),
            brand_name: $('#brand_modal_name').val(),
            brand_code: $('#brand_modal_code').val(),
            haki_number: $('#brand_modal_haki').val()
        };
        
        $.ajax({
            url: "{{ route('products.store-brand') }}",
            method: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    const newOption = new Option(response.brand.text, response.brand.id, true, true);
                    $('.select2-brand').append(newOption).trigger('change');
                    
                    $('#brandModal').modal('hide');
                    Swal.fire('Berhasil', 'Brand berhasil disimpan', 'success');
                }
            },
            error: function(xhr) {
                const errors = xhr.responseJSON?.errors;
                let errorMessage = 'Terjadi kesalahan';
                if (errors) {
                    errorMessage = Object.values(errors).flat().join(', ');
                }
                Swal.fire('Error', errorMessage, 'error');
            }
        });
    });
    
    $('#uomForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            name: $('#uom_modal_name').val(),
            symbol: $('#uom_modal_symbol').val(),
            description: $('#uom_modal_description').val()
        };
        
        $.ajax({
            url: "{{ route('products.store-uom') }}",
            method: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $('.select2-uom').each(function() {
                        const newOption = new Option(response.uom.text, response.uom.id, false, false);
                        $(this).append(newOption);
                    });
                    
                    $('#uomModal').modal('hide');
                    Swal.fire('Berhasil', 'Satuan berhasil disimpan', 'success');
                }
            },
            error: function(xhr) {
                const errors = xhr.responseJSON?.errors;
                let errorMessage = 'Terjadi kesalahan';
                if (errors) {
                    errorMessage = Object.values(errors).flat().join(', ');
                }
                Swal.fire('Error', errorMessage, 'error');
            }
        });
    });
    
    $(document).on('click', '.add-variant-btn', function() {
        const newVariant = `
            <tr class="variant-entry" data-index="${variantIndex}">
                <td>
                    <input type="number" step="0.001" class="form-control" 
                           name="variants[${variantIndex}][netto]" placeholder="Contoh: 50" required>
                </td>
                <td>
                    <select class="form-control select2-uom" name="variants[${variantIndex}][uom_id]" required>
                        <option value="">-- Pilih Satuan --</option>
                    </select>
                    <div style="margin-top: 5px;">
                        <a href="javascript:void(0)" class="create-uom-btn text-primary" style="font-size: 12px;">
                            <i class="fa fa-plus-circle"></i> Tambah baru
                        </a>
                    </div>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-sm remove-variant-btn">
                        <i class="fa fa-minus"></i>
                    </button>
                </td>
            </tr>
        `;
        
        $('#variants-container').append(newVariant);
        
        $(`.variant-entry[data-index="${variantIndex}"] .select2-uom`).select2({
            placeholder: '-- Pilih Satuan --',
            allowClear: true,
            ajax: {
                url: "{{ route('products.search-uoms') }}",
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data.results || []
                    };
                },
                cache: true
            },
            minimumInputLength: 0
        });
        
        variantIndex++;
    });
    
    $(document).on('click', '.remove-variant-btn', function() {
        $(this).closest('.variant-entry').remove();
    });
    
    $('#productForm').on('submit', function(e) {
        let isValid = true;
        let errorMessage = '';
        
        const requiredFields = [
            { field: '#brand_id', message: 'Brand harus dipilih' },
            { field: '#category_id', message: 'Kategori harus dipilih' },
            { field: '#name', message: 'Nama produk harus diisi' },
            { field: '#status', message: 'Status harus dipilih' }
        ];
        
        for (let item of requiredFields) {
            const $field = $(item.field);
            if ($field.length && !$field.is(':disabled') && !$field.val()) {
                isValid = false;
                errorMessage = item.message;
                $field.focus();
                break;
            }
        }
        
        if (isValid) {
            let hasValidVariant = false;
            $('.variant-entry').each(function() {
                const netto = $(this).find('input[name*="[netto]"]').val();
                const uomId = $(this).find('select[name*="[uom_id]"]').val();
                
                if (netto && uomId) {
                    hasValidVariant = true;
                    return false;
                }
            });
            
            if (!hasValidVariant) {
                isValid = false;
                errorMessage = 'Minimal satu varian ukuran harus diisi';
                $('.variant-entry:first input[name*="[netto]"]').focus();
            }
        }

        if (isValid) {
            const variantKeys = new Set();
            let duplicateRow = null;

            $('.variant-entry').each(function() {
                const $row = $(this);
                const netto = $row.find('input[name*="[netto]"]').val();
                const uomId = $row.find('select[name*="[uom_id]"]').val();

                if (!netto || !uomId) {
                    return;
                }

                const key = Number(netto).toFixed(3) + '|' + uomId;

                if (variantKeys.has(key)) {
                    isValid = false;
                    duplicateRow = $row;
                    return false;
                }

                variantKeys.add(key);
            });

            if (duplicateRow) {
                const netto = duplicateRow.find('input[name*="[netto]"]').val();
                const uomLabel = duplicateRow.find('select[name*="[uom_id]"] option:selected').text().trim();
                errorMessage = 'Varian ukuran ' + netto + ' ' + uomLabel + ' sudah ada. Kombinasi netto dan satuan tidak boleh sama.';
                duplicateRow.find('input[name*="[netto]"]').focus();
            }
        }
        
        if (!isValid) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Validasi Error',
                text: errorMessage
            });
        }
    });
    function handleStatusChange() {
        const status = $('#status').val();
        const isSelesai = status === 'Selesai BPOM';
        
        // Reset requirements and stars first
        $('label span.text-danger').remove();
        $('#status').parent().find('label').append(' <span class="text-danger">*</span>');
        
        if (!isSelesai) {
            // Draft / Proses BPOM
            $('#formulation_id').attr('required', true).parent().find('label').append(' <span class="text-danger">*</span>');
            $('#brand_id').attr('required', true).parent().find('label').append(' <span class="text-danger">*</span>');
            $('#category_id').attr('required', true).parent().find('label').append(' <span class="text-danger">*</span>');
            $('#pendaftar_bpom').attr('required', true).parent().find('label').append(' <span class="text-danger">*</span>');
            
            $('#no_bpom').attr('required', false);
        } else {
            // Selesai BPOM
            $('#brand_id').attr('required', true).parent().find('label').append(' <span class="text-danger">*</span>');
            $('#category_id').attr('required', true).parent().find('label').append(' <span class="text-danger">*</span>');
            
            $('#formulation_id').attr('required', false);
            $('#no_bpom').attr('required', true).parent().find('label').append(' <span class="text-danger">*</span>');
            $('#name').attr('required', true).parent().find('label').append(' <span class="text-danger">*</span>');
        }
    }

    $('#status').on('change', handleStatusChange);
    handleStatusChange();

    function toProperCase(str) {
        return str.replace(/\S+/g, function(word) {
            var hasLower = /[a-z]/.test(word);
            var hasUpper = /[A-Z]/.test(word);

            if (hasLower && hasUpper) {
                return word;
            }

            if (hasUpper && !hasLower && word.length >= 2 && word.length <= 4) {
                return word;
            }

            return word.charAt(0).toUpperCase() + word.substr(1).toLowerCase();
        });
    }

    $('#name').on('input', function() {
        $(this).val(toProperCase($(this).val()));
    });

    $('#pendaftar_bpom').on('input', function() {
        $(this).val($(this).val().toUpperCase());
    });

    $('#notification_applicant_company').on('input', function() {
        $(this).val($(this).val().toUpperCase());
    });

    $('#brand_name').on('input', function() {
        $(this).val(toProperCase($(this).val()));
    });

    $('#brand_code').on('input', function() {
        $(this).val($(this).val().toUpperCase());
    });

    var initialFormulaId = $('#formulation_id').val();
    if (initialFormulaId) {
        $.ajax({
            url: '{{ route("products.get-bpom-by-formula") }}',
            method: 'GET',
            data: { formula_id: initialFormulaId },
            success: function(res) {
                if (res && res.product_name && res.brand_name) {
                    var fullName = res.product_name;
                    $('#bpom-name-text').text(fullName);
                    $('#bpom-info').show();
                }
            }
        });
    }
});
</script>

<script>
// ── BPOM Modal ────────────────────────────────────────────────────────────────
$(document).ready(function() {
    var bpomSearchTimer;
    var BPOM_URL = '{{ route("marketing.bpom.product-nettos") }}';

    $('#btn-pakai-bpom').on('click', function() {
        var formulaId = $('#formulation_id').val();
        $('#bpom-search').val('');
        $('#bpom-search-wrap').show();
        $('#bpom-results').html('<p class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i> Memuat...</p>');
        $('#bpomModal').modal('show');

        if (formulaId) {
            $('#bpom-search-wrap').hide();
            $.get(BPOM_URL, { formula_id: formulaId })
                .done(function(res) { renderBpomResults(res.data); });
        } else {
            $('#bpom-results').html('<p class="text-muted text-center">Ketik nama produk atau brand untuk mencari...</p>');
        }
    });

    $('#bpom-search').on('input', function() {
        clearTimeout(bpomSearchTimer);
        var q = $(this).val().trim();
        if (!q) {
            $('#bpom-results').html('<p class="text-muted text-center">Ketik nama produk atau brand untuk mencari...</p>');
            return;
        }
        bpomSearchTimer = setTimeout(function() {
            $.get(BPOM_URL, { search: q })
                .done(function(res) { renderBpomResults(res.data); });
        }, 300);
    });

    function renderBpomResults(data) {
        if (!data || !data.length) {
            $('#bpom-results').html('<p class="text-muted text-center">Tidak ada data BPOM yang cocok.</p>');
            return;
        }
        var html = '<table class="table table-condensed table-hover" style="font-size:13px;"><tbody>';
        data.forEach(function(p) {
            var nettoStr = p.nettos.map(function(n) { return n.netto_value + ' ' + n.uom_symbol; }).join(', ');
            html += '<tr style="cursor:pointer;" class="bpom-pick-row" data-nettos=\'' + JSON.stringify(p.nettos) + '\'>'
                + '<td><strong>' + p.label + '</strong><br><small class="text-muted">' + nettoStr + '</small></td>'
                + '<td class="text-right"><button type="button" class="btn btn-primary btn-xs">Pilih</button></td>'
                + '</tr>';
        });
        html += '</tbody></table>';
        $('#bpom-results').html(html);
    }

    $(document).on('click', '.bpom-pick-row', function() {
        var nettos = $(this).data('nettos');
        if (!nettos || !nettos.length) return;

        $('#variants-container').empty();

        nettos.forEach(function(n, i) {
            var row = '<tr class="variant-entry" data-index="' + i + '">'
                + '<td><input type="number" step="0.001" class="form-control" name="variants[' + i + '][netto]" value="' + n.netto_value + '" required></td>'
                + '<td>'
                + '<select class="form-control select2-uom" name="variants[' + i + '][uom_id]" required>'
                + '<option value="' + n.uom_id + '" selected>' + n.uom_name + ' (' + n.uom_symbol + ')</option>'
                + '</select>'
                + '</td>'
                + '<td class="text-center">'
                + (i === 0
                    ? '<button type="button" class="btn btn-success btn-sm add-variant-btn"><i class="fa fa-plus"></i></button>'
                    : '<button type="button" class="btn btn-danger btn-sm remove-variant-btn"><i class="fa fa-minus"></i></button>')
                + '</td>'
                + '</tr>';
            $('#variants-container').append(row);

            $('[data-index="' + i + '"] .select2-uom').select2({
                placeholder: '-- Pilih Satuan --',
                allowClear: true,
                ajax: {
                    url: '{{ route("products.search-uoms") }}',
                    dataType: 'json',
                    data: function(params) { return { q: params.term }; },
                    processResults: function(data) { return { results: data.results || [] }; }
                }
            });
        });

        window.variantIndex = nettos.length;
        $('#bpomModal').modal('hide');
    });
});
</script>
@endpush