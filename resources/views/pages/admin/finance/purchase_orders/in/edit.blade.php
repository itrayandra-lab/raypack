@extends('layouts.admin.app')
@section('title', 'Edit Purchase Order Internal')
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush
@section('content')

<div class="row">
    <div class="col-md-12">
        <form action="{{ route($routePrefix . '.update', $purchaseOrder->id) }}" method="POST" id="po-form">
            @csrf
            @method('PUT')
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Edit Purchase Order Internal</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PO Number
                                    <small id="po-number-custom-badge" class="text-warning">
                                        <i class="fa fa-pencil"></i> Custom
                                        &mdash; <a href="#" id="reset-po-number" style="font-size:11px">Reset ke auto</a>
                                    </small>
                                </label>
                                <input type="text" name="po_number" class="form-control" value="{{ $purchaseOrder->po_number }}" placeholder="Auto-generated">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PO Date <span class="text-danger">*</span></label>
                                <input type="date" name="po_date" class="form-control" value="{{ $purchaseOrder->po_date->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Category <span class="text-danger">*</span></label>
                                <select name="po_category" class="form-control select2" required>
                                    <option value="">Select Category</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->code }}" {{ $purchaseOrder->po_category == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Brand <span class="text-danger">*</span></label>
                                <select name="brand_id" class="form-control select2" required>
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
                                            data-customer-ids="{{ implode(',', $allCustomerIds) }}"
                                            {{ $purchaseOrder->brand_id == $brand->id ? 'selected' : '' }}>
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
                                        <option value="{{ $customer->id }}" {{ $purchaseOrder->customer_id == $customer->id ? 'selected' : '' }}>{{ $customer->full_name }}</option>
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
                                        <option value="{{ $supplier->id }}" data-type-code="{{ $supplier->type->code ?? '' }}" {{ $purchaseOrder->supplier_id == $supplier->id ? 'selected' : '' }}>{{ $supplier->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Hidden fields for currency (default IDR) -->
                    <input type="hidden" name="currency_id" value="{{ $purchaseOrder->currency_id }}">

                    <hr>
                    <h4>Items</h4>
                    <table class="table table-bordered" id="items-table" style="table-layout:fixed;word-wrap:break-word;">
                        <thead>
                            <tr>
                                <th width="15%" class="col-deskripsi">Deskripsi</th>
                                <th width="18%">Product <span class="text-danger product-required">*</span></th>
                                <th width="8%" class="col-netto">Netto</th>
                                <th width="8%" class="col-satuan">Satuan</th>
                                <th width="17%" class="col-formulasi">Formulasi</th>
                                <th width="7%">Qty</th>
                                <th width="10%">Price</th>
                                <th width="10%">Total</th>
                                <th width="7%"><button type="button" class="btn btn-success btn-sm add-row"><i class="fa fa-plus"></i></button></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($purchaseOrder->items as $index => $item)
                            <tr class="item-row">
                                <td class="col-deskripsi">
                                    <input type="hidden" name="items[{{ $index }}][_id]" value="{{ $item->id }}">
                                    <input type="text" name="items[{{ $index }}][description]" class="form-control description-input" placeholder="Type description..." value="{{ $item->description }}">
                                </td>
                                <td>
                                    <select name="items[{{ $index }}][product_id]" class="form-control select2 product-select">
                                        <option value="">Select Product</option>
                                        @foreach($products as $prod)
                                            <option value="{{ $prod->id }}" 
                                                data-brand-id="{{ $prod->brand_id }}"
                                                data-variants="{{ json_encode($prod->variants->map(function($v){ return ['id' => $v->id, 'netto' => $v->netto, 'uom_id' => $v->uom_id, 'uom_symbol' => $v->uom->symbol ?? '']; })) }}"
                                                data-formula-id="{{ $prod->formulation->id ?? '' }}"
                                                data-formula-text="{{ $prod->formulation ? ($prod->formulation->formula_no . ' - ' . $prod->formulation->product_name) : '' }}"
                                                {{ $item->product_id == $prod->id ? 'selected' : '' }}>
                                                {{ $prod->brand->brand_name ?? 'No Brand' }} - {{ $prod->name ?? '-' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="col-netto">
                                    <select name="items[{{ $index }}][netto]" class="form-control netto-select">
                                        <option value="">-</option>
                                        @if($item->product)
                                            @foreach($item->product->variants as $v)
                                                @php
                                                    $formattedNetto = rtrim(rtrim(number_format($v->netto, 3, ',', '.'), '0'), ',');
                                                @endphp
                                                <option value="{{ $v->netto }}" data-uom-id="{{ $v->uom_id }}" {{ $item->netto == $v->netto ? 'selected' : '' }}>{{ $formattedNetto }}</option>
                                            @endforeach
                                        @elseif($item->netto)
                                            @php
                                                $formattedNetto = rtrim(rtrim(number_format($item->netto, 3, ',', '.'), '0'), ',');
                                            @endphp
                                            <option value="{{ $item->netto }}" selected>{{ $formattedNetto }}</option>
                                        @endif
                                    </select>
                                </td>
                                <td class="col-satuan">
                                    <select name="items[{{ $index }}][uom_id]" class="form-control satuan-select">
                                        <option value="">-</option>
                                        @foreach($uoms as $uom)
                                            <option value="{{ $uom->id }}" {{ $item->uom_id == $uom->id ? 'selected' : '' }}>{{ $uom->symbol }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="col-formulasi">
                                    <select name="items[{{ $index }}][formula_id]" class="form-control formulasi-select">
                                        <option value="">-</option>
                                        @foreach($formulas as $formula)
                                            <option value="{{ $formula->id }}" {{ $item->formula_id == $formula->id ? 'selected' : '' }}>{{ $formula->formula_no }} - {{ $formula->product_name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" name="items[{{ $index }}][qty]" class="form-control qty-input" value="{{ $item->qty }}" min="1" required></td>
                                <td><input type="text" name="items[{{ $index }}][price_per_qty]" class="form-control price-input" value="{{ number_format($item->price_per_qty, 2, ',', '.') }}" required></td>
                                <td><input type="text" class="form-control subtotal-input" value="{{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}" readonly></td>
                                <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i></button></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="row">
                        <div class="col-md-6 col-md-offset-6">
                            <table class="table">
                                <tr>
                                    <th>Subtotal</th>
                                    <td><input type="text" id="grand-subtotal" class="form-control" readonly value="{{ number_format($purchaseOrder->subtotal, 2, ',', '.') }}"></td>
                                </tr>
                                <tr>
                                    <th>
                                        Tax Status 
                                        <label class="radio-inline"><input type="radio" name="tax_status" value="yes" class="tax-status" {{ $purchaseOrder->tax_status ? 'checked' : '' }}> Yes</label>
                                        <label class="radio-inline"><input type="radio" name="tax_status" value="no" class="tax-status" {{ !$purchaseOrder->tax_status ? 'checked' : '' }}> No</label>
                                    </th>
                                    <td><input type="text" id="tax-amount" name="tax" class="form-control" readonly value="{{ number_format($purchaseOrder->tax, 2, ',', '.') }}"></td>
                                </tr>
                                <tr>
                                    <th>Grand Total</th>
                                    <td><input type="text" id="grand-total" name="grand_total" class="form-control" readonly value="{{ number_format($purchaseOrder->grand_total, 2, ',', '.') }}"></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                </div>
                <div class="panel-footer text-right">
                    <a href="{{ route($routePrefix . '.index') }}" class="btn btn-default">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update Purchase Order</button>
                </div>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    function formatCurrency(value) {
        if (!value) return '0,00';
        return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
    }
    
    function parseCurrency(value) {
        if (!value) return 0;
        let clean = value.toString().replace(/\./g, '').replace(',', '.');
        return parseFloat(clean) || 0;
    }

    function formatNetto(value) {
        if (value === undefined || value === null || value === '') return '-';
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(value);
    }

    function escHtml(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    $('.select2:not(.product-select):not(.formulasi-select)').select2();

    function initProductSelect(selector) {
        $(selector).select2({
            placeholder: "Select Product",
            allowClear: true,
            width: '100%'
        });
    }

    initProductSelect('.product-select');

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

    initFormulaSelect('.formulasi-select');

    let rowIdx = {{ $purchaseOrder->items->count() }};

    $('.add-row').click(function() {
        let brandId = $('select[name="brand_id"]').val();
        
        if (!brandId) {
            alert('Please select a brand first');
            return;
        }
        
        // Fetch products from server
        $.ajax({
            url: '{{ route($routePrefix . ".get-products") }}',
            method: 'GET',
            data: { brand_id: brandId },
            success: function(products) {
                let productOptions = '<option value="">Select Product</option>';
                products.forEach(function(prod) {
                    let variantsJson = JSON.stringify(prod.variants).replace(/'/g, "&apos;");
                    productOptions += `<option value="${prod.id}" 
                        data-brand-id="${prod.brand_id}"
                        data-variants='${variantsJson}'
                        data-formula-id="${prod.formula_id || ''}"
                        data-formula-text="${escHtml(prod.formula_text || '')}"
                    >${prod.text}</option>`;
                });
                
                let tr = `
                    <tr class="item-row">
                        <td class="col-deskripsi">
                            <input type="text" name="items[${rowIdx}][description]" class="form-control description-input" placeholder="Type description...">
                        </td>
                        <td>
                            <select name="items[${rowIdx}][product_id]" class="form-control product-select">
                                ${productOptions}
                            </select>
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
                            <select name="items[${rowIdx}][formula_id]" class="form-control formulasi-select">
                                <option value="">-</option>
                            </select>
                        </td>
                        <td><input type="number" name="items[${rowIdx}][qty]" class="form-control qty-input" value="1" min="1"></td>
                        <td><input type="text" name="items[${rowIdx}][price_per_qty]" class="form-control price-input" value="0"></td>
                        <td><input type="text" class="form-control subtotal-input" readonly></td>
                        <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i></button></td>
                    </tr>
                `;
                
                $('#items-table tbody').append(tr);
                
                // Get the new row
                let newRow = $('.item-row:last');
                
                // Initialize Select2 for product select
                let productSelect = newRow.find('.product-select');
                initProductSelect(productSelect);
                
                // Initialize Select2 for other selects
                newRow.find('.satuan-select').select2({
                    placeholder: 'Select',
                    allowClear: true
                });

                initFormulaSelect(newRow.find('.formulasi-select'));
                
                // Bind price input events
                let newPriceInput = newRow.find('.price-input');
                newPriceInput.on('blur', function() {
                    let val = parseCurrency($(this).val());
                    $(this).val(formatCurrency(val));
                    calculateTotals();
                });

                toggleExtraColumns();
                let catCode = $('select[name="po_category"]').val();
                if (catCode === 'FG') {
                    newRow.find('.description-input').prop('readonly', true).css('background', '#eee');
                } else if (catCode) {
                    newRow.find('.description-input').val(catCode);
                }
                rowIdx++;
            },
            error: function() {
                alert('Failed to load products');
            }
        });
    });

    // Remove filterProductsForRow function as it's no longer needed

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
            let qty = parseFloat(row.find('.qty-input').val()) || 0;
            let priceVal = row.find('.price-input').val();
            let price = parseCurrency(priceVal);
            let subtotal = qty * price;
            row.find('.subtotal-input').val(formatCurrency(subtotal));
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
        if (taxStatus === 'yes') taxAmount = totalSub * (taxRate / 100);
        $('#tax-amount').val(formatCurrency(taxAmount));
        $('#grand-total').val(formatCurrency(totalSub + taxAmount));
    }
    
    calculateTotals();

    const companyCode = "{{ $companyCode }}";
    let currentSequence = "{{ $currentSequence }}";
    let lastDate = $('input[name="po_date"]').val();
    let lastCategory = $('select[name="po_category"]').val();
    // Edit mode: field sudah terisi nilai existing, anggap sudah "custom"
    let userCustomizedPoNumber = true;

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

    function checkSequenceUpdate() {
        let poDate = $('input[name="po_date"]').val();
        let poCategory = $('select[name="po_category"]').val();
        if (!poDate || !poCategory) return;

        let lastD = new Date(lastDate);
        let newD = new Date(poDate);

        if (lastD.getMonth() !== newD.getMonth() || lastD.getFullYear() !== newD.getFullYear() || lastCategory !== poCategory) {
             $.ajax({
                url: "{{ route($routePrefix . '.generate-number') }}",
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

    function getRomanMonth(month) {
        const roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return roman[month - 1] || 'I';
    }

    function composePoNumber() {
        if (userCustomizedPoNumber) return; // Don't overwrite user's custom value

        let poDate = $('input[name="po_date"]').val();
        let brandOption = $('select[name="brand_id"] option:selected');
        let categoryOption = $('select[name="po_category"] option:selected');
        let brandCode = brandOption.data('code') || 'XXX';
        let categoryCode = $('select[name="po_category"]').val() || 'XXX';
        if (poDate) {
            let dateObj = new Date(poDate);
            let month = dateObj.getMonth() + 1;
            let monthRoman = getRomanMonth(month);
            let year = dateObj.getFullYear();
            let poNumber = `${currentSequence}/PO-${categoryCode}/${companyCode}-${brandCode}/${monthRoman}/${year}`;
            $('input[name="po_number"]').val(poNumber);
        }
    }

    $(document).on('change', '.product-select', function() {
        let option = $(this).find('option:selected');
        let row = $(this).closest('tr');
        let nettoSelect = row.find('.netto-select');
        
        nettoSelect.empty().append('<option value="">-</option>');
        row.find('.satuan-select').val('').trigger('change');
        let formulaSelect = row.find('.formulasi-select');
        if (formulaSelect.hasClass('select2-hidden-accessible')) {
            formulaSelect.select2('destroy');
        }
        formulaSelect.empty().append('<option value="">Pilih Formulasi</option>');

        if (option.val()) {
            let variants = option.data('variants');
            let formulaId = option.data('formula-id');
            
            if (variants && variants.length > 0) {
                variants.forEach(v => {
                    nettoSelect.append(`<option value="${v.netto}" data-uom-id="${v.uom_id}">${formatNetto(v.netto)}</option>`);
                });
                if (variants.length === 1) {
                    nettoSelect.val(variants[0].netto).trigger('change');
                }
            }
            if (formulaId) {
                let formulaText = option.data('formula-text');
                if (formulaText) {
                    formulaSelect.append(`<option value="${formulaId}" selected>${formulaText}</option>`);
                }
            }
        }
        initFormulaSelect(formulaSelect);
    });

    $(document).on('change', '.netto-select', function() {
        let option = $(this).find('option:selected');
        let row = $(this).closest('tr');
        let uomId = option.data('uom-id');
        row.find('.satuan-select').val(uomId || '').trigger('change');
    });

    function toggleExtraColumns() {
        let categoryCode = $('select[name="po_category"]').val();
        if (['ADMIN', 'HKI', 'UJI', 'HALAL', 'REG'].includes(categoryCode)) {
            $('.col-netto, .col-satuan').hide();
            $('.col-formulasi').show();
        } else if (categoryCode === 'PACK') {
            $('.col-netto, .col-satuan').show();
            $('.col-formulasi').hide();
        } else {
            $('.col-netto, .col-satuan, .col-formulasi').show();
        }
    }

    function toggleItemFields() {
        let categoryCode = $('select[name="po_category"]').val();
        $('.col-deskripsi').show();

        if (categoryCode === 'FG') {
            $('.description-input').prop('readonly', true).css('background', '#eee');
        } else {
            $('.description-input').prop('readonly', false).css('background', '');
            if (categoryCode) {
                $('.description-input').val(categoryCode);
            }
        }

        if (['ADMIN', 'HKI'].includes(categoryCode)) {
            $('.product-required').hide();
        } else {
            $('.product-required').show();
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
            if (categoryCode === 'PACK') {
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
        let brandId = $('select[name="brand_id"]').val();
        $('.product-select').each(function() {
            let select = $(this);
            
            // IMPORTANT: Save current value BEFORE any manipulation
            let currentValue = select.val();
            
            // Store all options on first run for this specific select
            if (!this.allOptions) {
                this.allOptions = select.find('option').clone();
            }

            // Clear and rebuild
            select.empty();
            
            this.allOptions.each(function() {
                let option = $(this).clone();
                let productBrandId = option.data('brand-id');
                let optionValue = option.val();
                
                // Show option if:
                // 1. It's empty option, OR
                // 2. No brand selected yet, OR
                // 3. Product brand matches selected brand, OR
                // 4. This is the currently selected value (keep it visible)
                let shouldShow = (
                    optionValue === "" || 
                    !brandId || 
                    productBrandId == brandId || 
                    optionValue == currentValue
                );
                
                if (shouldShow) {
                    // Mark as selected if it matches current value
                    if (optionValue == currentValue && currentValue !== "") {
                        option.prop('selected', true);
                    }
                    select.append(option);
                }
            });
            
            // Set the value back explicitly
            if (currentValue) {
                select.val(currentValue);
            }
            
            // Trigger change only if select2 is initialized
            if (select.hasClass('select2-hidden-accessible')) {
                select.trigger('change.select2');
            }
        });
    }

    function filterBrands() {
        // Brand selection now drives customer filter — not the other way around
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

        if (customerSelect.hasClass('select2-hidden-accessible')) {
            customerSelect.select2('destroy');
        }

        customerSelect.empty();
        window.allCustomerOptions.each(function () {
            let option = $(this).clone();
            if (option.val() === '') { customerSelect.append(option); return; }
            if (!brandId || allowedIds.length === 0) { customerSelect.append(option); return; }
            if (allowedIds.includes(option.val().toString())) { customerSelect.append(option); }
        });

        customerSelect.select2({ placeholder: 'Select Customer', allowClear: true });

        if (currentCustomerId && customerSelect.find('option[value="' + currentCustomerId + '"]').length) {
            customerSelect.val(currentCustomerId).trigger('change');
        } else {
            customerSelect.val('').trigger('change');
        }
    }

    $('input[name="po_date"]').on('change input', composePoNumber);
    $('select[name="customer_id"]').on('change', function() { filterBrands(); });
    $('select[name="brand_id"]').on('change', function() { composePoNumber(); filterProducts(); filterCustomersByBrand(); });
    $('select[name="po_category"]').on('change', function() { composePoNumber(); filterSuppliers(); toggleExtraColumns(); toggleItemFields(); });

    filterSuppliers();
    toggleExtraColumns();
    toggleItemFields();
    filterProducts();
    filterBrands();

    // AJAX Form Submit
    $('#po-form').on('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.text();
        submitBtn.prop('disabled', true).text('Updating...');
        
        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: response.message || 'Purchase Order updated successfully',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        window.location.href = response.redirect || '{{ route($routePrefix . ".index") }}';
                    });
                }
            },
            error: function(xhr) {
                let errorMsg = 'An error occurred';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    errorMsg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    html: errorMsg
                });
                
                submitBtn.prop('disabled', false).text(originalText);
            }
        });
    });
});
</script>
@endpush
