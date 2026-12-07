@extends('layouts.admin.app')
@section('title', 'Create Purchase Order Internal')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i>
            <strong>Informasi</strong>
            <ul style="margin:10px 0 0 18px;line-height:1.7;">
                <li><strong>No. Formulasi</strong> dapat dikosongkan apabila nomor formulasi belum ditetapkan atau masih dalam proses finalisasi. Nomor formulasi dapat dilengkapi setelah data sudah fix.</li>
                <li><strong>Invoice</strong> tetap dapat dibuat meskipun No. Formulasi belum tersedia, selama data lain yang dibutuhkan untuk pembuatan invoice sudah lengkap.</li>
                <li><strong>Pengajuan Halal</strong> untuk produk yang akan diajukan wajib dibuatkan <strong>PO (Purchase Order)</strong> terlebih dahulu sebagai dasar proses pengajuan halal.</li>
            </ul>
        </div>
        <form action="{{ route('purchase-orders-in.store') }}" method="POST" id="po-form">
            @csrf
            <input type="hidden" name="type" value="in">
            <input type="hidden" name="currency_rate" value="1">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Create Purchase Order Internal</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PO Number
                                    <small id="po-number-custom-badge" class="text-warning" style="display:none">
                                        <i class="fa fa-pencil"></i> Custom
                                        &mdash; <a href="#" id="reset-po-number" style="font-size:11px">Reset ke auto</a>
                                    </small>
                                </label>
                                <input type="text" name="po_number" class="form-control" value="{{ $generatedPoNumber ?? '' }}" placeholder="Auto-generated">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PO Date <span class="text-danger">*</span></label>
                                <input type="date" name="po_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Category <span class="text-danger">*</span></label>
                                <select name="po_category" class="form-control select2" required>
                                    <option value="">Select Category</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->code }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Brand <span class="brand-required text-danger" style="display:none">*</span></label>
                                <select name="brand_id" class="form-control select2">
                                    <option value="">Select Brand</option>
                                    @foreach($brands as $brand)
                                        @php
                                            $allCustomerIds = $brand->customers->pluck('id')->toArray();
                                            if ($brand->customer_id && !in_array($brand->customer_id, $allCustomerIds)) {
                                                $allCustomerIds[] = $brand->customer_id;
                                            }
                                        @endphp
                                        <option value="{{ $brand->id }}"
                                            data-code="{{ $brand->brand_code }}"
                                            data-customer-id="{{ $brand->customer_id }}"
                                            data-customer-ids="{{ implode(',', $allCustomerIds) }}">
                                            {{ $brand->brand_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Customer <span class="text-danger">*</span></label>
                                <select name="customer_id" class="form-control select2" required>
                                    <option value="">Select Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}">{{ $customer->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" class="form-control select2" required>
                                    <option value="">Select Supplier</option>
                                    @foreach($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" data-type-code="{{ $supplier->type->code ?? '' }}">{{ $supplier->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Hidden fields for currency (default IDR) -->
                    <input type="hidden" name="currency_id" value="{{ $defaultCurrency->id ?? '' }}">

                    <hr>
                    <h4>Items</h4>
                    <table class="table table-bordered" id="items-table" style="table-layout:fixed;word-wrap:break-word;">
                        <thead>
                            <tr>
                                <th width="12%" class="col-deskripsi">Deskripsi</th>
                                <th width="12%" class="col-brand">Brand <span class="brand-required text-danger" style="display:none">*</span></th>
                                <th width="18%" class="col-product"><span class="product-header-label">Product</span> <span class="text-danger product-required">*</span></th>
                                <th width="7%" class="col-netto">Netto</th>
                                <th width="7%" class="col-satuan">Satuan</th>
                                <th width="14%" class="col-formulasi">Formulasi <span class="formula-required text-danger" style="display:none">*</span></th>
                                <th width="6%" class="col-qty"><span class="qty-header-label">Qty</span></th>
                                <th width="8%">Price</th>
                                <th width="9%">Total</th>
                                <th width="7%"><button type="button" class="btn btn-success btn-sm add-row"><i class="fa fa-plus"></i></button></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="item-row">
                                <td class="col-deskripsi">
                                    <input type="text" name="items[0][description]" class="form-control description-input" placeholder="Deskripsi">
                                </td>
                                <td class="col-brand">
                                    <select name="items[0][brand_id]" class="form-control brand-select">
                                        <option value="">Pilih Brand</option>
                                        @foreach($brands as $brand)
                                            <option value="{{ $brand->id }}">{{ $brand->brand_name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="col-product">
                                    <input type="hidden" name="items[0][item_type]" class="item-type-h">
                                    <input type="hidden" name="items[0][item_id]" class="item-id-h">
                                    <select name="items[0][product_id]" class="form-control select2 product-select">
                                        <option value="">Select Product</option>
                                    </select>
                                    <div class="text-muted" style="font-size:11px;margin-top:2px;line-height:1.2;">
                                        Belum ada produk? <a href="javascript:void(0)" class="btn-tambah-produk-cepat" style="color:#27ae60;font-weight:600;">buat disini</a>
                                    </div>
                                </td>
                                <td class="col-netto">
                                    <select name="items[0][netto]" class="form-control netto-select">
                                        <option value="">-</option>
                                    </select>
                                </td>
                                <td class="col-satuan">
                                    <select name="items[0][uom_id]" class="form-control satuan-select">
                                        <option value="">-</option>
                                        @foreach($uoms as $uom)
                                            <option value="{{ $uom->id }}">{{ $uom->symbol }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="col-formulasi">
                                    <select name="items[0][formula_id]" class="form-control formulasi-select select2-formula" style="width: 100%;">
                                        <option value="">Pilih Formulasi</option>
                                    </select>
                                </td>
                                <td class="col-qty"><input type="text" inputmode="decimal" name="items[0][qty]" class="form-control qty-input" value="1" placeholder="0,50"></td>
                                <td><input type="text" name="items[0][price_per_qty]" class="form-control price-input" value="0"></td>
                                <td><input type="text" class="form-control subtotal-input" readonly></td>
                                <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i></button></td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea name="note" class="form-control" rows="3" placeholder="Catatan tambahan untuk purchase order ini"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 col-md-offset-6">
                            <table class="table">
                                <tr>
                                    <th>Subtotal</th>
                                    <td><input type="text" id="grand-subtotal" class="form-control" readonly></td>
                                </tr>
                                <tr>
                                    <th>
                                        Tax Status 
                                        <label class="radio-inline"><input type="radio" name="tax_status" value="yes" class="tax-status"> Yes</label>
                                        <label class="radio-inline"><input type="radio" name="tax_status" value="no" class="tax-status" checked> No</label>
                                    </th>
                                    <td><input type="text" id="tax-amount" name="tax" class="form-control" readonly value="0"></td>
                                </tr>
                                <tr>
                                    <th>Grand Total</th>
                                    <td><input type="text" id="grand-total" name="grand_total" class="form-control" readonly></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                </div>
                <div class="panel-footer text-right">
                    <a href="{{ route('purchase-orders-in.index') }}" class="btn btn-default">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Purchase Order Internal</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tambah Produk Cepat --}}
<div class="modal fade" id="modalTambahProduk" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-plus-circle"></i> Tambah Produk Baru</h4>
                <small class="text-muted">Isian cepat — data produk minimal. Untuk isian lengkap (BPOM, SKU, dll), <a href="{{ route('products.create') }}" target="_blank" style="color:#27ae60;font-weight:600;">buat di halaman produk <i class="fa fa-external-link"></i></a></small>
            </div>
            <div class="modal-body">
                <form id="formTambahProduk">
                    @csrf
                    <div class="form-group">
                        <label>Nama Produk <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Brand <span class="text-danger">*</span></label>
                        <select name="brand_id" class="form-control select2-modal" required>
                            <option value="">Pilih Brand</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->brand_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Kategori <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-control select2-modal" required>
                            <option value="">Pilih Kategori</option>
                            @foreach($productCategories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->category_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>No Formulasi</label>
                        <select name="formulation_id" class="form-control select2-formulation-modal">
                            <option value="">-- Tanpa Formulasi --</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Netto <span class="text-danger">*</span></label>
                                <input type="number" name="netto" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="uom_id" class="form-control select2-modal" required>
                                    <option value="">Pilih Satuan</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}">{{ $uom->symbol }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnSimpanProdukCepat"><i class="fa fa-save"></i> Simpan</button>
            </div>
        </div>
    </div>
</div>

@include('pages.admin.finance.purchase_orders.in.partials.product-picker-modal')
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    function escHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }
    function formatCurrency(value) {
        if (!value) return '0,00';
        return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
    }
    
    function parseCurrency(value) {
        if (!value) return 0;
        let clean = value.toString().replace(/\./g, '').replace(',', '.');
        return parseFloat(clean) || 0;
    }

    // Qty boleh desimal dengan koma (0,50) atau titik (0.50).
    function parseQty(value) {
        if (value === null || value === undefined) return 0;
        let raw = value.toString().trim();
        if (!raw) return 0;
        if (raw.indexOf(',') !== -1) {
            // Format Indonesia: titik = ribuan, koma = desimal.
            raw = raw.replace(/\./g, '').replace(',', '.');
        }
        return parseFloat(raw) || 0;
    }

    function formatNetto(value) {
        if (value === undefined || value === null || value === '') return '-';
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(value);
    }

    $('.select2').select2();

    function initBrandSelect(selector) {
        $(selector).select2({
            placeholder: 'Pilih Brand',
            allowClear: true,
            width: '100%'
        });
    }

    initBrandSelect('.brand-select');

    function escHtml(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    function getCategoryLabel(cat) {
        if (cat === 'BB') return 'Cari Bahan Baku...';
        if (['KMS', 'PACK'].includes(cat)) return 'Cari Kemasan...';
        return 'Cari produk...';
    }

    function initProductSelect(selector) {
        var cat = $('select[name="po_category"]').val();
        $(selector).select2({
            placeholder: getCategoryLabel(cat),
            allowClear: true,
            width: '100%',
            minimumInputLength: 0,
            ajax: {
                url: '{{ route("purchase-orders-in.search-products") }}',
                dataType: 'json',
                delay: 300,
                data: function(params) {
                    return {
                        q: params.term,
                        category: $('select[name="po_category"]').val(),
                        customer_id: $('select[name="customer_id"]').val(),
                        brand_id: $('select[name="brand_id"]').val(),
                        page: params.page || 1
                    };
                },
                processResults: function(data, params) {
                    return {
                        results: data.results,
                        pagination: data.pagination
                    };
                },
                cache: true
            }
        });

        // Langsung fetch saat dropdown dibuka (tanpa ngetik)
        $(selector).on('select2:open', function() {
            var $search = $(this).data('select2').dropdown.$search;
            if ($search && !$search.val()) {
                $search.trigger('input');
            }
        });
    }

    var pickerDataTable = null;

    function openProductPicker($select) {
        $('#modalPilihProduk').data('target-select', $select);
        $('#product-picker-table').off('preXhr.dt').on('preXhr.dt', function(e, settings, data) {
            data.category = $('select[name="po_category"]').val();
            data.customer_id = $('select[name="customer_id"]').val();
            data.brand_id = $('select[name="brand_id"]').val();

            var row = $select.closest('tr');
            var selectedType = row.find('.item-type-h').val() || 'PRODUCT';
            var selectedId = row.find('.item-id-h').val() || $select.val();
            data.selected_type = selectedType;
            data.selected_id = selectedId;
        });
        if (pickerDataTable) {
            pickerDataTable.destroy();
            pickerDataTable = null;
        }
        pickerDataTable = $('#product-picker-table').DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            pageLength: 10,
            lengthMenu: [[10, 25, 50], [10, 25, 50]],
            ajax: {
                url: '{{ route("purchase-orders-in.data-products-picker") }}',
                type: 'GET'
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'product_name', name: 'product_name', orderable: false, searchable: false },
                { data: 'brand_name', name: 'brand_name', orderable: false, searchable: false },
                { data: 'variants_info', name: 'variants_info', orderable: false, searchable: false },
                { data: 'factory_info', name: 'factory_info', orderable: false, searchable: false, defaultContent: '-' },
                { data: 'notification_company', name: 'notification_company', orderable: false, searchable: false, defaultContent: '-' },
                { data: 'formula_info', name: 'formula_info', orderable: false, searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });
        $('#modalPilihProduk').modal('show');
    }

    // Klik pada product-select → buka modal, bukan dropdown select2
    $(document).on('select2:opening', '.product-select', function(e) {
        e.preventDefault();
        openProductPicker($(this));
    });

    // Pilih produk dari modal → set ke product-select di baris aktif
    $(document).on('click', '.btn-pick-product', function() {
        var $btn = $(this);
        var $select = $('#modalPilihProduk').data('target-select');
        if (!$select || $select.length === 0) return;

        var variantsRaw = $btn.data('variants') || [];
        if (typeof variantsRaw === 'string' && variantsRaw) {
            try { variantsRaw = JSON.parse(variantsRaw); } catch (err) { variantsRaw = []; }
        }
        var data = {
            id: $btn.data('id'),
            text: $btn.data('text'),
            item_type: $btn.data('type'),
            brand_id: $btn.data('brand-id') || null,
            variants: variantsRaw,
            formula_id: $btn.data('formula-id') || null,
            formula_text: $btn.data('formula-text') || ''
        };

        if ($select.find('option[value="' + data.id + '"]').length === 0) {
            $select.append(new Option(data.text, data.id, true, true));
        } else {
            $select.val(data.id);
        }
        $select.trigger('change');

        applyProductData($select, data);

        $('#modalPilihProduk').modal('hide');
    });
    
    function initFormulaSelect(selector) {
        $(selector).select2({
            ajax: {
                url: '{{ route("purchase-orders-in.search-formulas") }}',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term,
                        page: params.page || 1
                    };
                },
                processResults: function (data) {
                    return {
                        results: data.results
                    };
                },
                cache: true
            },
            placeholder: 'Cari No Formulasi atau Nama Produk',
            allowClear: true,
            minimumInputLength: 0,
            width: '100%'
        });
    }
    
    initProductSelect('.product-select');
    initFormulaSelect('.select2-formula');

    let rowIdx = 1;

    $('.add-row').click(function() {
        let customerId = $('select[name="customer_id"]').val();
        
        if (!customerId) {
            alert('Please select a customer first');
            return;
        }

        let tr = `
            <tr class="item-row">
                <td class="col-deskripsi">
                    <input type="text" name="items[${rowIdx}][description]" class="form-control description-input" placeholder="Deskripsi">
                </td>
                <td class="col-brand">
                    <select name="items[${rowIdx}][brand_id]" class="form-control brand-select">
                        <option value="">Pilih Brand</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}">{{ $brand->brand_name }}</option>
                        @endforeach
                    </select>
                </td>
                <td class="col-product">
                    <input type="hidden" name="items[${rowIdx}][item_type]" class="item-type-h">
                    <input type="hidden" name="items[${rowIdx}][item_id]" class="item-id-h">
                    <select name="items[${rowIdx}][product_id]" class="form-control product-select">
                        <option value="">Select Product</option>
                    </select>
                    <div class="text-muted" style="font-size:11px;margin-top:2px;line-height:1.2;">
                        Belum ada produk? <a href="javascript:void(0)" class="btn-tambah-produk-cepat" style="color:#27ae60;font-weight:600;">buat disini</a>
                    </div>
                </td>
                <td class="col-netto">
                    <select name="items[${rowIdx}][netto]" class="form-control netto-select">
                        <option value="">-</option>
                    </select>
                </td>
                <td class="col-satuan">
                    <select name="items[${rowIdx}][uom_id]" class="form-control satuan-select">
                        <option value="">-</option>
                        @foreach($uoms as $uom)
                            <option value="{{ $uom->id }}">{{ $uom->symbol }}</option>
                        @endforeach
                    </select>
                </td>
                <td class="col-formulasi">
                    <select name="items[${rowIdx}][formula_id]" class="form-control formulasi-select select2-formula" style="width: 100%;">
                        <option value="">Pilih Formulasi</option>
                    </select>
                </td>
                <td class="col-qty"><input type="text" inputmode="decimal" name="items[${rowIdx}][qty]" class="form-control qty-input" value="1" placeholder="0,50"></td>
                <td><input type="text" name="items[${rowIdx}][price_per_qty]" class="form-control price-input" value="0"></td>
                <td><input type="text" class="form-control subtotal-input" readonly></td>
                <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i></button></td>
            </tr>
        `;

        $('#items-table tbody').append(tr);

        let newRow = $('.item-row:last');

        let productSelect = newRow.find('.product-select');
        initProductSelect(productSelect);

        // Kolom Brand hanya menampilkan brand yang berelasi dengan customer header.
        let newBrandSelect = newRow.find('.brand-select');
        applyCustomerFilterToBrandSelect(newBrandSelect);

        let headerBrandId = $('select[name="brand_id"]').val();
        if (headerBrandId && newBrandSelect.find('option[value="' + headerBrandId + '"]').length) {
            newBrandSelect.val(headerBrandId).trigger('change');
        }

        initFormulaSelect(newRow.find('.select2-formula'));

        newRow.find('.satuan-select').select2({
            placeholder: 'Select',
            allowClear: true
        });

        let newPriceInput = newRow.find('.price-input');
        newPriceInput.on('blur', function() {
            let val = parseCurrency($(this).val());
            $(this).val(formatCurrency(val));
            calculateTotals();
        });

        toggleExtraColumns();
        let catCode = $('select[name="po_category"]').val();
        let defaultDescription = getDescriptionDefault(catCode);
        if (defaultDescription) {
            newRow.find('.description-input').val(defaultDescription).data('auto-description', defaultDescription);
        }
        rowIdx++;
    });

    // Remove filterProductsForRow function as it's no longer needed

    function fetchPrice(row) {
        let catCode = $('select[name="po_category"]').val();
        if (catCode !== 'FG') return;

        let productId = row.find('.product-select').val();
        let netto = row.find('.netto-select').val();
        let qty = parseQty(row.find('.qty-input').val()) || 1;

        if (!productId || !netto) return;

        console.log('[fetchPrice] product_id:', productId, 'netto:', netto, 'qty:', qty);

        $.ajax({
            url: '{{ route("purchase-orders-in.get-price") }}',
            type: 'GET',
            data: { product_id: productId, netto: netto, qty: qty },
            success: function(res) {
                console.log('[fetchPrice] response:', res);
                let priceVal = parseFloat(res.price) || 0;
                row.find('.price-input').val(formatCurrency(priceVal)).trigger('blur');
                calculateTotals();
            },
            error: function(xhr) {
                console.error('[fetchPrice] AJAX error:', xhr.status, xhr.responseText);
            }
        });
    }

    $(document).on('click', '.remove-row', function() {
        if ($('#items-table tbody tr').length > 1) {
            $(this).closest('tr').remove();
            calculateTotals();
        }
    });

    $(document).on('blur', '.price-input', function() {
        let val = parseCurrency($(this).val());
        $(this).val(formatCurrency(val));
    });
    
    $(document).on('focus', '.price-input', function() {
        let val = parseCurrency($(this).val());
        if(val === 0) $(this).val('');
        else $(this).val(val);
    });

    $(document).on('input change blur', '.qty-input, .price-input, .tax-status', function() {
        let row = $(this).closest('tr');
        if (row.length) {
            let qty = parseQty(row.find('.qty-input').val());
            let priceVal = row.find('.price-input').val();
            let price = parseCurrency(priceVal);
            let subtotal = qty * price;
            row.find('.subtotal-input').val(formatCurrency(subtotal));
        }
        if ($(this).hasClass('qty-input')) {
            fetchPrice(row);
        }
        calculateTotals();
    });
    
    function calculateTotals() {
        let totalSub = 0;
        $('.subtotal-input').each(function() {
            totalSub += parseCurrency($(this).val());
        });

        $('#grand-subtotal').val(formatCurrency(totalSub));

        let taxStatus = $('input[name="tax_status"]:checked').val();
        let taxAmount = 0;
        let taxRate = 11; 

        if (taxStatus === 'yes') {
            taxAmount = totalSub * (taxRate / 100);
        }

        $('#tax-amount').val(formatCurrency(taxAmount));
        $('#grand-total').val(formatCurrency(totalSub + taxAmount));
    }
    
    calculateTotals();

    const companyCode = "{{ $companyCode }}";
    let currentSequence = "{{ $nextSequence }}";
    let lastDate = $('input[name="po_date"]').val();
    let lastCategory = $('select[name="po_category"]').val();
    let userCustomizedPoNumber = false; // Track if user manually edited PO number

    // Track manual input on PO number field
    $('input[name="po_number"]').on('input', function() {
        userCustomizedPoNumber = true;
        $('#po-number-custom-badge').show();
    });

    // Reset to auto-generate
    $('#reset-po-number').on('click', function(e) {
        e.preventDefault();
        userCustomizedPoNumber = false;
        $('#po-number-custom-badge').hide();
        $('input[name="po_number"]').val('');
        composePoNumber();
    });

    $('input[name="po_date"], select[name="po_category"]').on('change', function() {
        checkSequenceUpdate();
    });

    $('select[name="brand_id"]').on('change', function() {
        composePoNumber();
    });

    function getRomanMonth(month) {
        const roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return roman[month - 1] || 'I';
    }

    function composePoNumber() {
        if (userCustomizedPoNumber) return; // Don't overwrite user's custom value

        let poDate = $('input[name="po_date"]').val();
        let brandOption = $('select[name="brand_id"] option:selected');
        
        let brandId = brandOption.val();
        let brandCode = brandId ? (brandOption.data('code') || 'XXX') : '';
        let categoryCode = $('select[name="po_category"]').val() || 'XXX';
        
        if (poDate) {
            let dateObj = new Date(poDate);
            let month = dateObj.getMonth() + 1;
            let monthRoman = getRomanMonth(month);
            let year = dateObj.getFullYear();

            // Brand code hanya disertakan jika Brand header diisi.
            let companyBrand = brandCode ? `${companyCode}-${brandCode}` : companyCode;
            let poNumber = `${currentSequence}/PO-${categoryCode}/${companyBrand}/${monthRoman}/${year}`;
            $('input[name="po_number"]').val(poNumber);
        }
    }

    function checkSequenceUpdate() {
        let poDate = $('input[name="po_date"]').val();
        let poCategory = $('select[name="po_category"]').val();
        if (!poDate || !poCategory) return;

        let lastD = new Date(lastDate);
        let newD = new Date(poDate);

        // Fetch if Month/Year changed OR if Category changed
        if (lastD.getMonth() !== newD.getMonth() || lastD.getFullYear() !== newD.getFullYear() || lastCategory !== poCategory) {
             $.ajax({
                url: "{{ route('purchase-orders-in.generate-number') }}",
                type: "GET",
                data: { 
                    po_date: poDate,
                    po_category: poCategory
                },
                success: function(response) {
                    if(response.po_number) {
                        currentSequence = response.po_number.split('/')[0];
                        lastDate = poDate;
                        lastCategory = poCategory;
                        composePoNumber();
                    }
                }
            });
        } else {
            composePoNumber();
        }
    }

    function applyProductData($select, data) {
        var row = $select.closest('tr');
        var nettoSelect = row.find('.netto-select');

        if (data.brand_id) {
            row.find('.brand-select').val(data.brand_id).trigger('change');
        }

        // Set hidden fields: hanya untuk INGREDIENT/PACKAGING, PRODUCT biarkan kosong
        if (data.item_type === 'INGREDIENT' || data.item_type === 'PACKAGING') {
            row.find('.item-type-h').val(data.item_type);
            row.find('.item-id-h').val(data.id);
        } else {
            row.find('.item-type-h, .item-id-h').val('');
        }

        nettoSelect.empty().append('<option value="">-</option>');
        row.find('.satuan-select').val('').trigger('change');
        var formulaSelect = row.find('.formulasi-select');
        if (formulaSelect.hasClass('select2-hidden-accessible')) {
            formulaSelect.select2('destroy');
        }
        formulaSelect.empty().append('<option value="">Pilih Formulasi</option>');

        if (data.item_type === 'INGREDIENT') {
            // Bahan baku: tidak ada netto/uom tetap dari master, user isi manual
        } else if (data.item_type === 'PACKAGING') {
            // Kemasan: single netto + uom
            var v = data.variants && data.variants[0];
            if (v && v.netto) {
                nettoSelect.append('<option value="' + v.netto + '" data-uom-id="' + v.uom_id + '">' + formatNetto(v.netto) + '</option>');
                nettoSelect.val(v.netto).trigger('change');
            }
        } else {
            // PRODUCT — existing logic with variants
            var variants = data.variants || [];
            if (variants.length > 0) {
                variants.forEach(function(v) {
                    nettoSelect.append('<option value="' + v.netto + '" data-uom-id="' + v.uom_id + '">' + formatNetto(v.netto) + '</option>');
                });
                if (variants.length === 1) {
                    nettoSelect.val(variants[0].netto).trigger('change');
                    fetchPrice(row);
                }
            }
            if (data.formula_id) {
                formulaSelect.append('<option value="' + data.formula_id + '" selected>' + escHtml(data.formula_text || '') + '</option>');
            }
            initFormulaSelect(formulaSelect);
        }
    }

    $(document).on('select2:select', '.product-select', function(e) {
        applyProductData($(this), e.params.data);
    });

    $(document).on('select2:clear', '.product-select', function() {
        var row = $(this).closest('tr');
        row.find('.item-type-h, .item-id-h').val('');
    });

    // Fallback for programmatic changes (non-AJAX selects)
    $(document).on('change', '.product-select', function() {
        // handled by select2:select above
    });

    $(document).on('change', '.netto-select', function() {
        let option = $(this).find('option:selected');
        let row = $(this).closest('tr');
        let uomId = option.data('uom-id');
        row.find('.satuan-select').val(uomId || '').trigger('change');
        fetchPrice(row);
    });

    // Konfigurasi kolom item per kategori PO.
    // Kolom Deskripsi, Qty, Price, Total, dan Aksi selalu ditampilkan.
    var categoryColumnConfig = {
        FG:    { brand: true,  product: true,  netto: true,  satuan: true,  formulasi: true,  qtyLabel: 'Qty' },
        ADMIN: { brand: false, product: false, netto: false, satuan: false, formulasi: false, qtyLabel: 'Qty' },
        HKI:   { brand: true,  product: false, netto: false, satuan: false, formulasi: false, qtyLabel: 'Qty' },
        UJI:   { brand: true,  product: true,  netto: true,  satuan: true,  formulasi: true,  qtyLabel: 'Qty' },
        HALAL: { brand: true,  product: true,  netto: false, satuan: false, formulasi: true,  qtyLabel: 'Qty' },
        REG:   { brand: true,  product: true,  netto: false, satuan: false, formulasi: true,  qtyLabel: 'Qty' },
        CLS:   { brand: false, product: false, netto: false, satuan: false, formulasi: false, qtyLabel: 'Qty' },
        KI:    { brand: false, product: false, netto: false, satuan: false, formulasi: false, qtyLabel: 'Qty' },
        BB:    { brand: false, product: true,  netto: false, satuan: true,  formulasi: false, qtyLabel: 'Qty' },
        KMS:   { brand: false, product: true,  netto: false, satuan: true,  formulasi: false, qtyLabel: 'Qty' },
        PACK:  { brand: false, product: true,  netto: false, satuan: true,  formulasi: false, qtyLabel: 'Qty' },
        ONG:   { brand: false, product: false, netto: false, satuan: false, formulasi: false, qtyLabel: 'Qty' }
    };

    // Kategori PO yang mewajibkan Brand (header + item) dan Formulasi item.
    // Validasi hanya di front-end (JavaScript); validasi backend tidak diubah.
    var requiredFieldCategories = ['LEGAL', 'REG'];

    function isRequiredFieldCategory() {
        return requiredFieldCategories.includes($('select[name="po_category"]').val());
    }

    function toggleRequiredFields() {
        $('.brand-required, .formula-required').toggle(isRequiredFieldCategory());
        clearFieldErrors();
    }

    function clearFieldErrors() {
        $('#po-form select[name="brand_id"], #items-table .brand-select, #items-table .formulasi-select').each(function() {
            $(this).next('.select2-container').find('.select2-selection').css('border-color', '');
        });
    }

    function markFieldError($select) {
        $select.next('.select2-container').find('.select2-selection').css('border-color', '#dd4b39');
    }

    function validateRequiredFields() {
        if (!isRequiredFieldCategory()) {
            return true;
        }

        clearFieldErrors();

        let category = $('select[name="po_category"]').val();
        let $headerBrand = $('#po-form select[name="brand_id"]');

        if (!$headerBrand.val()) {
            markFieldError($headerBrand);
            $headerBrand.select2('open');
            Swal.fire({
                icon: 'warning',
                title: 'Brand Wajib Diisi',
                text: 'Kategori PO ' + category + ' mewajibkan Brand pada header.'
            });
            return false;
        }

        let $invalidItemBrand = null;
        $('#items-table .brand-select').each(function() {
            if (!$(this).val()) {
                $invalidItemBrand = $(this);
                return false; // Hentikan loop pada item pertama yang kosong.
            }
        });

        if ($invalidItemBrand) {
            markFieldError($invalidItemBrand);
            $invalidItemBrand.select2('open');
            $('html, body').animate({
                scrollTop: Math.max(0, $invalidItemBrand.closest('tr').offset().top - 150)
            }, 200);
            Swal.fire({
                icon: 'warning',
                title: 'Brand Item Wajib Diisi',
                text: 'Kategori PO ' + category + ' mewajibkan Brand pada setiap item.'
            });
            return false;
        }

        let $invalidFormula = null;
        $('#items-table .formulasi-select').each(function() {
            if (!$(this).val()) {
                $invalidFormula = $(this);
                return false; // Hentikan loop pada item pertama yang kosong.
            }
        });

        if ($invalidFormula) {
            markFieldError($invalidFormula);
            $invalidFormula.select2('open');
            $('html, body').animate({
                scrollTop: Math.max(0, $invalidFormula.closest('tr').offset().top - 150)
            }, 200);
            Swal.fire({
                icon: 'warning',
                title: 'Formulasi Item Wajib Diisi',
                text: 'Kategori PO ' + category + ' mewajibkan Formulasi pada setiap item.'
            });
            return false;
        }

        return true;
    }

    var descriptionDefaults = {
        UJI: 'Uji',
        HALAL: 'Registrasi Halal',
        HKI: 'Pendaftaran Merek',
        REG: 'Notifikasi Produk',
        KI: 'Kunjungan Industri',
        ONG: 'Ongkir'
    };

    function getDescriptionDefault(categoryCode) {
        return descriptionDefaults[categoryCode] || '';
    }

    function applyDescriptionDefaults(categoryCode) {
        let defaultText = getDescriptionDefault(categoryCode);

        $('#items-table .description-input').each(function() {
            let $input = $(this);
            let autoValue = $input.data('auto-description') || '';
            let currentValue = $input.val();

            // Hanya isi otomatis jika kolom masih kosong atau masih berisi default sebelumnya,
            // agar input manual user tidak tertimpa saat kategori diganti.
            if (currentValue === '' || currentValue === autoValue) {
                $input.val(defaultText).data('auto-description', defaultText);
            }
        });
    }

    // Urutan kolom item per kategori.
    // Default: Brand, Product, Netto, Satuan, Formulasi, Qty.
    // Bahan Baku / Kemasan: Qty ditampilkan sebelum Satuan.
    function reorderItemColumns(categoryCode) {
        let qtyFirst = ['BB', 'KMS', 'PACK'].includes(categoryCode);
        let order = qtyFirst
            ? ['brand', 'product', 'netto', 'formulasi', 'qty', 'satuan']
            : ['brand', 'product', 'netto', 'satuan', 'formulasi', 'qty'];

        let $table = $('#items-table');
        let $headRow = $table.find('thead tr').first();

        // Susun ulang header.
        let headAnchor = $headRow.find('th.col-deskripsi')[0];
        order.forEach(function(key) {
            let el = $headRow.find('th.col-' + key)[0];
            if (!el || !headAnchor || el === headAnchor) return;
            $(el).insertAfter(headAnchor);
            headAnchor = el;
        });

        // Susun ulang setiap baris item.
        $table.find('tbody tr').each(function() {
            let $row = $(this);
            let anchor = $row.find('td.col-deskripsi')[0];
            if (!anchor) return;

            order.forEach(function(key) {
                let el = $row.find('td.col-' + key)[0];
                if (!el || el === anchor) return;
                $(el).insertAfter(anchor);
                anchor = el;
            });
        });
    }

    function toggleExtraColumns() {
        let categoryCode = $('select[name="po_category"]').val();
        let config = categoryColumnConfig[categoryCode] || {
            brand: true, product: true, netto: true, satuan: true, formulasi: true, qtyLabel: 'Qty'
        };

        $('#items-table th.col-brand, #items-table td.col-brand').toggle(config.brand);
        $('#items-table th.col-product, #items-table td.col-product').toggle(config.product);
        $('#items-table th.col-netto, #items-table td.col-netto').toggle(config.netto);
        $('#items-table th.col-satuan, #items-table td.col-satuan').toggle(config.satuan);
        $('#items-table th.col-formulasi, #items-table td.col-formulasi').toggle(config.formulasi);

        $('.qty-header-label').text(config.qtyLabel);

        // Urutan kolom sesuai kategori (Qty sebelum Satuan untuk BB/KMS/PACK).
        reorderItemColumns(categoryCode);

        // Pastikan lebar Select2 menyesuaikan saat kolom ditampilkan kembali
        $('#items-table .select2-container').css('width', '100%');
    }

    function toggleItemFields() {
        let categoryCode = $('select[name="po_category"]').val();
        $('.col-deskripsi').show();

        // Ganti label kolom Product
        $('.product-header-label').text(
            categoryCode === 'BB' ? 'Nama Bahan Baku' :
            ['KMS', 'PACK'].includes(categoryCode) ? 'Nama Kemasan' :
            'Product'
        );

        $('.description-input').prop('readonly', false).css('background', '');
        applyDescriptionDefaults(categoryCode);

        if (['ADMIN', 'HKI', 'CLS', 'KI', 'BB', 'KMS', 'ONG', 'PACK'].includes(categoryCode)) {
            $('.product-required').hide();
        } else {
            $('.product-required').show();
        }

        // Sembunyikan link "buat produk" untuk BB/KMS/PACK
        if (['BB', 'KMS', 'PACK'].includes(categoryCode)) {
            $('.btn-tambah-produk-cepat').hide();
        } else {
            $('.btn-tambah-produk-cepat').show();
        }
    }

    function filterSuppliers() {
        let categoryCode = $('select[name="po_category"]').val();
        let supplierSelect = $('select[name="supplier_id"]');
        let currentSupplierId = supplierSelect.val();
        
        if (!categoryCode) return;
        
        // Store all options on first run
        if (!window.allSupplierOptions) {
            window.allSupplierOptions = supplierSelect.find('option').clone();
        }

        // Destroy Select2 before manipulating options
        if (supplierSelect.hasClass('select2-hidden-accessible')) {
            supplierSelect.select2('destroy');
        }

        // Clear and rebuild options
        supplierSelect.empty();
        window.allSupplierOptions.each(function() {
            let option = $(this).clone();
            let supplierTypeCode = option.data('type-code');
            
            // Always add empty option
            if (option.val() === "") { 
                supplierSelect.append(option); 
                return; 
            }

            let isVisible = false;
            if (['KMS', 'PACK'].includes(categoryCode)) {
                isVisible = (['SPLY_PACKAGING', 'SPLY_RAW_MAT_PKG'].includes(supplierTypeCode));
            } else if (['FG', 'ADMIN', 'HKI', 'UJI', 'HALAL', 'REG'].includes(categoryCode)) {
                isVisible = (supplierTypeCode === 'SPLY_PRODUCTION');
            } else {
                isVisible = true;
            }

            if (isVisible) {
                if (option.val() == currentSupplierId) {
                    option.attr('selected', 'selected');
                }
                supplierSelect.append(option);
            }
        });
        
        // Reinitialize Select2
        supplierSelect.select2({
            placeholder: 'Select Supplier',
            allowClear: true
        });
        
        // Set the value back if it's still in the filtered list
        if (currentSupplierId && supplierSelect.find('option[value="' + currentSupplierId + '"]').length > 0) {
            supplierSelect.val(currentSupplierId).trigger('change');
        }
    }

    function filterProducts() {
        // Product search is now AJAX-based — no need to filter options
    }

    function fetchProductsByCustomer(customerId) {
        // Clear product selections when customer changes (AJAX Select2 handles search)
        $('.product-select').each(function() {
            if ($(this).val()) {
                $(this).val(null).trigger('change');
            }
        });
    }

    // Katalog brand diambil dari select Brand header (lengkap dengan relasi customer).
    function getBrandCatalog() {
        let catalog = [];
        $('#po-form select[name="brand_id"] option').each(function() {
            let $opt = $(this);
            let id = $opt.val();
            if (!id) return;

            let customerIds = ($opt.data('customer-ids') || '').toString()
                .split(',')
                .map(function(s) { return s.trim(); })
                .filter(Boolean);

            let primaryCustomerId = $opt.data('customer-id');
            if (primaryCustomerId && customerIds.indexOf(String(primaryCustomerId)) === -1) {
                customerIds.push(String(primaryCustomerId));
            }

            catalog.push({ id: id, text: $opt.text().trim(), customerIds: customerIds });
        });
        return catalog;
    }

    // Isi ulang dropdown Brand pada baris item sesuai customer yang dipilih di header.
    function applyCustomerFilterToBrandSelect($select) {
        if (!$select || !$select.length) return;

        let customerId = $('select[name="customer_id"]').val();
        let currentValue = $select.val();
        let catalog = getBrandCatalog();

        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }

        $select.empty().append('<option value="">Pilih Brand</option>');
        catalog.forEach(function(brand) {
            if (!customerId || brand.customerIds.indexOf(String(customerId)) !== -1) {
                $select.append(new Option(brand.text, brand.id));
            }
        });

        if (currentValue && $select.find('option[value="' + currentValue + '"]').length) {
            $select.val(currentValue);
        } else {
            $select.val('');
        }

        initBrandSelect($select);
    }

    function filterBrands() {
        $('#items-table .brand-select').each(function() {
            applyCustomerFilterToBrandSelect($(this));
        });
    }

    function filterCustomersByBrand() {
        let brandOption = $('select[name="brand_id"] option:selected');
        let customerSelect = $('select[name="customer_id"]');
        let currentCustomerId = customerSelect.val();

        if (!window.allCustomerOptions) {
            window.allCustomerOptions = customerSelect.find('option').clone();
        }

        let brandId = brandOption.val();
        let customerIds = brandOption.data('customer-ids');
        let allowedIds = customerIds ? customerIds.toString().split(',').map(s => s.trim()) : [];

        // Destroy Select2 before manipulating options
        if (customerSelect.hasClass('select2-hidden-accessible')) {
            customerSelect.select2('destroy');
        }

        customerSelect.empty();
        window.allCustomerOptions.each(function () {
            let option = $(this).clone();
            if (option.val() === '') {
                customerSelect.append(option);
                return;
            }
            if (!brandId || allowedIds.length === 0) {
                customerSelect.append(option);
                return;
            }
            if (allowedIds.includes(option.val().toString())) {
                customerSelect.append(option);
            }
        });

        // Reinitialize Select2
        customerSelect.select2({ placeholder: 'Select Customer', allowClear: true });

        // Restore previous value if still valid, else clear
        if (currentCustomerId && customerSelect.find('option[value="' + currentCustomerId + '"]').length) {
            customerSelect.val(currentCustomerId).trigger('change');
        } else {
            customerSelect.val('').trigger('change');
        }
    }

    $('input[name="po_date"]').on('change input', checkSequenceUpdate);
    $('select[name="customer_id"]').on('change', function() { filterBrands(); fetchProductsByCustomer($(this).val()); });
    $('select[name="brand_id"]').on('change', function() {
        if ($(this).closest('#modalTambahProduk').length) return;
        composePoNumber(); filterCustomersByBrand();
        $('.product-select').each(function() {
            if ($(this).val()) {
                $(this).val(null).trigger('change');
            }
        });

        let headerBrandId = $(this).val();
        $('#items-table .brand-select').val(headerBrandId).trigger('change');
    });
    $('select[name="po_category"]').on('change', function() {
        composePoNumber();
        filterSuppliers();
        toggleExtraColumns();
        toggleRequiredFields();
        toggleItemFields();
        // Update placeholder di semua product select
        var cat = $(this).val();
        $('.product-select').each(function() {
            var sel = $(this);
            if (sel.data('select2')) {
                sel.select2('destroy');
            }
            initProductSelect(sel);
        });
    });

    // Tambah Produk Baru — buka modal
    $(document).on('click', '.btn-tambah-produk-cepat', function() {
        var $select = $(this).closest('td').find('.product-select');
        $('#modalTambahProduk').data('target-select', $select).modal('show');
    });

    // Simpan produk dari modal
    $('#btnSimpanProdukCepat').on('click', function() {
        var form = $('#formTambahProduk');
        var name = form.find('input[name="name"]').val().trim();
        var brandId = form.find('select[name="brand_id"]').val();

        if (!name) {
            Swal.fire('Error', 'Nama produk harus diisi', 'error');
            return;
        }

        // Check existing products first
        $.get('{{ route("products.search-existing") }}', { name: name, brand_id: brandId })
            .done(function(existing) {
                if (existing && existing.length > 0) {
                    var list = existing.map(function(p) {
                        return '<li><strong>' + escHtml(p.name) + '</strong> (Brand: ' + escHtml(p.brand_name) + ')</li>';
                    }).join('');

                    Swal.fire({
                        title: 'Produk Mirip Ditemukan!',
                        html: 'Produk dengan nama mirip sudah ada:<br><ul style=\"text-align:left;margin-top:10px;\">' + list + '</ul><br>Apakah tetap ingin membuat produk baru?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Tetap Buat',
                        cancelButtonText: 'Batal'
                    }).then(function(result) {
                        if (result.isConfirmed) {
                            saveQuickProduct(form);
                        }
                    });
                } else {
                    saveQuickProduct(form);
                }
            })
            .fail(function() {
                saveQuickProduct(form);
            });
    });

    function saveQuickProduct(form) {
        var data = form.serialize();

        $.post('{{ route("products.quick-store") }}', data)
            .done(function(res) {
                if (res.success) {
                    var $select = $('#modalTambahProduk').data('target-select');

                    if ($select.hasClass('select2-hidden-accessible')) {
                        $select.select2('destroy');
                    }
                    $select.append(new Option(res.product.text, res.product.id));
                    $select.val(res.product.id);
                    initProductSelect($select);

                    $('#modalTambahProduk').modal('hide');
                    form[0].reset();
                }
            })
            .fail(function(xhr) {
                var msg = xhr.responseJSON?.message || 'Gagal menyimpan produk';
                Swal.fire({ icon: 'error', title: 'Error', text: msg });
            });
    }

    function initFormulationSelect(selector, dropdownParent) {
        $(selector).select2({
            placeholder: '-- Tanpa Formulasi --',
            allowClear: true,
            dropdownParent: dropdownParent,
            ajax: {
                url: '{{ route("products.search-formulations") }}',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { q: params.term };
                },
                processResults: function (data) {
                    return { results: data.results || [] };
                },
                cache: true
            },
            minimumInputLength: 0
        });
    }

    // Init Select2 di modal + pre-select brand dari header PO
    $('#modalTambahProduk').on('shown.bs.modal', function() {
        $(this).find('.select2-modal').select2({ dropdownParent: $(this), width: '100%' });
        initFormulationSelect('.select2-formulation-modal', $(this));
        var brandId = $('select[name="brand_id"]').val();
        if (brandId) {
            $(this).find('select[name="brand_id"]').val(brandId).trigger('change');
        }
    });
    $('#modalTambahProduk').on('hidden.bs.modal', function() {
        $('#formTambahProduk')[0].reset();
    });

    composePoNumber();
    filterSuppliers();
    toggleExtraColumns();
    toggleRequiredFields();
    filterProducts();
    filterBrands();

    // Hapus penanda error begitu user memilih Brand/Formulasi.
    $(document).on('change', '#po-form select[name="brand_id"], #items-table .brand-select, #items-table .formulasi-select', function() {
        $(this).next('.select2-container').find('.select2-selection').css('border-color', '');
    });

    // AJAX Form Submit
    $('#po-form').on('submit', function(e) {
        e.preventDefault();

        if (!validateRequiredFields()) {
            return;
        }
        
        let formData = $(this).serialize();
        let submitBtn = $(this).find('button[type="submit"]');
        
        // Disable submit button
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        
        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    if (response.bpom_prompt && response.bpom_url) {
                        // Kategori LEGAL/REG: tawarkan pengajuan penamaan BPOM.
                        // Modal ini tidak bisa ditutup selain lewat dua tombol di bawah.
                        Swal.fire({
                            icon: 'question',
                            title: 'Ajukan Penamaan Registrasi BPOM?',
                            html: '<strong>' + (response.message || 'PO berhasil disimpan.') + '</strong><br><br>' +
                                  'Apakah Anda ingin langsung mengajukan penamaan registrasi BPOM untuk produk pada PO ini?',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, Ajukan',
                            cancelButtonText: 'Nanti Saja',
                            confirmButtonColor: '#28a745',
                            cancelButtonColor: '#6c757d',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showCloseButton: false
                        }).then(function(result) {
                            window.location.href = result.isConfirmed
                                ? response.bpom_url
                                : response.redirect;
                        });
                    } else {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message,
                            showConfirmButton: false,
                            timer: 1500
                        }).then(function() {
                            if (response.redirect) {
                                window.location.href = response.redirect;
                            }
                        });
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: response.message || 'Terjadi kesalahan saat menyimpan data.'
                    });
                    submitBtn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
                }
            },
            error: function(xhr) {
                let errorMessage = 'Terjadi kesalahan saat menyimpan data.';
                
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    let errors = xhr.responseJSON.errors;
                    errorMessage = Object.values(errors).flat().join('<br>');
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    html: errorMessage
                });
                
                submitBtn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
            }
        });
    });
});
</script>
@endpush
