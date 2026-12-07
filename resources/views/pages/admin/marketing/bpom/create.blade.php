@extends('layouts.admin.app')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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
                <span id="bpom_code_display" class="label label-primary pull-right" style="font-size: 14px; padding: 8px 12px; margin-top: 2px;">-</span>
            </div>
            <div class="panel-body">
                <form id="bpomForm" action="{{ route('marketing.bpom.store') }}" method="POST">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Customer <span class="text-danger">*</span></label>
                                <select name="customer_id" id="customer_id" class="form-control" required>
                                    <option value="">Pilih Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}">{{ $customer->nama_customer }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Brand <span class="text-danger">*</span></label>
                                <select name="brand_id" id="brand_id" class="form-control" required disabled>
                                    <option value="">Pilih Brand</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Pengajuan <span class="text-danger">*</span></label>
                                <input type="date" name="request_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-12">
                            <h4>Produk <span class="text-danger">*</span></h4>
                            <button type="button" class="btn btn-success btn-sm" id="addProduct" style="margin-bottom: 15px;" disabled>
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
                </form>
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
                                        <span class="input-group-addon" id="brand_name_prefix" style="min-width: 100px; font-weight: bold; text-transform: uppercase;">-</span>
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

{{-- Modal pilih produk dari PO untuk pengajuan BPOM --}}
<div class="modal fade" id="poProductsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document" style="width: 90%; max-width: 1000px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-check-square-o"></i> Pilih Produk yang Akan Diajukan ke BPOM</h4>
                <small class="text-muted" id="poProductsSource"></small>
            </div>
            <div class="modal-body">
                <div class="alert alert-info" style="margin-bottom: 10px;">
                    <i class="fa fa-info-circle"></i>
                    Produk diambil dari PO. Uncheck produk yang tidak ingin diajukan ke BPOM.
                </div>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-bordered table-hover" id="poProductsTable">
                        <thead>
                            <tr>
                                <th width="4%" class="text-center">
                                    <input type="checkbox" id="poProductsCheckAll" checked>
                                </th>
                                <th width="40%">Formulasi</th>
                                <th width="31%">Nama Produk</th>
                                <th width="25%">Netto</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="processPoProducts">
                    <i class="fa fa-check"></i> Proses Produk Terpilih
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
let productIndex = 0;
let currentModalData = {};
let selectedBrandName = '';
let customerBrandsRequest = null;
let nettoRowCounter = 0;

let poPrefillData = null;
let poSelectedProducts = [];
let poQueueIndex = 0;
let poQueueBpomId = null;
let poQueueActive = false;

function escHtml(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function loadBrandsForCustomer(customerId) {
    const $brand = $('#brand_id');

    $brand.prop('disabled', true).html('<option value="">Loading...</option>');
    $('#bpom_code_display').text('-');
    $('#addProduct').prop('disabled', true);

    if (!customerId) {
        $brand.html('<option value="">Pilih Brand</option>').prop('disabled', true);
        return $.Deferred().resolve().promise();
    }

    return $.get("{{ route('marketing.bpom.brands-by-customer') }}", { customer_id: customerId })
        .done(function(response) {
            let options = '<option value="">Pilih Brand</option>';
            (response.brands || []).forEach(function(brand) {
                options += `<option value="${brand.id}">${escHtml(brand.brand_name)}</option>`;
            });

            if ($brand.hasClass('select2-hidden-accessible')) {
                $brand.select2('destroy');
            }

            $brand.html(options).prop('disabled', false).select2({
                placeholder: 'Pilih Brand',
                allowClear: true
            });
        });
}

function loadBpomCode(brandId) {
    if (!brandId) {
        $('#bpom_code_display').text('-');
        $('#addProduct').prop('disabled', true);
        selectedBrandName = '';
        return $.Deferred().resolve().promise();
    }

    return $.get("{{ route('marketing.bpom.generate-code') }}", { brand_id: brandId })
        .done(function(response) {
            $('#bpom_code_display').text(response.code || '-');
            $('#addProduct').prop('disabled', !response.code);
        });
}

function renderPackagingItems(container, items, cssClass, emptyText) {
    const $container = $(container);

    if (!items || items.length === 0) {
        $container.html('<p class="text-muted">' + escHtml(emptyText) + '</p>');
        return;
    }

    let html = '';

    items.forEach(function(pkg) {
        const checkedAttr = pkg.checked ? 'checked' : '';
        const bgStyle = pkg.checked ? 'background-color: #d4edda; padding: 5px; border-radius: 3px;' : 'padding: 5px;';
        const inputId = cssClass + '_' + pkg.id;

        html += `
            <div style="margin-bottom: 5px; ${bgStyle}" class="packaging-item">
                <input type="checkbox" class="${cssClass}" value="${pkg.id}" ${checkedAttr} id="${inputId}">
                <label for="${inputId}" style="margin-left: 5px; margin-bottom: 0; font-weight: normal; cursor: pointer;">${escHtml(pkg.name)}</label>
            </div>
        `;
    });

    $container.html(html);
}

function clearFormulaDetails() {
    $('#modal_product_name').val('');
    $('#modal_product_form').val(null).trigger('change');
    $('#modal_product_color').val('');
    $('#modal_packaging_primer_container').html('<p class="text-muted">Pilih formulasi terlebih dahulu</p>');
    $('#modal_packaging_sekunder_container').html('<p class="text-muted">Pilih formulasi terlebih dahulu</p>');
    currentModalData = {};
}

function loadFormulaDetails(formulaId) {
    if (!formulaId) {
        clearFormulaDetails();

        return $.Deferred().resolve().promise();
    }

    return $.get("{{ route('marketing.bpom.formula-details') }}", { formula_id: formulaId })
        .done(function(response) {
            $('#modal_product_name').val(response.product_name || '');
            $('#modal_product_form').val(response.product_form || '').trigger('change');
            $('#modal_product_color').val(response.product_color || '');

            renderPackagingItems(
                '#modal_packaging_primer_container',
                response.primary_packagings,
                'primer-checkbox',
                'Tidak ada kemasan primer tersedia'
            );

            renderPackagingItems(
                '#modal_packaging_sekunder_container',
                response.secondary_packagings,
                'sekunder-checkbox',
                'Tidak ada kemasan sekunder tersedia'
            );

            currentModalData = response;
        })
        .fail(function() {
            Swal.fire('Gagal!', 'Gagal memuat detail formulasi.', 'error');
        });
}

$(document).ready(function() {
    $('#customer_id').select2({
        placeholder: 'Pilih Customer',
        allowClear: true
    });

    $('#customer_id').on('change', function() {
        customerBrandsRequest = loadBrandsForCustomer($(this).val());
    });

    $('#brand_id').on('change', function() {
        const brandId = $(this).val();
        selectedBrandName = $('#brand_id option:selected').text();

        loadBpomCode(brandId);
        $('#brand_name_prefix').text(selectedBrandName || '-');
    });

    $('#addProduct').on('click', function() {
        openProductModal();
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
        minimumInputLength: 0,
        ajax: {
            url: "{{ route('marketing.bpom.search-formula') }}",
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return { 
                    q: params.term || '',
                    page: params.page || 1
                };
            },
            processResults: function(data) {
                return { 
                    results: data.results,
                    pagination: {
                        more: data.pagination && data.pagination.more
                    }
                };
            }
        }
    });

    $('#modal_product_form').select2({
        dropdownParent: $('#productModal'),
        placeholder: 'Pilih Bentuk',
        allowClear: true
    });

    $('#modal_formula_select').on('change', function() {
        loadFormulaDetails($(this).val());
    });

    $('#saveProduct').on('click', function() {
        const formulaId = $('#modal_formula_select').val();
        const productName = $('#modal_product_name').val();
        const productForm = $('#modal_product_form').val();
        const productColor = $('#modal_product_color').val();
        const brandId = $('#brand_id').val();
        const requestDate = $('input[name="request_date"]').val();
        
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

        const formulaData = $('#modal_formula_select').select2('data');
        const formulaText = formulaData && formulaData.length ? formulaData[0].text : '';
        
        const saveBtn = $(this);
        saveBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        const payload = {
            _token: '{{ csrf_token() }}',
            brand_id: brandId,
            request_date: requestDate,
            formula_id: formulaId,
            product_name: productName,
            product_form: productForm,
            product_color: productColor,
            packaging_primer: primerIds,
            packaging_sekunder: sekunderIds,
            nettos: nettos
        };

        if (poQueueActive && poQueueBpomId) {
            payload.bpom_id = poQueueBpomId;
        }
        
        $.ajax({
            url: "{{ route('marketing.bpom.store-product') }}",
            method: 'POST',
            data: payload,
            success: function(response) {
                saveBtn.prop('disabled', false).html('Simpan');

                if (!response.success) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: response.message || 'Gagal menyimpan produk'
                    });
                    return;
                }

                const data = {
                    formulaId: formulaId,
                    formulaText: formulaText,
                    productName: productName,
                    productForm: productForm,
                    productColor: productColor,
                    primerIds: primerIds,
                    primerNames: primerNames,
                    sekunderIds: sekunderIds,
                    sekunderNames: sekunderNames,
                    nettos: nettos
                };

                addProductToTable(data);
                $('#productModal').modal('hide');
                resetModal();

                if (poQueueActive) {
                    poQueueBpomId = response.bpom_id;

                    // Simpan bpom_id di URL agar refresh tidak membuat header BPOM baru.
                    try {
                        const url = new URL(window.location.href);
                        url.searchParams.set('bpom_id', response.bpom_id);
                        window.history.replaceState({}, '', url.toString());
                    } catch (e) {
                        // Abaikan browser lama.
                    }

                    poQueueIndex++;

                    if (poQueueIndex < poSelectedProducts.length) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Tersimpan',
                            text: 'Lanjut ke produk berikutnya...',
                            showConfirmButton: false,
                            timer: 900
                        }).then(function() {
                            openPoQueueProduct();
                        });
                    } else {
                        finishPoQueue();
                    }
                    return;
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Produk berhasil ditambahkan',
                    showConfirmButton: false,
                    timer: 1500
                }).then(function() {
                    window.location.href = "{{ url('portal/marketing/bpom') }}/" + response.bpom_id + "/edit";
                });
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

    $(document).on('click', '.removeProduct', function() {
        $(this).closest('.product-item').remove();
        updateRowNumbers();
    });

    // === Pilihan produk dari PO ===
    $(document).on('change', '#poProductsCheckAll', function() {
        $('.po-product-check').prop('checked', $(this).is(':checked'));
    });

    $(document).on('change', '.po-product-check', function() {
        const total = $('.po-product-check').length;
        const checked = $('.po-product-check:checked').length;
        $('#poProductsCheckAll').prop('checked', total > 0 && checked === total);
    });

    $('#processPoProducts').on('click', function() {
        const selected = [];

        $('.po-product-check:checked').each(function() {
            const formulaId = parseInt($(this).val(), 10);
            const product = (poPrefillData.products || []).find(function(item) {
                return Number(item.formula_id) === formulaId;
            });

            if (product) {
                selected.push(product);
            }
        });

        if (selected.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian!',
                text: 'Pilih minimal satu produk untuk diajukan.'
            });
            return;
        }

        $('#poProductsModal').modal('hide');
        startPoQueue(selected);
    });

    $('#poProductsModal').on('hidden.bs.modal', function() {
        if (poQueueActive) {
            return;
        }

        // Hapus ?po dari URL supaya refresh tidak memunculkan pilihan lagi.
        try {
            const url = new URL(window.location.href);
            url.searchParams.delete('po');
            window.history.replaceState({}, '', url.toString());
        } catch (e) {
            // Abaikan browser lama.
        }
    });

    // === Prefill dari PO (query string) ===
    const urlParams = new URLSearchParams(window.location.search);
    const poId = urlParams.get('po');
    const existingBpomId = urlParams.get('bpom_id');

    if (existingBpomId) {
        window.location.href = "{{ url('portal/marketing/bpom') }}/" + existingBpomId + "/edit";
        return;
    }

    if (poId) {
        loadPoPrefill(poId);
    }
});

function openProductModal() {
    $('#productModal .modal-header .close').show();
    $('#productModal .modal-title').text('Tambah Produk');
    $('#productModal .modal-footer .btn-default').show();

    resetModal();
    addModalNettoRow();
    $('#productModal').modal('show');
}

function resetModal() {
    $('#modal_formula_select').val(null).trigger('change');
    $('#modal_formula_select option').not('[value=""]').remove();
    $('#modal_product_name').val('');
    $('#modal_product_form').val(null).trigger('change');
    $('#modal_product_color').val('');
    $('#modal_packaging_primer_container').html('<p class="text-muted">Pilih formulasi terlebih dahulu</p>');
    $('#modal_packaging_sekunder_container').html('<p class="text-muted">Pilih formulasi terlebih dahulu</p>');
    $('#modal_netto_container').empty();
    currentModalData = {};
}

function addModalNettoRow(value, uomId) {
    nettoRowCounter++;

    const nettoId = 'netto_uom_' + nettoRowCounter;
    const nettoValue = value == null ? '' : value;

    const html = `
        <div class="modal-netto-item mb-2" style="display: flex; gap: 5px; align-items: center;">
            <input type="number" step="0.01" class="form-control netto-value" placeholder="Nilai" value="${nettoValue}" required style="flex: 0 0 35%;">
            <select class="form-control netto-uom" id="${nettoId}" required style="flex: 0 0 55%;">
                <option value="">Pilih UOM</option>
                @foreach($uoms as $uom)
                    <option value="{{ $uom->id }}">{{ $uom->name }} ({{ $uom->symbol }})</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-danger btn-xs modal-remove-netto" style="flex: 0 0 auto;">
                <i class="fa fa-times"></i>
            </button>
        </div>
    `;
    $('#modal_netto_container').append(html);

    if (uomId) {
        $(`#${nettoId}`).val(String(uomId));
    }

    $(`#${nettoId}`).select2({
        dropdownParent: $('#productModal'),
        placeholder: 'Pilih UOM',
        allowClear: true
    });
}

function addProductToTable(data) {
    const rowNum = productIndex + 1;
    
    let nettoArray = [];
    data.nettos.forEach((netto, idx) => {
        const uomText = $(`#modal_netto_container .modal-netto-item:eq(${idx}) .netto-uom option:selected`).text();
        const symbolMatch = uomText.match(/\(([^)]+)\)/);
        const uomSymbol = symbolMatch ? symbolMatch[1] : '';
        const nettoValue = parseFloat(netto.value);
        const formattedValue = nettoValue % 1 === 0 ? nettoValue.toFixed(0) : nettoValue.toString();
        nettoArray.push(`${formattedValue} ${uomSymbol}`);
    });
    const nettoDisplay = nettoArray.join(', ');
    
    const primerDisplay = data.primerNames.join(', ') || '-';
    const sekunderDisplay = data.sekunderNames.join(', ') || '-';
    
    const displayName = selectedBrandName + ' ' + data.productName;
    
    const html = `
        <tr class="product-item" data-index="${productIndex}">
            <td class="text-center">${rowNum}</td>
            <td>
                <input type="hidden" name="products[${productIndex}][formula_id]" value="${data.formulaId}">
                <input type="hidden" name="products[${productIndex}][product_name]" value="${data.productName}">
                <strong>${displayName}</strong><br>
                <small class="text-muted">${data.formulaText}</small>
            </td>
            <td>
                ${nettoDisplay}
                ${data.nettos.map((n, i) => `
                    <input type="hidden" name="products[${productIndex}][nettos][${i}][value]" value="${n.value}">
                    <input type="hidden" name="products[${productIndex}][nettos][${i}][uom_id]" value="${n.uom_id}">
                `).join('')}
            </td>
            <td>
                ${data.primerIds.map(id => `<input type="hidden" name="products[${productIndex}][packaging_primer][]" value="${id}">`).join('')}
                ${primerDisplay}
            </td>
            <td>
                ${data.sekunderIds.map(id => `<input type="hidden" name="products[${productIndex}][packaging_sekunder][]" value="${id}">`).join('')}
                ${sekunderDisplay}
            </td>
            <td>
                <input type="hidden" name="products[${productIndex}][product_form]" value="${data.productForm || ''}">
                ${data.productForm || '-'}
            </td>
            <td>
                <input type="hidden" name="products[${productIndex}][product_color]" value="${data.productColor || ''}">
                ${data.productColor || '-'}
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-danger btn-xs removeProduct">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        </tr>
    `;
    
    $('#productsContainer').append(html);
    productIndex++;
}

function updateRowNumbers() {
    $('#productsContainer tr').each(function(index) {
        $(this).find('td:first').text(index + 1);
    });
}

// === Prefill dari PO ===
function loadPoPrefill(poId) {
    Swal.fire({
        title: 'Memuat data PO...',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: function() {
            Swal.showLoading();
        }
    });

    $.get("{{ route('marketing.bpom.po-prefill') }}", { po: poId })
        .done(function(response) {
            if (!response.success) {
                Swal.fire('Gagal!', response.message || 'Data PO tidak bisa dimuat.', 'error');
                return;
            }

            poPrefillData = response;

            $.when(prefillBpomHeader(response)).always(function() {
                Swal.close();
                showPoProductSelection(response);
            });
        })
        .fail(function(xhr) {
            let message = 'Data PO tidak bisa dimuat.';

            if (xhr.responseJSON) {
                if (xhr.responseJSON.errors) {
                    message = 'Parameter PO tidak valid.';
                } else if (xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
            }

            Swal.fire('Gagal!', message, 'error');
        });
}

function prefillBpomHeader(data) {
    if (data.request_date) {
        $('input[name="request_date"]').val(data.request_date);
    }

    if (!data.customer_id) {
        return $.Deferred().resolve().promise();
    }

    const customerId = String(data.customer_id);

    if ($('#customer_id').find('option[value="' + customerId + '"]').length === 0) {
        $('#customer_id').append(new Option(data.customer_name || 'Customer', customerId, true, true));
    }

    $('#customer_id').val(customerId).trigger('change.select2');

    return loadBrandsForCustomer(customerId).then(function() {
        if (!data.brand_id) {
            return;
        }

        const brandId = String(data.brand_id);

        if ($('#brand_id').find('option[value="' + brandId + '"]').length === 0) {
            $('#brand_id').append(new Option(data.brand_name || 'Brand', brandId, true, true));
        }

        $('#brand_id').val(brandId).trigger('change.select2');

        selectedBrandName = data.brand_name || $.trim($('#brand_id option:selected').text());
        $('#brand_name_prefix').text(selectedBrandName || '-');

        return loadBpomCode(brandId);
    });
}

function showPoProductSelection(data) {
    const products = data.products || [];
    const $tbody = $('#poProductsTable tbody');

    $('#poProductsSource').text(data.po_number ? 'Sumber: PO ' + data.po_number : '');
    $tbody.empty();

    if (products.length === 0) {
        Swal.fire({
            icon: 'info',
            title: 'Tidak Ada Produk',
            text: 'PO ini tidak memiliki item dengan formulasi.'
        });
        return;
    }

    products.forEach(function(product) {
        const nettoText = (product.nettos || []).map(function(netto) {
            const value = parseFloat(netto.value);
            const formattedValue = value % 1 === 0 ? value.toFixed(0) : String(value);

            return formattedValue + ' ' + (netto.uom_symbol || '');
        }).join(', ');

        $tbody.append(`
            <tr>
                <td class="text-center">
                    <input type="checkbox" class="po-product-check" value="${product.formula_id}" checked>
                </td>
                <td>${escHtml(product.formula_text || '-')}</td>
                <td>${escHtml(product.product_name || '-')}</td>
                <td>${escHtml(nettoText || '-')}</td>
            </tr>
        `);
    });

    $('#poProductsCheckAll').prop('checked', true);
    $('#poProductsModal').modal('show');
}

function startPoQueue(products) {
    poSelectedProducts = products.slice();
    poQueueIndex = 0;
    poQueueBpomId = null;
    poQueueActive = true;

    openPoQueueProduct();
}

function openPoQueueProduct() {
    const product = poSelectedProducts[poQueueIndex];

    if (!product) {
        finishPoQueue();
        return;
    }

    const position = poQueueIndex + 1;
    const total = poSelectedProducts.length;

    resetModal();

    $('#productModal .modal-header .close').hide();
    $('#productModal .modal-title').text('Produk ' + position + ' dari ' + total);
    $('#productModal .modal-footer .btn-default').hide();

    if ($('#modal_formula_select').find('option[value="' + product.formula_id + '"]').length === 0) {
        $('#modal_formula_select').append(
            new Option(product.formula_text || String(product.formula_id), product.formula_id, true, true)
        );
    }

    // change.select2 hanya memperbarui tampilan select2, tidak memicu AJAX ganda.
    $('#modal_formula_select').val(String(product.formula_id)).trigger('change.select2');

    loadFormulaDetails(product.formula_id).always(function() {
        $('#modal_netto_container').empty();

        (product.nettos || []).forEach(function(netto) {
            addModalNettoRow(netto.value, netto.uom_id);
        });

        if (!product.nettos || product.nettos.length === 0) {
            addModalNettoRow();
        }
    });

    $('#productModal').modal('show');
}

function finishPoQueue() {
    const bpomId = poQueueBpomId;

    poQueueActive = false;
    poQueueIndex = 0;
    poSelectedProducts = [];

    $('#productModal .modal-header .close').show();
    $('#productModal .modal-title').text('Tambah Produk');
    $('#productModal .modal-footer .btn-default').show();

    if (bpomId) {
        Swal.fire({
            icon: 'success',
            title: 'Selesai!',
            text: 'Semua produk terpilih berhasil disimpan.',
            showConfirmButton: false,
            timer: 1500
        }).then(function() {
            window.location.href = "{{ url('portal/marketing/bpom') }}/" + bpomId + "/edit";
        });
    }

    // Bersihkan parameter PO supaya refresh tidak mengulang antrian.
    try {
        const url = new URL(window.location.href);
        url.searchParams.delete('po');
        url.searchParams.delete('bpom_id');
        window.history.replaceState({}, '', url.toString());
    } catch (e) {
        // Abaikan browser lama.
    }
}
</script>
@endpush
