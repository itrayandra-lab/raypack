@extends('layouts.admin.app')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" />
<style>
.product-item { margin-bottom: 20px; }
.netto-item { margin-bottom: 10px; }
.select2-container { width: 100% !important; }
#productsTable td { vertical-align: middle; }
#productsTable input, #productsTable select, #productsTable textarea { font-size: 12px; }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-inverse">
            <div class="panel-heading">
                <h4 class="panel-title" style="display: inline-block;">{{ $page }}</h4>
                <span class="label label-primary pull-right" style="font-size: 14px; padding: 8px 12px; margin-top: 2px;">{{ $bpom->code }}</span>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Customer</label>
                            <input type="text" class="form-control" value="{{ $bpom->brand->customer->nama_customer }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Brand</label>
                            <input type="text" class="form-control" value="{{ $bpom->brand->brand_name }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Tanggal Pengajuan</label>
                            <input type="text" class="form-control" value="{{ $bpom->request_date->format('d/m/Y') }}" readonly>
                        </div>
                    </div>
                </div>

                <hr>

                <div class="row">
                    <div class="col-md-12">
                        <h4>Produk <span class="text-danger">*</span></h4>
                        <button type="button" class="btn btn-success btn-sm" id="addProduct" style="margin-bottom: 15px;">
                            <i class="fa fa-plus"></i> Tambah Produk
                        </button>
                        <div class="table-responsive">
                            <table class="table table-bordered" id="productsTable">
                                <thead>
                                    <tr>
                                        <th width="3%">No</th>
                                        <th width="25%">Penamaan Dalam Notifikasi</th>
                                        <th width="15%">Netto</th>
                                        <th width="15%">Kemasan Primer</th>
                                        <th width="15%">Kemasan Sekunder</th>
                                        <th width="10%">Bentuk</th>
                                        <th width="10%">Warna</th>
                                        <th width="7%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="productsContainer">
                                    @foreach($bpom->products as $index => $product)
                                    <tr class="product-item">
                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td>
                                            <strong>{{ $bpom->brand->brand_name }} {{ $product->product_name }}</strong><br>
                                            <small class="text-muted">{{ $product->formula->formula_no }}</small>
                                        </td>
                                        <td>
                                            @foreach($product->nettos as $netto)
                                                {{ rtrim(rtrim(number_format($netto->netto_value, 2, '.', ''), '0'), '.') }} {{ $netto->uom->symbol }}{{ !$loop->last ? ', ' : '' }}
                                            @endforeach
                                        </td>
                                        <td>
                                            @php
                                                $primerPackagings = $product->packagingTypes->whereIn('type', ['Packaging Primer', 'Primary']);
                                            @endphp
                                            {{ $primerPackagings->pluck('package_name')->join(', ') ?: '-' }}
                                        </td>
                                        <td>
                                            @php
                                                $sekunderPackagings = $product->packagingTypes->whereIn('type', ['Packaging Sekunder', 'Packaging Features']);
                                            @endphp
                                            {{ $sekunderPackagings->pluck('package_name')->join(', ') ?: '-' }}
                                        </td>
                                        <td>{{ $product->product_form ?: '-' }}</td>
                                        <td>{{ $product->product_color ?: '-' }}</td>
                                        <td class="text-center">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                                    <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-right">
                                                    <li>
                                                        <a href="javascript:void(0);" class="editProduct" 
                                                            data-id="{{ $product->id }}"
                                                            data-formula-id="{{ $product->formula_id }}"
                                                            data-formula-text="{{ $product->formula->formula_no }} - {{ $product->formula->product_name }}"
                                                            data-product-name="{{ $product->product_name }}"
                                                            data-product-form="{{ $product->product_form }}"
                                                            data-product-color="{{ $product->product_color }}"
                                                            data-primer-ids="{{ $primerPackagings->pluck('id')->join(',') }}"
                                                            data-sekunder-ids="{{ $sekunderPackagings->pluck('id')->join(',') }}"
                                                            data-nettos="{{ json_encode($product->nettos->map(function($n) { return ['value' => $n->netto_value, 'uom_id' => $n->uom_id]; })) }}">
                                                            <i class="fa fa-edit text-warning"></i> Edit
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a href="javascript:void(0);" class="deleteProduct" data-id="{{ $product->id }}">
                                                            <i class="fa fa-trash text-danger"></i> Hapus
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="form-group mt-3">
                    <a href="{{ route('marketing.bpom.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="productModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog" role="document" style="width: 90%; max-width: 1200px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">Tambah Produk</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Pilih Formulasi <span class="text-danger">*</span></label>
                                    <select id="modal_formula_select" class="form-control" style="width: 100%;">
                                        <option value="">Cari formula...</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Penamaan Dalam Notifikasi BPOM <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-addon" id="brand_name_prefix" style="min-width: 100px; font-weight: bold;">{{ $bpom->brand->brand_name }}</span>
                                        <input type="text" id="modal_product_name" class="form-control" placeholder="Nama produk akan terisi otomatis">
                                    </div>
                                    <small class="text-muted">Nama brand akan otomatis ditambahkan di depan</small>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Kemasan Primer <span class="text-danger">*</span></label>
                                    <div id="modal_packaging_primer_container" class="well well-sm" style="max-height: 200px; overflow-y: auto; padding: 10px;">
                                        <p class="text-muted">Pilih formulasi terlebih dahulu</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Kemasan Sekunder</label>
                                    <div id="modal_packaging_sekunder_container" class="well well-sm" style="max-height: 200px; overflow-y: auto; padding: 10px;">
                                        <p class="text-muted">Pilih formulasi terlebih dahulu</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Bentuk</label>
                                    <select id="modal_product_form" class="form-control" style="width: 100%;">
                                        <option value="">Pilih Bentuk</option>
                                        @foreach(form_types() as $form)
                                        <option value="{{ $form }}">{{ $form }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Warna</label>
                                    <input type="text" id="modal_product_color" class="form-control" placeholder="Contoh: Putih, Bening">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Netto <span class="text-danger">*</span></label>
                            <div id="modal_netto_container" style="max-height: 400px; overflow-y: auto; margin-bottom: 10px;"></div>
                            <button type="button" class="btn btn-success btn-xs" id="modal_add_netto">
                                <i class="fa fa-plus"></i> Tambah Netto
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="saveProduct">Simpan</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let productIndex = {{ $bpom->products->count() }};
let currentModalData = {};
let editingProductId = null;
const bpomId = {{ $bpom->id }};
const brandId = {{ $bpom->brand_id }};
const requestDate = '{{ $bpom->request_date->format('Y-m-d') }}';

$(document).ready(function() {
    $('#addProduct').on('click', function() {
        editingProductId = null;
        openProductModal();
    });

    $(document).on('click', '.editProduct', function() {
        editingProductId = $(this).data('id');
        const formulaId = $(this).data('formula-id');
        const formulaText = $(this).data('formula-text');
        const productName = $(this).data('product-name');
        const productForm = $(this).data('product-form');
        const productColor = $(this).data('product-color');
        const primerIds = $(this).data('primer-ids') ? $(this).data('primer-ids').toString().split(',') : [];
        const sekunderIds = $(this).data('sekunder-ids') ? $(this).data('sekunder-ids').toString().split(',') : [];
        const nettos = $(this).data('nettos');
        
        openProductModal(formulaId, formulaText, productName, productForm, productColor, primerIds, sekunderIds, nettos);
    });

    $('#modal_add_netto').on('click', function() {
        addModalNettoRow();
    });

    $(document).on('click', '.modal-remove-netto', function() {
        $(this).closest('.modal-netto-item').remove();
    });

    $(document).on('change', '.primer-checkbox, .sekunder-checkbox', function() {
        const parent = $(this).closest('.packaging-item');
        if ($(this).is(':checked')) {
            parent.css({
                'background-color': '#d4edda',
                'padding': '5px',
                'border-radius': '3px'
            });
        } else {
            parent.css({
                'background-color': 'transparent',
                'padding': '5px'
            });
        }
    });

    $('#modal_formula_select').select2({
        dropdownParent: $('#productModal'),
        placeholder: 'Cari formula...',
        allowClear: true,
        ajax: {
            url: "{{ route('marketing.bpom.search-formula') }}",
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return { q: params.term };
            },
            processResults: function(data) {
                return { results: data.results };
            }
        }
    });

    $('#modal_product_form').select2({
        dropdownParent: $('#productModal'),
        placeholder: 'Pilih Bentuk',
        allowClear: true
    });

    $('#modal_formula_select').on('change', function() {
        const formulaId = $(this).val();
        
        if (formulaId) {
            $.get("{{ route('marketing.bpom.formula-details') }}", { formula_id: formulaId }, function(response) {
                $('#modal_product_name').val(response.product_name);
                $('#modal_product_form').val(response.product_form).trigger('change');
                $('#modal_product_color').val(response.product_color);
                
                let primerHtml = '';
                if (response.primary_packagings && response.primary_packagings.length > 0) {
                    response.primary_packagings.forEach(function(pkg) {
                        const checkedAttr = pkg.checked ? 'checked' : '';
                        const bgClass = pkg.checked ? 'background-color: #d4edda; padding: 5px; border-radius: 3px;' : 'padding: 5px;';
                        primerHtml += `
                            <div style="margin-bottom: 5px; ${bgClass}" class="packaging-item">
                                <input type="checkbox" class="primer-checkbox" value="${pkg.id}" ${checkedAttr} id="primer_${pkg.id}">
                                <label for="primer_${pkg.id}" style="margin-left: 5px; margin-bottom: 0; font-weight: normal; cursor: pointer;">${pkg.name}</label>
                            </div>
                        `;
                    });
                } else {
                    primerHtml = '<p class="text-muted">Tidak ada kemasan primer tersedia</p>';
                }
                $('#modal_packaging_primer_container').html(primerHtml);
                
                let sekunderHtml = '';
                if (response.secondary_packagings && response.secondary_packagings.length > 0) {
                    response.secondary_packagings.forEach(function(pkg) {
                        const checkedAttr = pkg.checked ? 'checked' : '';
                        const bgClass = pkg.checked ? 'background-color: #d4edda; padding: 5px; border-radius: 3px;' : 'padding: 5px;';
                        sekunderHtml += `
                            <div style="margin-bottom: 5px; ${bgClass}" class="packaging-item">
                                <input type="checkbox" class="sekunder-checkbox" value="${pkg.id}" ${checkedAttr} id="sekunder_${pkg.id}">
                                <label for="sekunder_${pkg.id}" style="margin-left: 5px; margin-bottom: 0; font-weight: normal; cursor: pointer;">${pkg.name}</label>
                            </div>
                        `;
                    });
                } else {
                    sekunderHtml = '<p class="text-muted">Tidak ada kemasan sekunder tersedia</p>';
                }
                $('#modal_packaging_sekunder_container').html(sekunderHtml);
                
                currentModalData = response;
            });
        } else {
            $('#modal_product_name').val('');
            $('#modal_product_form').val('');
            $('#modal_product_color').val('');
            $('#modal_packaging_primer_container').html('<p class="text-muted">Pilih formulasi terlebih dahulu</p>');
            $('#modal_packaging_sekunder_container').html('<p class="text-muted">Pilih formulasi terlebih dahulu</p>');
            currentModalData = {};
        }
    });

    $('#saveProduct').on('click', function() {
        const formulaId = $('#modal_formula_select').val();
        const productName = $('#modal_product_name').val();
        const productForm = $('#modal_product_form').val();
        const productColor = $('#modal_product_color').val();
        
        const primerIds = [];
        const primerNames = [];
        $('.primer-checkbox:checked').each(function() {
            primerIds.push($(this).val());
            primerNames.push($(this).parent().text().trim());
        });
        
        const sekunderIds = [];
        const sekunderNames = [];
        $('.sekunder-checkbox:checked').each(function() {
            sekunderIds.push($(this).val());
            sekunderNames.push($(this).parent().text().trim());
        });
        
        if (!formulaId || !productName) {
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian!',
                text: 'Formulasi dan nama produk harus diisi!'
            });
            return;
        }

        if (primerIds.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian!',
                text: 'Kemasan primer harus dipilih minimal 1!'
            });
            return;
        }

        const nettos = [];
        $('#modal_netto_container .modal-netto-item').each(function() {
            const value = $(this).find('.netto-value').val();
            const uomId = $(this).find('.netto-uom').val();
            if (value && uomId) {
                nettos.push({ value: value, uom_id: uomId });
            }
        });

        if (nettos.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian!',
                text: 'Minimal 1 netto harus diisi!'
            });
            return;
        }

        const formulaText = $('#modal_formula_select').select2('data')[0].text;
        
        const saveBtn = $(this);
        saveBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        
        const url = editingProductId 
            ? "{{ url('portal/marketing/bpom-update-product') }}/" + editingProductId
            : "{{ route('marketing.bpom.store-product') }}";
        const method = editingProductId ? 'PUT' : 'POST';
        
        $.ajax({
            url: url,
            method: method,
            data: {
                _token: '{{ csrf_token() }}',
                bpom_id: bpomId,
                brand_id: brandId,
                request_date: requestDate,
                formula_id: formulaId,
                product_name: productName,
                product_form: productForm,
                product_color: productColor,
                packaging_primer: primerIds,
                packaging_sekunder: sekunderIds,
                nettos: nettos
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: editingProductId ? 'Produk berhasil diupdate' : 'Produk berhasil ditambahkan',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(function() {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: response.message || 'Gagal menyimpan produk'
                    });
                    saveBtn.prop('disabled', false).html('Simpan');
                }
            },
            error: function(xhr) {
                let errorMsg = 'Terjadi kesalahan saat menyimpan produk';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: errorMsg
                });
                saveBtn.prop('disabled', false).html('Simpan');
            }
        });
    });

    $(document).on('click', '.deleteProduct', function() {
        const productId = $(this).data('id');
        const row = $(this).closest('tr');
        
        Swal.fire({
            title: 'Hapus Produk?',
            text: 'Produk yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/marketing/bpom-delete-product') }}/" + productId,
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Terhapus!',
                                text: 'Produk berhasil dihapus',
                                showConfirmButton: false,
                                timer: 1500
                            }).then(function() {
                                row.remove();
                                updateRowNumbers();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message || 'Gagal menghapus produk'
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Terjadi kesalahan saat menghapus produk'
                        });
                    }
                });
            }
        });
    });
});

function openProductModal(formulaId = null, formulaText = null, productName = null, productForm = null, productColor = null, primerIds = [], sekunderIds = [], nettos = null) {
    resetModal();
    
    if (formulaId) {
        $('.modal-title').text('Edit Produk');
        
        const newOption = new Option(formulaText, formulaId, true, true);
        $('#modal_formula_select').append(newOption).trigger('change');
        
        $('#modal_product_name').val(productName);
        $('#modal_product_form').val(productForm).trigger('change');
        $('#modal_product_color').val(productColor);
        
        $.get("{{ route('marketing.bpom.formula-details') }}", { formula_id: formulaId }, function(response) {
            let primerHtml = '';
            if (response.primary_packagings && response.primary_packagings.length > 0) {
                response.primary_packagings.forEach(function(pkg) {
                    const isChecked = primerIds.includes(pkg.id.toString());
                    const checkedAttr = isChecked ? 'checked' : '';
                    const bgClass = isChecked ? 'background-color: #d4edda; padding: 5px; border-radius: 3px;' : 'padding: 5px;';
                    primerHtml += `
                        <div style="margin-bottom: 5px; ${bgClass}" class="packaging-item">
                            <input type="checkbox" class="primer-checkbox" value="${pkg.id}" ${checkedAttr} id="primer_${pkg.id}">
                            <label for="primer_${pkg.id}" style="margin-left: 5px; margin-bottom: 0; font-weight: normal; cursor: pointer;">${pkg.name}</label>
                        </div>
                    `;
                });
            }
            $('#modal_packaging_primer_container').html(primerHtml);
            
            let sekunderHtml = '';
            if (response.secondary_packagings && response.secondary_packagings.length > 0) {
                response.secondary_packagings.forEach(function(pkg) {
                    const isChecked = sekunderIds.includes(pkg.id.toString());
                    const checkedAttr = isChecked ? 'checked' : '';
                    const bgClass = isChecked ? 'background-color: #d4edda; padding: 5px; border-radius: 3px;' : 'padding: 5px;';
                    sekunderHtml += `
                        <div style="margin-bottom: 5px; ${bgClass}" class="packaging-item">
                            <input type="checkbox" class="sekunder-checkbox" value="${pkg.id}" ${checkedAttr} id="sekunder_${pkg.id}">
                            <label for="sekunder_${pkg.id}" style="margin-left: 5px; margin-bottom: 0; font-weight: normal; cursor: pointer;">${pkg.name}</label>
                        </div>
                    `;
                });
            }
            $('#modal_packaging_sekunder_container').html(sekunderHtml);
        });
        
        if (nettos && nettos.length > 0) {
            nettos.forEach(function(netto) {
                const nettoValue = parseFloat(netto.value);
                const formattedValue = nettoValue % 1 === 0 ? nettoValue.toFixed(0) : nettoValue.toString();
                addModalNettoRow(formattedValue, netto.uom_id);
            });
        } else {
            addModalNettoRow();
        }
    } else {
        $('.modal-title').text('Tambah Produk');
        addModalNettoRow();
    }
    
    $('#productModal').modal('show');
}

function resetModal() {
    $('#modal_formula_select').val(null).trigger('change');
    $('#modal_product_name').val('');
    $('#modal_product_form').val(null).trigger('change');
    $('#modal_product_color').val('');
    $('#modal_packaging_primer_container').html('<p class="text-muted">Pilih formulasi terlebih dahulu</p>');
    $('#modal_packaging_sekunder_container').html('<p class="text-muted">Pilih formulasi terlebih dahulu</p>');
    $('#modal_netto_container').empty();
    currentModalData = {};
}

function addModalNettoRow(value = '', uomId = '') {
    const nettoId = 'netto_uom_' + Date.now();
    const html = `
        <div class="modal-netto-item mb-2" style="display: flex; gap: 5px; align-items: center;">
            <input type="number" step="0.01" class="form-control netto-value" placeholder="Nilai" required style="flex: 0 0 35%;" value="${value}">
            <select class="form-control netto-uom" id="${nettoId}" required style="flex: 0 0 55%;">
                <option value="">Pilih UOM</option>
                @foreach($uoms as $uom)
                    <option value="{{ $uom->id }}" ${uomId == '{{ $uom->id }}' ? 'selected' : ''}>{{ $uom->name }} ({{ $uom->symbol }})</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-danger btn-xs modal-remove-netto" style="flex: 0 0 auto;">
                <i class="fa fa-times"></i>
            </button>
        </div>
    `;
    $('#modal_netto_container').append(html);
    $(`#${nettoId}`).select2({
        dropdownParent: $('#productModal'),
        placeholder: 'Pilih UOM',
        allowClear: true
    });
}

function updateRowNumbers() {
    $('#productsContainer tr').each(function(index) {
        $(this).find('td:first').text(index + 1);
    });
}
</script>
@endpush
