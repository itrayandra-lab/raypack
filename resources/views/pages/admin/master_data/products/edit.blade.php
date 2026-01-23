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
                <form id="productForm" action="{{ route('products.update', $product->id) }}" method="POST">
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
                                        <label for="formulation_id">Formulasi <span class="text-danger">*</span></label>
                                        <select class="form-control select2" id="formulation_id" name="formulation_id" required>
                                            <option value="{{ $product->formulation_id }}" selected>
                                                {{ $product->formulation->formula_no }} - {{ $product->formulation->product_name }}
                                            </option>
                                        </select>
                                        <small class="text-muted">Pilih formulasi yang sudah selesai atau disetujui</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="brand_id">Brand <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <select class="form-control select2-brand" id="brand_id" name="brand_id" required>
                                                <option value="{{ $product->brand_id }}" selected>
                                                    {{ $product->brand->brand_name }}
                                                </option>
                                            </select>
                                            <div class="input-group-btn">
                                                <button type="button" class="btn btn-success" id="createBrandBtn" title="Buat Brand Baru">
                                                    <i class="fa fa-plus"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <small class="text-muted">Brand akan difilter berdasarkan customer dari formulasi</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="category_id">Kategori Produk <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <select class="form-control select2-category" id="category_id" name="category_id" required>
                                                <option value="{{ $product->category_id }}" selected>
                                                    {{ $product->category->category_name }}
                                                </option>
                                            </select>
                                            <div class="input-group-btn">
                                                <button type="button" class="btn btn-success" id="createCategoryBtn" title="Buat Kategori Baru">
                                                    <i class="fa fa-plus"></i>
                                                </button>
                                            </div>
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
                            
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="name">Nama Produk <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="{{ $product->name }}" placeholder="Masukkan nama produk lengkap" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="status">Status <span class="text-danger">*</span></label>
                                        <select class="form-control" id="status" name="status" required>
                                            <option value="menunggu" {{ $product->status == 'menunggu' ? 'selected' : '' }}>🕐 Menunggu</option>
                                            <option value="active" {{ $product->status == 'active' ? 'selected' : '' }}>✅ Aktif</option>
                                            <option value="inactive" {{ $product->status == 'inactive' ? 'selected' : '' }}>⏸️ Tidak Aktif</option>
                                            <option value="discontinued" {{ $product->status == 'discontinued' ? 'selected' : '' }}>❌ Dihentikan</option>
                                        </select>
                                    </div>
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
                        <div class="panel-heading">
                            <h4 class="panel-title">Varian Ukuran Produk</h4>
                        </div>
                        <div class="panel-body">
                            <div class="alert alert-info">
                                <i class="fa fa-info-circle"></i> 
                                Tambahkan satu atau lebih varian ukuran untuk produk ini. Setiap varian memiliki netto dan satuan yang berbeda.
                            </div>
                            
                            <div id="variants-container">
                                @foreach($product->variants as $index => $variant)
                                <div class="variant-entry" data-index="{{ $index }}">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Netto <span class="text-danger">*</span></label>
                                                <input type="number" step="0.001" class="form-control" 
                                                       name="variants[{{ $index }}][netto]" value="{{ $variant->formatted_netto }}" placeholder="Contoh: 50" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Satuan <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <select class="form-control select2-uom" name="variants[{{ $index }}][uom_id]" required>
                                                        <option value="{{ $variant->uom_id }}" selected>
                                                            {{ $variant->uom->name }} ({{ $variant->uom->symbol }})
                                                        </option>
                                                    </select>
                                                    <div class="input-group-btn">
                                                        <button type="button" class="btn btn-success create-uom-btn" title="Buat Satuan Baru">
                                                            <i class="fa fa-plus"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>&nbsp;</label>
                                                @if($index == 0)
                                                    <button type="button" class="btn btn-success btn-sm add-variant-btn form-control">
                                                        <i class="fa fa-plus"></i>
                                                    </button>
                                                @else
                                                    <button type="button" class="btn btn-danger btn-sm remove-variant-btn form-control">
                                                        <i class="fa fa-minus"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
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
                    <input type="hidden" id="category_modal_id">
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
                    <input type="hidden" id="brand_modal_id">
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

#status {
    background-color: #d9edf7;
    border-color: #bce8f1;
    color: #31708f;
    font-weight: bold;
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
    let variantIndex = {{ count($product->variants) }};
    let currentCustomerId = {{ $product->formulation->customer_id ?? 'null' }};
    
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
        minimumInputLength: 2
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
        
        if (!$('#name').val()) {
            $('#name').val(data.product_name || '');
        }
        
        if (data.customer_id) {
            $('#createBrandBtn').prop('disabled', false);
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
                            customer_id: data.customer_id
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
        } else {
            $('#createBrandBtn').prop('disabled', true);
        }
    });
    
    $('#formulation_id').on('select2:clear', function (e) {
        currentCustomerId = null;
        $('#createBrandBtn').prop('disabled', true);
        $('.select2-brand').select2({
            placeholder: '-- Pilih Formulasi Terlebih Dahulu --',
            allowClear: true
        });
    });
    
    $('#createCategoryBtn').on('click', function() {
        $('#categoryModal .modal-title').text('Buat Kategori Baru');
        $('#category_modal_id').val('');
        $('#categoryForm')[0].reset();
        $('#categoryModal').modal('show');
    });
    
    $('#createBrandBtn').on('click', function() {
        if (!currentCustomerId) {
            Swal.fire('Error', 'Pilih formulasi terlebih dahulu', 'error');
            return;
        }
        $('#brandModal .modal-title').text('Buat Brand Baru');
        $('#brand_modal_id').val('');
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
        
        const categoryId = $('#category_modal_id').val();
        const url = categoryId ? 
            "{{ route('products.update-category', ':id') }}".replace(':id', categoryId) :
            "{{ route('products.store-category') }}";
        const method = categoryId ? 'PUT' : 'POST';
        
        $.ajax({
            url: url,
            method: method,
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
        
        const brandId = $('#brand_modal_id').val();
        const url = brandId ? 
            "{{ route('products.update-brand', ':id') }}".replace(':id', brandId) :
            "{{ route('products.store-brand') }}";
        const method = brandId ? 'PUT' : 'POST';
        
        $.ajax({
            url: url,
            method: method,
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
            <div class="variant-entry" data-index="${variantIndex}">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Netto <span class="text-danger">*</span></label>
                            <input type="number" step="0.001" class="form-control" 
                                   name="variants[${variantIndex}][netto]" placeholder="Contoh: 50" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Satuan <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select class="form-control select2-uom" name="variants[${variantIndex}][uom_id]" required>
                                    <option value="">-- Pilih Satuan --</option>
                                </select>
                                <div class="input-group-btn">
                                    <button type="button" class="btn btn-success create-uom-btn" title="Buat Satuan Baru">
                                        <i class="fa fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" class="btn btn-danger btn-sm remove-variant-btn form-control">
                                <i class="fa fa-minus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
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
            { field: '#formulation_id', message: 'Formulasi harus dipilih' },
            { field: '#brand_id', message: 'Brand harus dipilih' },
            { field: '#category_id', message: 'Kategori harus dipilih' },
            { field: '#name', message: 'Nama produk harus diisi' },
            { field: '#status', message: 'Status harus dipilih' }
        ];
        
        for (let item of requiredFields) {
            if (!$(item.field).val()) {
                isValid = false;
                errorMessage = item.message;
                $(item.field).focus();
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
        
        if (!isValid) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Validasi Error',
                text: errorMessage
            });
        }
    });
});
</script>
@endpush