@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-body" style="padding: 30px;">
                <form id="guidance-form" method="POST"
                    action="{{ isset($guidance) ? route('marketing.guidance.update', $guidance->id) : route('marketing.guidance.store') }}">
                    @csrf
                    @if(isset($guidance)) @method('PUT') @endif

                    <!-- Hidden fields for backend -->
                    <input type="hidden" name="effective_date" id="effective_date" value="{{ old('effective_date', isset($guidance) && $guidance->effective_date ? $guidance->effective_date->format('Y-m-d') : ($effectiveDate ?? '')) }}">
                    <input type="hidden" name="brand_id" id="brand_id" value="{{ old('brand_id', $guidance->brand_id ?? '') }}">
                    <input type="hidden" name="customer_id" id="customer_id" value="{{ old('customer_id', $guidance->customer_id ?? '') }}">
                    <input type="hidden" name="product_id" id="product_id" value="{{ old('product_id', $guidance->product_id ?? '') }}">

                    <!-- Document Header (KOP) -->
                    <div style="border: 2px solid #333; padding: 0; margin-bottom: 30px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 70%; border-right: 2px solid #333; padding: 20px; text-align: center; vertical-align: middle;">
                                    <h3 style="margin: 0; font-size: 24px; font-weight: bold;">GUIDANCE KEMASAN</h3>
                                </td>
                                <td style="width: 30%; padding: 15px; vertical-align: top;">
                                    <table style="width: 100%; font-size: 12px;">
                                        <tr>
                                            <td style="padding: 3px 0; vertical-align: top; padding-top: 8px;"><strong>No. Dokumen</strong></td>
                                            <td style="padding: 3px 5px; vertical-align: top; padding-top: 8px;">:</td>
                                            <td style="padding: 3px 0;">
                                                <input type="text" name="doc_number" id="doc_number" class="form-control input-sm" style="font-size: 11px; height: 26px; padding: 4px 8px;" value="{{ old('doc_number', $guidance->doc_number ?? '') }}" required>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 3px 0; vertical-align: top; padding-top: 8px;"><strong>Tanggal Berlaku</strong></td>
                                            <td style="padding: 3px 5px; vertical-align: top; padding-top: 8px;">:</td>
                                            <td style="padding: 3px 0;">
                                                <input type="date" id="effective_date_input" class="form-control input-sm" style="font-size: 11px; height: 26px; padding: 4px 8px;" value="{{ old('effective_date', isset($guidance) && $guidance->effective_date ? $guidance->effective_date->format('Y-m-d') : ($effectiveDate ?? '')) }}">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Product Info with Form Inputs -->
                    <div style="margin-bottom: 30px;">
                        <div class="row">
                            <div class="col-md-2" style="padding-top: 7px;">
                                <strong>Nama Merek <span class="text-danger">*</span></strong>
                            </div>
                            <div class="col-md-1" style="padding-top: 7px; text-align: center;">
                                <strong>:</strong>
                            </div>
                            <div class="col-md-9">
                                <select id="brand_id_select" class="form-control select2" required style="width:100%;">
                                    <option value="">-- Pilih Brand --</option>
                                    @foreach($brands as $b)
                                        <option value="{{ $b->id }}" data-customer="{{ $b->customer?->full_name ?? '' }}" data-code="{{ $b->customer?->code_cust ?? '' }}" {{ (old('brand_id', $guidance->brand_id ?? '') == $b->id) ? 'selected' : '' }}>{{ $b->brand_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2" style="padding-top: 7px;">
                                <strong>Customer</strong>
                            </div>
                            <div class="col-md-1" style="padding-top: 7px; text-align: center;">
                                <strong>:</strong>
                            </div>
                            <div class="col-md-9">
                                <select id="customer_id_select" class="form-control select2" style="width:100%;">
                                    <option value="">-- Pilih Customer --</option>
                                </select>
                            </div>
                        </div>

                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2" style="padding-top: 7px;">
                                <strong>Nama Produk <span class="text-danger">*</span></strong>
                            </div>
                            <div class="col-md-1" style="padding-top: 7px; text-align: center;">
                                <strong>:</strong>
                            </div>
                            <div class="col-md-9">
                                <select id="product_id_select" class="form-control select2" required style="width:100%;">
                                    <option value="">-- Pilih Produk --</option>
                                </select>
                            </div>
                        </div>

                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-2" style="padding-top: 7px;">
                                <strong>Nomor Notifikasi</strong>
                            </div>
                            <div class="col-md-1" style="padding-top: 7px; text-align: center;">
                                <strong>:</strong>
                            </div>
                            <div class="col-md-9">
                                <input type="text" name="no_bpom" id="no_bpom" class="form-control" placeholder="Masukkan nomor BPOM" value="{{ old('no_bpom', $guidance->no_bpom ?? '') }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-section-title">
                        <i class="fa fa-cube"></i> 1. PRIMARY PACKAGING / KEMASAN PRIMER
                    </div>
                    <div style="border: 2px solid #333; margin-bottom: 10px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <th style="width: 30%; border-right: 2px solid #333; border-bottom: 2px solid #333; padding: 10px; text-align: center; background: #f5f5f5; font-weight: bold;">
                                    Gambar Kemasan Primer
                                </th>
                                <th style="width: 70%; border-bottom: 2px solid #333; padding: 10px; background: #f5f5f5; font-weight: bold;">
                                    Keterangan
                                </th>
                            </tr>
                        </table>
                        <div id="primary-packaging-rows">
                            <!-- Rows akan ditambahkan di sini -->
                        </div>
                    </div>
                    <button type="button" class="btn btn-success btn-sm" onclick="addPackagingBlock('primary')">
                        <i class="fa fa-plus"></i> Tambah Baris Primary Packaging
                    </button>

                    <div class="form-section-title" style="margin-top: 30px;">
                        <i class="fa fa-cubes"></i> 2. SECONDARY PACKAGING / KEMASAN LUAR
                    </div>
                    <div style="border: 2px solid #333; margin-bottom: 10px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <th style="width: 30%; border-right: 2px solid #333; border-bottom: 2px solid #333; padding: 10px; text-align: center; background: #f5f5f5; font-weight: bold;">
                                    Gambar Kemasan Sekunder
                                </th>
                                <th style="width: 70%; border-bottom: 2px solid #333; padding: 10px; background: #f5f5f5; font-weight: bold;">
                                    Keterangan
                                </th>
                            </tr>
                        </table>
                        <div id="secondary-packaging-rows">
                            <!-- Rows akan ditambahkan di sini -->
                        </div>
                    </div>
                    <button type="button" class="btn btn-success btn-sm" onclick="addPackagingBlock('secondary')">
                        <i class="fa fa-plus"></i> Tambah Baris Secondary Packaging
                    </button>

                    <div class="form-section-title" style="margin-top: 30px;">
                        <i class="fa fa-paint-brush"></i> 3. MARKING DESIGN / DESAIN PENANDAAN KEMASAN
                    </div>
                    <div id="marking-design-container" style="margin-bottom: 20px;"></div>
                    <button type="button" class="btn btn-success btn-sm" onclick="addMarkingSection()">
                        <i class="fa fa-plus"></i> Tambah Bagian Marking Design
                    </button>

                    <div class="form-section-title" style="margin-top: 30px;">
                        <i class="fa fa-sticky-note-o"></i> 4. ADDITIONAL NOTES / KETERANGAN
                    </div>
                    <div id="additional-notes-container"></div>
                    <button type="button" class="btn btn-success btn-sm" onclick="addNoteSection()"><i class="fa fa-plus"></i> Tambah Catatan</button>

                    <div class="form-section-title" style="margin-top: 30px;">
                        <i class="fa fa-pencil-square-o"></i> 5. SIGNATURES / TANDA TANGAN
                    </div>
                    <div id="signatures-container">
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-md-2"><strong>Tanda Tangan</strong></div>
                            <div class="col-md-3"><strong>Dibuat Oleh</strong></div>
                            <div class="col-md-3"><strong>Nama</strong></div>
                            <div class="col-md-2"><strong>Jabatan</strong></div>
                            <div class="col-md-1"><strong>Tanggal</strong></div>
                            <div class="col-md-1"></div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-success btn-sm" onclick="addSignature()" style="display:none;"><i class="fa fa-plus"></i> Tambah Tanda Tangan</button>

                    <div style="margin-top: 40px; padding-top: 30px; border-top: 2px solid #ddd;">
                        <div class="row">
                            <div class="col-md-12 text-center">
                                <button type="submit" id="btn-save" class="btn btn-primary btn-lg" style="min-width: 150px;"><i class="fa fa-save"></i> Simpan Dokumen</button>
                                <a href="{{ route('marketing.guidance.index') }}" class="btn btn-default btn-lg" style="min-width: 150px;"><i class="fa fa-arrow-left"></i> Batal</a>
                            </div>
                        </div>
                    </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="{{ asset('dist/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
<style>
    .form-section-title {
        font-size: 16px;
        font-weight: bold;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 2px solid #e0e0e0;
        color: #333;
    }
    
    @media print {
        .btn {
            display: none !important;
        }
    }
</style>
@endpush

@push('scripts')
<script src="{{ asset('dist/plugins/select2/js/select2.min.js') }}"></script>
<script>
let signatureDefaults = @json($signatureDefaults ?? []);
$(document).ready(function() {
    $('.select2').select2({ placeholder: 'Pilih...', allowClear: true, width: '100%', theme: 'bootstrap' });

    let allProducts = {};
    let allCustomers = {};
    let initialNoBpom = $('#no_bpom').val();
    let initialCustomerId = '{{ $guidance->customer_id ?? '' }}';
    let isInitProductChange = false;
    let isInitBrandChange = false;

    function loadCustomersByBrand(brandId, preserveCustomer) {
        const $customer = $('#customer_id_select');
        $customer.empty().append('<option value="">-- Pilih Customer --</option>');
        $('#customer_id').val('');

        if (!brandId) {
            return;
        }

        $.get("{{ route('marketing.guidance.customers-by-brand', ':id') }}".replace(':id', brandId), function(customers) {
            customers.forEach(function(c) {
                allCustomers[c.id] = c;
                $customer.append('<option value="' + c.id + '">' + (c.full_name || c.nama_customer || '') + '</option>');
            });

            if (preserveCustomer && initialCustomerId) {
                $customer.val(initialCustomerId).trigger('change');
            }
        });
    }

    $('#brand_id_select').on('change', function() {
        const brandId = $(this).val();
        
        $('#brand_id').val(brandId);
        
        const $product = $('#product_id_select');
        $product.empty().append('<option value="">-- Pilih Produk --</option>');
        $('#product_id').val('');
        $('#no_bpom').val('');

        loadCustomersByBrand(brandId, isInitBrandChange);

        if (!brandId) {
            $('#doc_number').val('');
            return;
        }

        @unless(isset($guidance))
        // Generate doc number otomatis hanya saat create
        $.get("{{ route('marketing.guidance.doc-number', ':id') }}".replace(':id', brandId), function(res) {
            if (res.doc_number) {
                $('#doc_number').val(res.doc_number);
            }
        });
        @endunless

        $.get("{{ route('marketing.guidance.products-by-brand', ':id') }}".replace(':id', brandId), function(products) {
            products.forEach(function(p) {
                allProducts[p.id] = p;
                $product.append('<option value="' + p.id + '">' + p.name + '</option>');
            });
            @if(isset($guidance))
                isInitProductChange = true;
                $product.val('{{ $guidance->product_id }}').trigger('change');
                isInitProductChange = false;
            @endif
        });
    });

    $('#product_id_select').on('change', function() {
        const productId = $(this).val();
        
        $('#product_id').val(productId);
        
        if (productId && allProducts[productId]) {
            var bpom = allProducts[productId].no_bpom || '';
            @if(isset($guidance))
            if (isInitProductChange && initialNoBpom) {
                $('#no_bpom').val(initialNoBpom);
            } else {
                $('#no_bpom').val(bpom);
            }
            @else
            $('#no_bpom').val(bpom);
            @endif
        }
    });

    $('#customer_id_select').on('change', function() {
        $('#customer_id').val($(this).val());
    });

    $('#effective_date_input').on('change', function() {
        const date = $(this).val();
        $('#effective_date').val(date);
    });

    @if(isset($guidance))
        // Set initial values for edit mode
        isInitBrandChange = true;
        $('#brand_id_select').trigger('change');
        isInitBrandChange = false;
        loadJSONData();
    @else
        loadDefaultTemplate();
    @endif

    // AJAX submit
    $('#guidance-form').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-save');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        var formData = new FormData(this);
        var url = $(this).attr('action');
        var method = $(this).find('input[name="_method"]').val() || 'POST';
        formData.append('_method', method);

        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(res) {
                if (res.success) {
                    window.location.href = res.redirect || '{{ route("marketing.guidance.index") }}';
                } else {
                    alert(res.message || 'Gagal menyimpan.');
                    $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Dokumen');
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    var errors = xhr.responseJSON.errors;
                    var msg = 'Validasi Gagal:\n';
                    $.each(errors, function(key, val) {
                        msg += '- ' + val[0] + '\n';
                    });
                    alert(msg);
                } else if (xhr.status === 403) {
                    alert('Akses ditolak.');
                } else {
                    alert('Terjadi kesalahan server. Silakan coba lagi.');
                }
                $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Dokumen');
            }
        });
    });
});

// Dynamic image preview delegation
$(document).on('change', 'input[type="file"].packaging-image-input', function() {
    const previewId = $(this).data('preview');
    previewImage(this, previewId);
});

function previewImage(input, previewId) {
    const preview = $('#' + previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.html('<img src="' + e.target.result + '" style="max-width: 100%; max-height: 300px;">');
        }
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.html('<span style="color: #999;">Belum ada gambar</span>');
    }
}

let primaryBlockCounter = 0;
let secondaryBlockCounter = 0;

// Template labels untuk each packaging type
const primaryTemplate = [
    { label: 'Jenis Kemasan', value: '' },
    { label: 'Bahan', value: '' },
    { label: 'Ukuran', value: '' },
    { label: 'Bagian Kemasan', value: '' }
];

const secondaryTemplate = [
    { label: 'Tipe', value: '' },
    { label: 'Bahan', value: '' },
    { label: 'Ukuran (p x l)', value: '' },
    { label: 'Warna', value: '' },
    { label: 'Posisi', value: '' }
];

function addPackagingBlock(type) {
    const counter = type === 'primary' ? ++primaryBlockCounter : ++secondaryBlockCounter;
    const containerId = type + '-packaging-rows';
    const previewId = type + '-image-preview-' + counter;
    const detailsId = type + '-details-container-' + counter;
    
    const html = `
        <table style="width: 100%; border-collapse: collapse;">
            <tr class="packaging-block" data-block-id="${counter}">
                <td style="width: 30%; border-right: 2px solid #333; border-top: 2px solid #333; padding: 15px; vertical-align: top; position: relative;">
                    <!-- Remove button -->
                    <button type="button" class="btn btn-danger btn-xs" onclick="removePackagingBlock(this)" style="position: absolute; top: 5px; right: 5px; z-index: 10;" title="Hapus Baris Ini">
                        <i class="fa fa-trash"></i>
                    </button>
                    <!-- Image Upload Area -->
                    <div style="text-align: center;">
                        <div id="${previewId}" style="min-height: 200px; border: 2px dashed #ccc; display: flex; align-items: center; justify-content: center; background: #fafafa; margin-bottom: 10px;">
                            <span style="color: #999;">Belum ada gambar</span>
                        </div>
                        <input type="file" name="${type}_images[]" accept="image/*" class="form-control input-sm packaging-image-input" data-preview="${previewId}" style="margin-bottom: 5px;">
                        <input type="hidden" name="${type}_image_paths[]" value="">
                        <small class="text-muted">Upload gambar kemasan ${type === 'primary' ? 'primer' : 'sekunder'}</small>
                    </div>
                </td>
                <td style="width: 70%; border-top: 2px solid #333; padding: 15px; vertical-align: top;">
                    <div id="${detailsId}" class="packaging-details-container" data-type="${type}" data-block="${counter}">
                        <!-- Label-Value pairs akan ditambahkan di sini -->
                    </div>
                    <button type="button" class="btn btn-success btn-xs" onclick="addPackagingDetail('${detailsId}', '${type}', ${counter})">
                        <i class="fa fa-plus"></i> Tambah Keterangan
                    </button>
                </td>
            </tr>
        </table>
    `;
    
    $('#' + containerId).append(html);
    
    // Auto-add template labels
    const template = type === 'primary' ? primaryTemplate : secondaryTemplate;
    template.forEach(function(item) {
        addPackagingDetail(detailsId, type, counter);
        const container = $('#' + detailsId);
        const lastRow = container.find('.packaging-detail-row').last();
        lastRow.find('input').val(item.label);
        lastRow.find('textarea').val(item.value);
    });
}

function removePackagingBlock(btn) {
    $(btn).closest('.packaging-block').closest('table').remove();
}

function addPackagingDetail(containerId, type, blockId) {
    const container = $('#' + containerId);
    const html = `
        <div class="packaging-detail-row" style="margin-bottom: 10px; padding: 8px; border-bottom: 1px solid #eee;">
            <div class="row">
                <div class="col-md-4">
                    <input type="text" name="${type}_labels[${blockId}][]" class="form-control input-sm" placeholder="Label" style="font-weight: 600;">
                </div>
                <div class="col-md-1" style="text-align: center; padding-top: 6px;">
                    <strong>:</strong>
                </div>
                <div class="col-md-6">
                    <textarea name="${type}_values[${blockId}][]" class="form-control input-sm" placeholder="Value" rows="2"></textarea>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.packaging-detail-row').remove()" title="Hapus">
                        <i class="fa fa-times"></i>
                    </button>
                </div>
            </div>
        </div>
    `;
    container.append(html);
}

function loadDefaultTemplate() {
    const data = @json($defaultTemplate);

    // Load primary packaging blocks
    if (data.primary_packaging && Array.isArray(data.primary_packaging)) {
        data.primary_packaging.forEach(function(block, index) {
            addPackagingBlockWithData('primary', block);
        });
    }

    // Load secondary packaging blocks
    if (data.secondary_packaging && Array.isArray(data.secondary_packaging)) {
        data.secondary_packaging.forEach(function(block, index) {
            addPackagingBlockWithData('secondary', block);
        });
    }

    if (data.marking_design) {
        data.marking_design.forEach(function(section) {
            addMarkingSection(section.section_title, section.details, section.images);
        });
    }

    if (data.additional_notes) {
        data.additional_notes.forEach(function(note) {
            addNoteSection(note.title, note.points);
        });
    }

    if (data.sample_approvals) {
        data.sample_approvals.forEach(function(sa) {
            addSampleApproval(sa.sample_type, sa.formula_code, sa.formula_date, sa.acc_date);
        });
    }

    if (data.signatures) {
        data.signatures.forEach(function(sig) {
            addSignature(sig.role, sig.name, sig.position, sig.date);
        });
    }
}

// Function to add packaging block with existing data (for loading)
function addPackagingBlockWithData(type, blockData) {
    const counter = type === 'primary' ? ++primaryBlockCounter : ++secondaryBlockCounter;
    const containerId = type + '-packaging-rows';
    const previewId = type + '-image-preview-' + counter;
    const detailsId = type + '-details-container-' + counter;
    const imgInputId = type + '-img-input-' + counter;
    
    const hasImage = blockData.image && blockData.image !== '';
    const imgTag = hasImage
        ? '<img src="{{ asset('storage') }}/' + blockData.image + '" style="max-width: 100%; max-height: 280px; object-fit: contain;">'
        : '<span style="color: #999;">Belum ada gambar</span>';
    
    const html = `
        <table style="width: 100%; border-collapse: collapse;">
            <tr class="packaging-block" data-block-id="${counter}">
                <td style="width: 30%; border-right: 2px solid #333; border-top: 2px solid #333; padding: 15px; vertical-align: top; position: relative;">
                    <button type="button" class="btn btn-danger btn-xs" onclick="removePackagingBlock(this)" style="position: absolute; top: 5px; right: 5px; z-index: 10;" title="Hapus Baris Ini">
                        <i class="fa fa-trash"></i>
                    </button>
                    <div style="text-align: center;">
                        <div id="${previewId}" style="min-height: 200px; border: 2px dashed #ccc; display: flex; align-items: center; justify-content: center; background: #fafafa; margin-bottom: 10px; overflow: hidden;">
                            ${imgTag}
                        </div>
                        <input type="file" id="${imgInputId}" name="${type}_images[]" accept="image/*" class="form-control input-sm packaging-image-input" data-preview="${previewId}" style="margin-bottom: 5px;">
                        <input type="hidden" name="${type}_image_paths[]" id="${previewId}-path" class="packaging-image-path" value="${blockData.image || ''}">
                        <small class="text-muted">Upload gambar kemasan ${type === 'primary' ? 'primer' : 'sekunder'}</small>
                    </div>
                </td>
                <td style="width: 70%; border-top: 2px solid #333; padding: 15px; vertical-align: top;">
                    <div id="${detailsId}" class="packaging-details-container" data-type="${type}" data-block="${counter}">
                    </div>
                    <button type="button" class="btn btn-success btn-xs" onclick="addPackagingDetail('${detailsId}', '${type}', ${counter})">
                        <i class="fa fa-plus"></i> Tambah Keterangan
                    </button>
                </td>
            </tr>
        </table>
    `;
    
    $('#' + containerId).append(html);

    $('#' + imgInputId).on('change', function() {
        const file = this.files[0];
        if (!file) return;
        const preview = $('#' + previewId);
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.html('<img src="' + e.target.result + '" style="max-width: 100%; max-height: 280px; object-fit: contain;">');
        };
        reader.readAsDataURL(file);
    });
    
    // Add details from blockData
    if (blockData && blockData.details && Array.isArray(blockData.details)) {
        blockData.details.forEach(function(detail) {
            addPackagingDetail(detailsId, type, counter);
            const container = $('#' + detailsId);
            const lastRow = container.find('.packaging-detail-row').last();
            lastRow.find('input').val(detail.label || '');
            lastRow.find('textarea').val(detail.value || '');
        });
    }
}

@if(isset($guidance))
function loadJSONData() {
    const data = @json($guidance);

    // Load primary packaging blocks
    if (data.primary_packaging && Array.isArray(data.primary_packaging)) {
        data.primary_packaging.forEach(function(block) {
            addPackagingBlockWithData('primary', block);
        });
    }

    // Load secondary packaging blocks
    if (data.secondary_packaging && Array.isArray(data.secondary_packaging)) {
        data.secondary_packaging.forEach(function(block) {
            addPackagingBlockWithData('secondary', block);
        });
    }

    if (data.marking_design) {
        data.marking_design.forEach(function(section) {
            addMarkingSection(section.section_title, section.details, section.images);
        });
    }

    if (data.additional_notes) {
        data.additional_notes.forEach(function(note) {
            addNoteSection(note.title, note.points);
        });
    }

    if (data.signatures && Array.isArray(data.signatures)) {
        data.signatures.forEach(function(sig) {
            addSignature(sig.role, sig.name, sig.position, sig.date, sig.signature_image);
        });
    }

    var existingRoles = $('#signatures-container .sig-row').map(function() {
        return $(this).find('.sig-role-input').val() ? $(this).find('.sig-role-input').val().trim() : '';
    }).get();
    var defaultSigs = @json($defaultTemplate);
    if (defaultSigs.signatures && Array.isArray(defaultSigs.signatures)) {
        defaultSigs.signatures.forEach(function(sig) {
            if (existingRoles.indexOf(String(sig.role)) === -1) {
                addSignature(sig.role, sig.name, sig.position, sig.date);
            }
        });
    }
}
@endif

function addMarkingSection(title, details, images) {
    const container = $('#marking-design-container');
    const sectionId = 'marking-section-' + Date.now();
    const imagesContainerId = 'marking-images-' + Date.now();
    
    const html = `
        <div class="marking-section" style="border: 2px solid #ddd; margin-bottom: 20px; background: #fff;">
            <!-- Header -->
            <div style="background: #f5f5f5; padding: 12px 15px; border-bottom: 2px solid #ddd;">
                <div class="row">
                    <div class="col-md-10">
                        <input type="text" name="marking_section_titles[]" class="form-control" placeholder="Nama Bagian (contoh: Untuk Depan, Untuk Belakang)" value="${title || ''}" style="font-weight: 600;">
                    </div>
                    <div class="col-md-2 text-right">
                        <button type="button" class="btn btn-danger btn-sm" onclick="$(this).closest('.marking-section').remove()" title="Hapus Section">
                            <i class="fa fa-trash"></i> Hapus Section
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Body -->
            <div style="padding: 20px;">
                <!-- Images Area -->
                <div style="margin-bottom: 20px;">
                    <h5 style="font-weight: 600; margin-bottom: 10px;"><i class="fa fa-image"></i> Gambar Marking Design</h5>
                    <div id="${imagesContainerId}" class="marking-images-container" style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 10px;">
                        <!-- Images will be added here -->
                    </div>
                    <button type="button" class="btn btn-info btn-xs" onclick="addMarkingImage('${imagesContainerId}')">
                        <i class="fa fa-plus"></i> Tambah Gambar
                    </button>
                </div>
                
                <hr>
                
                <!-- Details/Keterangan Area -->
                <div>
                    <h5 style="font-weight: 600; margin-bottom: 10px;"><i class="fa fa-list"></i> Keterangan</h5>
                    <input type="hidden" name="marking_section_counts[]" class="marking-section-count" value="0">
                    <div class="marking-details-container">
                        <!-- Details will be added here -->
                    </div>
                    <button type="button" class="btn btn-success btn-xs" onclick="addMarkingDetail(this)">
                        <i class="fa fa-plus"></i> Tambah Keterangan
                    </button>
                </div>
            </div>
        </div>
    `;
    container.append(html);

    const section = container.find('.marking-section').last();
    
    // Load existing details
    if (details && Array.isArray(details)) {
        details.forEach(function(d) {
            addMarkingDetail(section.find('.btn-success')[0], d.label, d.value);
        });
    }
    
    // Load existing images (if any)
    if (images && Array.isArray(images)) {
        images.forEach(function(img) {
            if (img) {
                addMarkingImageWithData(imagesContainerId, img);
            } else {
                addMarkingImage(imagesContainerId);
            }
        });
    }
}

function addMarkingImage(containerId) {
    const container = $('#' + containerId);
    const section = container.closest('.marking-section');
    const sectionIdx = $('#marking-design-container > .marking-section').index(section);
    const imageId = 'img-preview-' + Date.now();
    
    const html = `
        <div class="marking-image-item" style="position: relative; border: 2px dashed #ccc; padding: 10px; background: #fafafa; width: 200px;">
            <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.marking-image-item').remove()" style="position: absolute; top: 5px; right: 5px; z-index: 10;" title="Hapus Gambar">
                <i class="fa fa-times"></i>
            </button>
            <div id="${imageId}" style="width: 180px; height: 180px; display: flex; align-items: center; justify-content: center; margin-bottom: 8px; overflow: hidden;">
                <span style="color: #999; font-size: 11px;">Belum ada gambar</span>
            </div>
            <input type="file" name="marking_images[${sectionIdx}][]" accept="image/*" class="form-control input-sm marking-image-input" data-preview="${imageId}" style="font-size: 11px;">
            <input type="hidden" name="marking_image_paths[${sectionIdx}][]" class="marking-image-path" value="">
        </div>
    `;
    container.append(html);
}

function addMarkingImageWithData(containerId, imgPath) {
    addMarkingImage(containerId);
    const container = $('#' + containerId);
    const item = container.find('.marking-image-item').last();
    const thumb = item.find('div[id^="img-preview-"]');
    const pathInput = item.find('.marking-image-path');
    thumb.html('<img src="{{ asset('storage') }}/' + imgPath + '" style="max-width: 100%; max-height: 100%; object-fit: contain;">');
    pathInput.val(imgPath);
}

// Event delegation for marking image preview
$(document).on('change', 'input.marking-image-input', function() {
    const previewId = $(this).data('preview');
    const preview = $('#' + previewId);
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.html('<img src="' + e.target.result + '" style="max-width: 100%; max-height: 100%; object-fit: contain;">');
        }
        reader.readAsDataURL(this.files[0]);
    }
});

function addMarkingDetail(btn, label, value) {
    const section = $(btn).closest('.marking-section');
    const container = section.find('.marking-details-container');
    const countInput = section.find('.marking-section-count');
    countInput.val(parseInt(countInput.val() || 0) + 1);
    
    const html = `
        <div class="marking-detail-row" style="margin-bottom: 10px; padding: 8px; border-bottom: 1px solid #eee;">
            <div class="row">
                <div class="col-md-4">
                    <input type="text" name="marking_detail_labels[]" class="form-control input-sm" placeholder="Label (contoh: Tipe, Finishing)" value="${label || ''}" style="font-weight: 600;">
                </div>
                <div class="col-md-1" style="text-align: center; padding-top: 6px;">
                    <strong>:</strong>
                </div>
                <div class="col-md-6">
                    <textarea name="marking_detail_values[]" class="form-control input-sm" placeholder="Value" rows="2">${value || ''}</textarea>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.marking-detail-row').remove(); updateMarkingCount(this)" title="Hapus">
                        <i class="fa fa-times"></i>
                    </button>
                </div>
            </div>
        </div>
    `;
    container.append(html);
}

function updateMarkingCount(el) {
    const section = $(el).closest('.marking-section');
    const countInput = section.find('.marking-section-count');
    countInput.val(Math.max(0, parseInt(countInput.val() || 0) - 1));
}

function addNoteSection(title, points) {
    const container = $('#additional-notes-container');
    const html = `
        <div class="note-section panel panel-default" style="margin-bottom:10px;">
            <div class="panel-heading">
                <div class="row">
                    <div class="col-md-10">
                        <input type="text" name="note_titles[]" class="form-control input-sm" placeholder="Judul Catatan" value="${title || ''}">
                    </div>
                    <div class="col-md-2 text-right">
                        <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.note-section').remove()"><i class="fa fa-trash"></i> Hapus</button>
                    </div>
                </div>
            </div>
            <div class="panel-body">
                <input type="hidden" name="note_section_counts[]" class="note-section-count" value="0">
                <div class="note-points-container"></div>
                <button type="button" class="btn btn-default btn-xs" onclick="addNotePoint(this)"><i class="fa fa-plus"></i> Poin</button>
            </div>
        </div>
    `;
    container.append(html);

    if (points) {
        const section = container.find('.note-section').last();
        points.forEach(function(p) {
            addNotePoint(section.find('.btn-default')[0], p);
        });
    }
}

function addNotePoint(btn, value) {
    const section = $(btn).closest('.note-section');
    const container = section.find('.note-points-container');
    const countInput = section.find('.note-section-count');
    countInput.val(parseInt(countInput.val() || 0) + 1);
    const html = `
        <div class="input-group" style="margin-bottom:4px;">
            <input type="text" name="note_points[]" class="form-control input-sm" placeholder="Poin catatan" value="${value || ''}">
            <span class="input-group-btn">
                <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.input-group').remove(); updateNoteCount(this)"><i class="fa fa-times"></i></button>
            </span>
        </div>
    `;
    container.append(html);
}

function updateNoteCount(el) {
    const section = $(el).closest('.note-section');
    const countInput = section.find('.note-section-count');
    countInput.val(Math.max(0, parseInt(countInput.val() || 0) - 1));
}

function addSampleApproval(sampleType, formulaCode, formulaDate, accDate) {
    const container = $('#sample-approvals-container');
    const html = `
        <div class="row sa-row" style="margin-bottom:6px;">
            <div class="col-md-3">
                <input type="text" name="sa_sample_types[]" class="form-control input-sm" placeholder="Tipe Sampel" value="${sampleType || ''}">
            </div>
            <div class="col-md-3">
                <input type="text" name="sa_formula_codes[]" class="form-control input-sm" placeholder="Kode Formula" value="${formulaCode || ''}">
            </div>
            <div class="col-md-2">
                <input type="date" name="sa_formula_dates[]" class="form-control input-sm" value="${formulaDate || ''}">
            </div>
            <div class="col-md-2">
                <input type="date" name="sa_acc_dates[]" class="form-control input-sm" value="${accDate || ''}">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.sa-row').remove()"><i class="fa fa-times"></i></button>
            </div>
        </div>
    `;
    container.append(html);
}

function addSignature(role, name, position, date, signatureImage) {
    if ((role === 'Dibuat Oleh' || role === '') && signatureDefaults) {
        if (!name) name = signatureDefaults.name || '';
        if (!position) position = signatureDefaults.position || '';
        if (!date) date = signatureDefaults.date || '';
        if (!signatureImage) signatureImage = signatureDefaults.signature_image || '';
    }

    const container = $('#signatures-container');
    const sigId = 'sig-' + Date.now();
    const isMaker = role === 'Dibuat Oleh';
    const hasSig = signatureImage && signatureImage.trim() !== '';
    const sigPreview = hasSig
        ? '<img src="{{ asset('storage') }}/' + signatureImage + '" style="max-width:100%; max-height:100%; object-fit:contain;">'
        : '<span style="color:#999;font-size:10px;">Tanda Tangan</span>';

    const sigClick = isMaker ? '' : `onclick="document.getElementById('sig-input-${sigId}').click()"`;
    const sigCursor = isMaker ? 'cursor:default;' : 'cursor:pointer;';
    const sigFileDisabled = isMaker ? ' disabled' : '';

    const html = `
        <div class="row sig-row" style="margin-bottom:10px; padding:10px; border:1px solid #eee; border-radius:4px;">
            <div class="col-md-2 text-center" style="padding-top:5px;">
                <div id="sig-preview-${sigId}" style="width:100px; height:50px; border:1px dashed #ccc; display:flex; align-items:center; justify-content:center; background:#fafafa; border-radius:3px; margin:0 auto 4px; overflow:hidden; ${sigCursor}" ${sigClick}>
                    ${sigPreview}
                </div>
                <input type="file" id="sig-input-${sigId}" accept="image/*" style="display:none;"${sigFileDisabled}>
                <input type="hidden" name="sig_images[]" class="sig-image-path" value="${signatureImage || ''}">
            </div>
            <div class="col-md-3">
                <input type="text" name="sig_roles[]" class="form-control input-sm sig-role-input" placeholder="Dibuat Oleh" value="${role || ''}" onclick="this.select()" readonly>
            </div>
            <div class="col-md-3">
                <input type="text" name="sig_names[]" class="form-control input-sm" placeholder="Nama" value="${name || ''}">
            </div>
            <div class="col-md-2">
                <input type="text" name="sig_positions[]" class="form-control input-sm" placeholder="Jabatan" value="${position || ''}">
            </div>
            <div class="col-md-1">
                <input type="date" name="sig_dates[]" class="form-control input-sm" value="${date || ''}">
            </div>
            <div class="col-md-1"></div>
        </div>
    `;
    container.append(html);

    // Image upload preview
    $('#' + 'sig-input-' + sigId).on('change', function() {
        const file = this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function(e) {
            $('#sig-preview-' + sigId).html('<img src="' + e.target.result + '" style="max-width:100%; max-height:100%; object-fit:contain;">');
        };
        reader.readAsDataURL(file);
    });
}
</script>
@endpush
