@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-body" style="padding: 30px;">
                <form id="guidance-upload-form" method="POST" action="{{ route('marketing.guidance.update-upload', $guidance->id) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="effective_date" id="effective_date" value="{{ old('effective_date', $guidance->effective_date ? $guidance->effective_date->format('Y-m-d') : '') }}">
                    <input type="hidden" name="brand_id" id="brand_id" value="{{ old('brand_id', $guidance->brand_id) }}">
                    <input type="hidden" name="customer_id" id="customer_id" value="{{ old('customer_id', $guidance->customer_id) }}">
                    <input type="hidden" name="product_id" id="product_id" value="{{ old('product_id', $guidance->product_id) }}">
                    
                    <div style="border: 2px solid #333; padding: 0; margin-bottom: 30px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 70%; border-right: 2px solid #333; padding: 20px; text-align: center;">
                                    <h3 style="margin: 0; font-size: 24px; font-weight: bold;">EDIT GUIDANCE KEMASAN - UPLOAD</h3>
                                </td>
                                <td style="width: 30%; padding: 15px;">
                                    <table style="width: 100%; font-size: 12px;">
                                        <tr>
                                            <td style="padding: 3px 0;"><strong>No. Dokumen</strong></td>
                                            <td style="padding: 3px 5px;">:</td>
                                            <td style="padding: 3px 0;">
                                                <input type="text" name="doc_number" id="doc_number" class="form-control input-sm" value="{{ old('doc_number', $guidance->doc_number) }}" required>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 3px 0;"><strong>Tanggal Berlaku</strong></td>
                                            <td style="padding: 3px 5px;">:</td>
                                            <td style="padding: 3px 0;">
                                                <input type="date" id="effective_date_input" class="form-control input-sm" value="{{ old('effective_date', $guidance->effective_date ? $guidance->effective_date->format('Y-m-d') : '') }}">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div style="margin-bottom: 30px;">
                        <div class="row">
                            <div class="col-md-2" style="padding-top: 7px;"><strong>Nama Merek <span class="text-danger">*</span></strong></div>
                            <div class="col-md-1" style="padding-top: 7px; text-align: center;"><strong>:</strong></div>
                            <div class="col-md-9">
                                <select id="brand_id_select" class="form-control select2" required>
                                    <option value="">-- Pilih Brand --</option>
                                    @foreach($brands as $b)
                                        <option value="{{ $b->id }}" {{ (old('brand_id', $guidance->brand_id) == $b->id) ? 'selected' : '' }}>{{ $b->brand_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2" style="padding-top: 7px;"><strong>Customer</strong></div>
                            <div class="col-md-1" style="padding-top: 7px; text-align: center;"><strong>:</strong></div>
                            <div class="col-md-9">
                                <select id="customer_id_select" class="form-control select2">
                                    <option value="">-- Pilih Customer --</option>
                                </select>
                            </div>
                        </div>

                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2" style="padding-top: 7px;"><strong>Nama Produk <span class="text-danger">*</span></strong></div>
                            <div class="col-md-1" style="padding-top: 7px; text-align: center;"><strong>:</strong></div>
                            <div class="col-md-9">
                                <select id="product_id_select" class="form-control select2" required>
                                    <option value="">-- Pilih Produk --</option>
                                </select>
                            </div>
                        </div>

                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2" style="padding-top: 7px;"><strong>Varian Produk <span class="text-danger">*</span></strong></div>
                            <div class="col-md-1" style="padding-top: 7px; text-align: center;"><strong>:</strong></div>
                            <div class="col-md-9">
                                <select id="product_variant_select" name="product_variants[]" class="form-control" multiple required>
                                    <option value="">-- Pilih Varian --</option>
                                </select>
                            </div>
                        </div>

                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2" style="padding-top: 7px;"><strong>Nomor Notifikasi</strong></div>
                            <div class="col-md-1" style="padding-top: 7px; text-align: center;"><strong>:</strong></div>
                            <div class="col-md-9">
                                <input type="text" name="no_bpom" id="no_bpom" class="form-control" value="{{ old('no_bpom', $guidance->no_bpom) }}">
                            </div>
                        </div>

                        @if($guidance->file_path)
                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2" style="padding-top: 7px;"><strong>File Saat Ini</strong></div>
                            <div class="col-md-1" style="padding-top: 7px; text-align: center;"><strong>:</strong></div>
                            <div class="col-md-9">
                                <div style="border: 1px solid #ddd; padding: 10px; background: #f9f9f9;">
                                    <i class="fa fa-file"></i> 
                                    <a href="{{ route('marketing.guidance.download-file', $guidance->id) }}" target="_blank" style="font-weight: bold;">
                                        {{ basename($guidance->file_path) }}
                                    </a>
                                    <small class="text-muted" style="display: block; margin-top: 5px;">Upload file baru untuk mengganti</small>
                                </div>
                            </div>
                        </div>
                        @endif

                        <div class="row" style="margin-top: 10px; padding: 15px; background: #f9f9f9; border: 2px dashed #ccc;">
                            <div class="col-md-2" style="padding-top: 7px;"><strong>Upload File Baru</strong></div>
                            <div class="col-md-1" style="padding-top: 7px; text-align: center;"><strong>:</strong></div>
                            <div class="col-md-9">
                                <div id="file-dropzone" style="border: 3px dashed #007bff; padding: 40px; text-align: center; background: #f8f9fa; cursor: pointer;">
                                    <i class="fa fa-cloud-upload" style="font-size: 48px; color: #007bff;"></i>
                                    <p style="margin: 10px 0; font-weight: bold;">Drag & Drop File Di Sini</p>
                                    <p style="margin: 5px 0;">atau klik untuk memilih</p>
                                    <small style="color: #999;">PDF, DOC, DOCX, XLS, XLSX, JPG, PNG (Max: 200 MB)</small>
                                </div>
                                <input type="file" id="guidance_file" name="guidance_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" style="display: none;">
                                
                                <div id="file-preview-container" style="margin-top: 20px; display: none;">
                                    <div style="border: 1px solid #ddd; padding: 15px; background: #fff;">
                                        <div style="display: flex; align-items: center; gap: 15px;">
                                            <div id="file-preview-icon" style="font-size: 48px;"><i class="fa fa-file"></i></div>
                                            <div style="flex: 1;">
                                                <p style="margin: 0; font-weight: bold;" id="file-preview-name">File Name</p>
                                                <p style="margin: 0; color: #999;" id="file-preview-size">0 B</p>
                                            </div>
                                            <button type="button" id="file-remove-btn" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i> Hapus</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 40px; text-align: center;">
                        <button type="submit" id="btn-save" class="btn btn-primary btn-lg"><i class="fa fa-save"></i> Update</button>
                        <a href="{{ route('marketing.guidance.index') }}" class="btn btn-default btn-lg"><i class="fa fa-arrow-left"></i> Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="{{ asset('dist/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
@endpush

@push('scripts')
<script src="{{ asset('dist/plugins/select2/js/select2.min.js') }}"></script>
<script>
$(document).ready(function() {
    $('.select2').select2({ width: '100%' });
    $('#product_variant_select').select2({ width: '100%', placeholder: 'Pilih varian produk...' });

    let allProducts = {};
    var existingVariants = @json($guidance->product_variant ?? []);
    console.log('Existing variants:', existingVariants);

    function loadCustomersByBrand(brandId, selectedCustomerId) {
        $.get("{{ route('marketing.guidance.customers-by-brand', ':id') }}".replace(':id', brandId), function(customers) {
            var $customer = $('#customer_id_select');
            $customer.empty().append('<option value="">-- Pilih Customer --</option>');
            customers.forEach(function(c) {
                var selected = (selectedCustomerId && c.id == selectedCustomerId) ? 'selected' : '';
                $customer.append('<option value="' + c.id + '" ' + selected + '>' + (c.full_name || c.nama_customer || '') + '</option>');
            });
            if (selectedCustomerId) $('#customer_id').val(selectedCustomerId);
        });
    }

    function loadProductsByBrand(brandId, selectedProductId) {
        $.get("{{ route('marketing.guidance.products-by-brand', ':id') }}".replace(':id', brandId), function(products) {
            var $product = $('#product_id_select');
            $product.empty().append('<option value="">-- Pilih Produk --</option>');
            products.forEach(function(p) {
                allProducts[p.id] = p;
                var selected = (selectedProductId && p.id == selectedProductId) ? 'selected' : '';
                $product.append('<option value="' + p.id + '" ' + selected + '>' + p.name + '</option>');
            });
            if (selectedProductId) {
                $('#product_id').val(selectedProductId);
                $('#product_id_select').trigger('change');
            }
        });
    }

    function loadVariantsByProduct(productId, selectedVariants) {
        $.get("{{ route('marketing.guidance.variants-by-product', ':id') }}".replace(':id', productId), function(variants) {
            var $variant = $('#product_variant_select');
            $variant.empty();
            variants.forEach(function(v) {
                $variant.append('<option value="' + v.id + '">' + v.display + '</option>');
            });
            
            if (selectedVariants.length > 0) {
                var selectedStrings = selectedVariants.map(function(id) { return String(id); });
                $variant.select2('destroy');
                $variant.val(selectedStrings);
                $variant.select2({ width: '100%', placeholder: 'Pilih varian produk...' });
            }
        });
    }

    var initialBrandId = {{ $guidance->brand_id ?? 'null' }};
    var initialCustomerId = {{ $guidance->customer_id ?? 'null' }};
    var initialProductId = {{ $guidance->product_id ?? 'null' }};

    if (initialBrandId) {
        loadCustomersByBrand(initialBrandId, initialCustomerId);
        loadProductsByBrand(initialBrandId, initialProductId);
        
        if (initialProductId && existingVariants.length > 0) {
            setTimeout(function() {
                loadVariantsByProduct(initialProductId, existingVariants);
            }, 500);
        }
    }

    $('#brand_id_select').on('change', function() {
        var brandId = $(this).val();
        $('#brand_id').val(brandId);
        $('#product_id_select').empty().append('<option value="">-- Pilih Produk --</option>');
        $('#product_id').val('');
        $('#no_bpom').val('');
        $('#product_variant_select').empty();
        loadCustomersByBrand(brandId);
        if (brandId) loadProductsByBrand(brandId);
    });

    $('#product_id_select').on('change', function() {
        var productId = $(this).val();
        $('#product_id').val(productId);
        $('#product_variant_select').empty();
        
        if (productId && allProducts[productId]) {
            $('#no_bpom').val(allProducts[productId].no_bpom || '');
            loadVariantsByProduct(productId, []);
        }
    });

    $('#customer_id_select').on('change', function() {
        $('#customer_id').val($(this).val());
    });

    $('#effective_date_input').on('change', function() {
        $('#effective_date').val($(this).val());
    });

    var $dropzone = $('#file-dropzone');
    var $fileInput = $('#guidance_file');
    
    function getFileIcon(fileName) {
        var ext = fileName.split('.').pop().toLowerCase();
        var icons = {
            'pdf': '<i class="fa fa-file-pdf-o" style="color: #d32f2f;"></i>',
            'doc': '<i class="fa fa-file-word-o" style="color: #2196f3;"></i>',
            'docx': '<i class="fa fa-file-word-o" style="color: #2196f3;"></i>',
            'xls': '<i class="fa fa-file-excel-o" style="color: #4caf50;"></i>',
            'xlsx': '<i class="fa fa-file-excel-o" style="color: #4caf50;"></i>',
            'jpg': '<i class="fa fa-file-image-o" style="color: #ff9800;"></i>',
            'jpeg': '<i class="fa fa-file-image-o" style="color: #ff9800;"></i>',
            'png': '<i class="fa fa-file-image-o" style="color: #ff9800;"></i>'
        };
        return icons[ext] || '<i class="fa fa-file"></i>';
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 B';
        var k = 1024;
        var sizes = ['B', 'KB', 'MB', 'GB'];
        var i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }

    function showPreview(file) {
        $('#file-preview-container').show();
        $('#file-preview-icon').html(getFileIcon(file.name));
        $('#file-preview-name').text(file.name);
        $('#file-preview-size').text(formatFileSize(file.size));
    }

    $dropzone.on('click', function() { $fileInput.click(); });
    $fileInput.on('change', function() {
        if (this.files && this.files[0]) showPreview(this.files[0]);
    });
    $('#file-remove-btn').on('click', function(e) {
        e.preventDefault();
        $('#file-preview-container').hide();
        $fileInput.val('');
    });

    $dropzone.on('dragover', function(e) {
        e.preventDefault();
        $(this).css({'border-color': '#28a745', 'background-color': '#e8f5e9'});
    }).on('dragleave', function(e) {
        e.preventDefault();
        $(this).css({'border-color': '#007bff', 'background-color': '#f8f9fa'});
    }).on('drop', function(e) {
        e.preventDefault();
        $(this).css({'border-color': '#007bff', 'background-color': '#f8f9fa'});
        var files = e.originalEvent.dataTransfer.files;
        if (files && files[0]) {
            $fileInput[0].files = files;
            showPreview(files[0]);
        }
    });

    $('#guidance-upload-form').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-save');
        var originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(res) {
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message }).then(() => {
                        window.location.href = res.redirect || '{{ route("marketing.guidance.index") }}';
                    });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menyimpan.', 'error');
                    $btn.prop('disabled', false).html(originalHtml);
                }
            },
            error: function(xhr) {
                var msg = 'Terjadi kesalahan.';
                if (xhr.status === 422) {
                    var errors = xhr.responseJSON.errors;
                    msg = 'Validasi Gagal:\n';
                    $.each(errors, function(key, val) {
                        msg += '- ' + val[0] + '\n';
                    });
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire('Error', msg, 'error');
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
    });
});
</script>
@endpush
