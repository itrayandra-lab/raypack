@extends('layouts.admin.app')
@section('title', 'Edit Purchase Order')
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush
@section('content')

<div class="row">
    <div class="col-md-12">
        <form action="{{ route('purchase-orders.update', $purchaseOrder->id) }}" method="POST" id="PO-form">
            @csrf
            @method('PUT')
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Edit Purchase Order</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PO Number</label>
                                <input type="text" name="PO_number" class="form-control" value="{{ $purchaseOrder->PO_number }}" readonly placeholder="Auto-generated">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PO Date <span class="text-danger">*</span></label>
                                <input type="date" name="PO_date" class="form-control" value="{{ $purchaseOrder->PO_date }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Category <span class="text-danger">*</span></label>
                                <select name="PO_category" class="form-control select2" required>
                                    <option value="">Select Category</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" data-code="{{ $cat->code }}" {{ $purchaseOrder->PO_category == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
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
                                <label>Brand <span class="text-danger">*</span></label>
                                <select name="brand_id" class="form-control select2" required>
                                    <option value="">Select Brand</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}" data-code="{{ $brand->brand_code }}" data-customer-id="{{ $brand->customer_id }}" {{ $purchaseOrder->brand_id == $brand->id ? 'selected' : '' }}>{{ $brand->brand_name }}</option>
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

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Currency <span class="text-danger">*</span></label>
                                <select name="currency_id" class="form-control select2" required>
                                    <option value="">Select Currency</option>
                                    @foreach($currencies as $curr)
                                        <option value="{{ $curr->id }}" {{ $purchaseOrder->currency_id == $curr->id ? 'selected' : '' }}>{{ $curr->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h4>Items</h4>
                    <table class="table table-bordered" id="items-table">
                        <thead>
                            <tr>
                                <th width="25%">Product / Description</th>
                                <th width="8%" class="col-netto">Netto</th>
                                <th width="8%" class="col-satuan">Satuan</th>
                                <th width="20%" class="col-formulasi">Formulasi</th>
                                <th width="7%">Qty</th>
                                <th width="12%">Price</th>
                                <th width="12%">Total</th>
                                <th width="8%"><button type="button" class="btn btn-success btn-sm add-row"><i class="fa fa-plus"></i></button></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($purchaseOrder->items as $index => $item)
                            <tr class="item-row">
                                <td>
                                    <select name="items[{{ $index }}][product_or_description]" class="form-control select2 product-select">
                                        <option value="">Select Product or Type Description</option>
                                        @foreach($products as $prod)
                                            <option value="{{ $prod->id }}" 
                                                data-brand-id="{{ $prod->brand_id }}"
                                                data-variants="{{ json_encode($prod->variants->map(function($v){ return ['id' => $v->id, 'netto' => $v->netto, 'uom_id' => $v->uom_id, 'uom_symbol' => $v->uom->symbol ?? '']; })) }}"
                                                data-formula-id="{{ $prod->formulation->id ?? '' }}"
                                                {{ $item->product_id == $prod->id ? 'selected' : '' }}>
                                                {{ $prod->brand->brand_name ?? 'No Brand' }} {{ $prod->name }} {{ $prod->no_bpom ?? '-' }}
                                            </option>
                                        @endforeach
                                        @if(!$item->product_id && $item->description)
                                            <option value="{{ $item->description }}" selected>{{ $item->description }}</option>
                                        @endif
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
                                    <select name="items[{{ $index }}][formula_id]" class="form-control formulasi-select select2-formula" style="width: 100%;">
                                        <option value="">Pilih Formulasi</option>
                                        @foreach($formulas as $formula)
                                            <option value="{{ $formula->id }}" {{ $item->formula_id == $formula->id ? 'selected' : '' }}>{{ $formula->formula_no }}</option>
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
                    <a href="{{ route('purchase-orders.index') }}" class="btn btn-default">Cancel</a>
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
    // Form Submit with AJAX
    $('#PO-form').on('submit', function(e) {
        e.preventDefault();
        
        let form = $(this);
        let submitBtn = form.find('button[type="submit"]');
        let originalBtnText = submitBtn.html();
        
        // Disable submit button
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Updating...');
        
        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        showConfirmButton: false,
                        timer: 1500
                    }).then(function() {
                        window.location.href = response.redirect;
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message || 'Something went wrong'
                    });
                    submitBtn.prop('disabled', false).html(originalBtnText);
                }
            },
            error: function(xhr) {
                let errorMessage = 'Something went wrong';
                
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    if (errors) {
                        errorMessage = '<ul style="text-align: left;">';
                        $.each(errors, function(key, value) {
                            errorMessage += '<li>' + value[0] + '</li>';
                        });
                        errorMessage += '</ul>';
                    } else if (xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    html: errorMessage
                });
                
                submitBtn.prop('disabled', false).html(originalBtnText);
            }
        });
    });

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

    $('.select2:not(.product-select):not(.select2-formula)').select2();

    function initProductSelect(selector) {
        $(selector).select2({
            tags: true,
            placeholder: "Select Product or Type Description",
            allowClear: true,
            createTag: function (params) {
                var term = $.trim(params.term);
                if (term === '') return null;
                return { id: term, text: term, newTag: true };
            }
        });
    }
    
    function initFormulaSelect(selector) {
        $(selector).select2({
            ajax: {
                url: '{{ route("purchase-orders.search-formulas") }}',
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

    let rowIdx = {{ $purchaseOrder->items->count() }};

    $('.add-row').click(function() {
        let brandId = $('select[name="brand_id"]').val();
        
        if (!brandId) {
            alert('Please select a brand first');
            return;
        }
        
        $.ajax({
            url: '{{ route("purchase-orders.get-products") }}',
            method: 'GET',
            data: { brand_id: brandId },
            success: function(products) {
                let productOptions = '<option value="">Select Product or Type Description</option>';
                products.forEach(function(prod) {
                    let variantsJson = JSON.stringify(prod.variants).replace(/'/g, "&apos;");
                    productOptions += `<option value="${prod.id}" 
                        data-brand-id="${prod.brand_id}"
                        data-variants='${variantsJson}'
                        data-formula-id="${prod.formula_id || ''}"
                    >${prod.text}</option>`;
                });
                
                let tr = `
                    <tr class="item-row">
                        <td>
                            <select name="items[${rowIdx}][product_or_description]" class="form-control product-select">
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
                            <select name="items[${rowIdx}][formula_id]" class="form-control formulasi-select select2-formula" style="width: 100%;">
                                <option value="">Pilih Formulasi</option>
                            </select>
                        </td>
                        <td><input type="number" name="items[${rowIdx}][qty]" class="form-control qty-input" value="1" min="1" required></td>
                        <td><input type="text" name="items[${rowIdx}][price_per_qty]" class="form-control price-input" value="0" required></td>
                        <td><input type="text" class="form-control subtotal-input" readonly></td>
                        <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i></button></td>
                    </tr>
                `;
                
                $('#items-table tbody').append(tr);
                let newRow = $('.item-row:last');
                let productSelect = newRow.find('.product-select');
                initProductSelect(productSelect);
                initFormulaSelect(newRow.find('.select2-formula'));
                newRow.find('.satuan-select').select2({ placeholder: 'Select', allowClear: true });
                let newPriceInput = newRow.find('.price-input');
                newPriceInput.on('blur', function() {
                    let val = parseCurrency($(this).val());
                    $(this).val(formatCurrency(val));
                    calculateTotals();
                });
                toggleExtraColumns();
                rowIdx++;
            },
            error: function() {
                alert('Failed to load products');
            }
        });
    });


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

    $(document).on('change', '.product-select', function() {
        let option = $(this).find('option:selected');
        let row = $(this).closest('tr');
        let nettoSelect = row.find('.netto-select');
        nettoSelect.empty().append('<option value="">-</option>');
        row.find('.satuan-select').val('').trigger('change');
        row.find('.formulasi-select').val('').trigger('change');
        if (option.val() && !option.data('newTag')) {
            let variants = option.data('variants');
            let formulaId = option.data('formula-id');
            if (variants && variants.length > 0) {
                variants.forEach(v => {
                    nettoSelect.append(`<option value="${v.netto}" data-uom-id="${v.uom_id}">${formatNetto(v.netto)}</option>`);
                });
                if (variants.length === 1) nettoSelect.val(variants[0].netto).trigger('change');
            }
            row.find('.formulasi-select').val(formulaId).trigger('change');
        }
    });

    $(document).on('change', '.netto-select', function() {
        let option = $(this).find('option:selected');
        let row = $(this).closest('tr');
        let uomId = option.data('uom-id');
        row.find('.satuan-select').val(uomId || '').trigger('change');
    });


    function toggleExtraColumns() {
        let categoryCode = $('select[name="PO_category"] option:selected').data('code');
        if (categoryCode === 'LEGAL') {
            $('.col-netto, .col-satuan').hide();
            $('.col-formulasi').show();
        } else if (categoryCode === 'PACK') {
            $('.col-netto, .col-satuan').show();
            $('.col-formulasi').hide();
        } else {
            $('.col-netto, .col-satuan, .col-formulasi').show();
        }
    }

    function filterSuppliers() {
        let categoryCode = $('select[name="PO_category"] option:selected').data('code');
        let supplierSelect = $('select[name="supplier_id"]');
        let currentSupplierId = supplierSelect.val();
        
        if (!categoryCode) return;
        
        if (!window.allSupplierOptions) {
            window.allSupplierOptions = supplierSelect.find('option').clone();
        }

        if (supplierSelect.hasClass('select2-hidden-accessible')) {
            supplierSelect.select2('destroy');
        }

        supplierSelect.empty();
        window.allSupplierOptions.each(function() {
            let option = $(this).clone();
            let supplierTypeCode = option.data('type-code');
            
            if (option.val() === "") { 
                supplierSelect.append(option); 
                return; 
            }

            let isVisible = false;
            if (categoryCode === 'PACK') {
                isVisible = (['SPLY_PACKAGING', 'SPLY_RAW_MAT_PKG'].includes(supplierTypeCode));
            } else if (['FG', 'BULK', 'LEGAL'].includes(categoryCode)) {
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
        
        supplierSelect.select2({ placeholder: 'Select Supplier', allowClear: true });
        
        if (currentSupplierId && supplierSelect.find('option[value="' + currentSupplierId + '"]').length > 0) {
            supplierSelect.val(currentSupplierId).trigger('change');
        }
    }


    function filterProducts() {
        let brandId = $('select[name="brand_id"]').val();
        $('.product-select').each(function() {
            let select = $(this);
            let currentValue = select.val();
            
            if (!this.allOptions) {
                this.allOptions = select.find('option').clone();
            }

            select.empty();
            
            this.allOptions.each(function() {
                let option = $(this).clone();
                let productBrandId = option.data('brand-id');
                let optionValue = option.val();
                
                let shouldShow = (
                    optionValue === "" || 
                    !brandId || 
                    !productBrandId || 
                    productBrandId == brandId || 
                    optionValue == currentValue
                );
                
                if (shouldShow) {
                    if (optionValue == currentValue && currentValue !== "") {
                        option.prop('selected', true);
                    }
                    select.append(option);
                }
            });
            
            if (currentValue) {
                select.val(currentValue);
            }
            
            if (select.hasClass('select2-hidden-accessible')) {
                select.trigger('change.select2');
            }
        });
    }

    function filterBrands() {
        let customerId = $('select[name="customer_id"]').val();
        let brandSelect = $('select[name="brand_id"]');
        let currentBrandId = brandSelect.val();
        
        if (!window.allBrandOptions) {
            window.allBrandOptions = brandSelect.find('option').clone();
        }

        brandSelect.empty();
        window.allBrandOptions.each(function() {
            let option = $(this).clone();
            let brandCustomerId = option.data('customer-id');
            
            if (option.val() === "") {
                brandSelect.append(option);
                return;
            }

            if (!customerId) {
                brandSelect.append(option);
                return;
            }

            if (brandCustomerId == customerId) {
                if (option.val() == currentBrandId) {
                    option.attr('selected', 'selected');
                }
                brandSelect.append(option);
            }
        });
        
        if (currentBrandId && !brandSelect.find('option[value="' + currentBrandId + '"]').length) {
            brandSelect.val('').trigger('change');
        }
        
        brandSelect.trigger('change.select2');
    }

    $('select[name="customer_id"]').on('change', function() { filterBrands(); });
    $('select[name="brand_id"]').on('change', function() { filterProducts(); });
    $('select[name="PO_category"]').on('change', function() { filterSuppliers(); toggleExtraColumns(); });

    filterSuppliers();
    toggleExtraColumns();
    filterProducts();
    filterBrands();
});
</script>
@endpush

