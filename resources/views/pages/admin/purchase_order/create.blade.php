@extends('layouts.admin.app')
@section('title', 'Create Purchase Order')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section('content')

<div class="row">
    <div class="col-md-12">
        <form action="{{ route('purchase-orders.store') }}" method="POST" id="po-form">
            @csrf
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Create Purchase Order</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PO Number</label>
                                <input type="text" name="po_number" class="form-control" value="{{ $generatedPoNumber ?? '' }}" readonly placeholder="Auto-generated">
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
                                <label>Brand <span class="text-danger">*</span></label>
                                <select name="brand_id" class="form-control select2" required>
                                    <option value="">Select Brand</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}" data-code="{{ $brand->brand_code }}">{{ $brand->brand_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" class="form-control select2" required>
                                    <option value="">Select Supplier</option>
                                    @foreach($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}">{{ $supplier->supplier_name }}</option>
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
                                        <option value="{{ $customer->id }}">{{ $customer->nama_customer }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Category <span class="text-danger">*</span></label>
                                <select name="po_category" class="form-control select2" required>
                                    <option value="">Select Category</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" data-code="{{ $cat->code }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <!-- Status Hidden, Default Draft -->
                         <input type="hidden" name="status" value="{{ $defaultStatus ? $defaultStatus->id : '' }}">
                    </div>

                    <hr>
                    <h4>Items</h4>
                    <table class="table table-bordered" id="items-table">
                        <thead>
                            <tr>
                                <th width="30%">Product / Description</th>
                                <th width="15%">Qty</th>
                                <th width="20%">Price</th>
                                <th width="20%">Total</th>
                                <th width="15%">Notes</th>
                                <th width="5%"><button type="button" class="btn btn-success btn-sm add-row"><i class="fa fa-plus"></i></button></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="item-row">
                                <td>
                                    <select name="items[0][product_or_description]" class="form-control select2 product-select">
                                        <option value="">Select Product or Type Description</option>
                                        @foreach($products as $prod)
                                            <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" name="items[0][qty]" class="form-control qty-input" value="1" min="1" required></td>
                                <td><input type="text" name="items[0][price_per_qty]" class="form-control price-input" value="0" required></td>
                                <td><input type="text" class="form-control subtotal-input" readonly></td>
                                <td><input type="text" name="items[0][notes]" class="form-control"></td>
                                <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i></button></td>
                            </tr>
                        </tbody>
                    </table>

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
                    <a href="{{ route('purchase-orders.index') }}" class="btn btn-default">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Purchase Order</button>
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

    $('.select2').select2();

    // Initialize Product/Description Select2 with tags
    function initProductSelect(selector) {
        $(selector).select2({
            tags: true,
            placeholder: "Select Product or Type Description",
            allowClear: true,
            createTag: function (params) {
                var term = $.trim(params.term);
                if (term === '') {
                    return null;
                }
                return {
                    id: term,
                    text: term,
                    newTag: true 
                };
            }
        });
    }
    
    // Init existing
    initProductSelect('.product-select');

    let rowIdx = 1;

    // Add Row
    $('.add-row').click(function() {
        let tr = `
            <tr class="item-row">
                <td>
                    <select name="items[${rowIdx}][product_or_description]" class="form-control select2 product-select">
                        <option value="">Select Product or Type Description</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td><input type="number" name="items[${rowIdx}][qty]" class="form-control qty-input" value="1" min="1" required></td>
                <td><input type="text" name="items[${rowIdx}][price_per_qty]" class="form-control price-input" value="0" required></td>
                <td><input type="text" class="form-control subtotal-input" readonly></td>
                <td><input type="text" name="items[${rowIdx}][notes]" class="form-control"></td>
                <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i></button></td>
            </tr>
        `;
        $('#items-table tbody').append(tr);
        initProductSelect(`.item-row:last .product-select`);
        
        // Init price format for new row
        let newPriceInput = $(`.item-row:last .price-input`);
        newPriceInput.on('blur', function() {
            let val = parseCurrency($(this).val());
            $(this).val(formatCurrency(val));
            $(this).data('raw-value', val);
            calculateTotals();
        });
        
        rowIdx++;
    });

    // Remove Row
    $(document).on('click', '.remove-row', function() {
        if ($('#items-table tbody tr').length > 1) {
            $(this).closest('tr').remove();
            calculateTotals();
        }
    });

    // Handle Price Input Formatting
    $(document).on('blur', '.price-input', function() {
        let val = parseCurrency($(this).val());
        $(this).val(formatCurrency(val));
    });
    
    $(document).on('focus', '.price-input', function() {
        let val = parseCurrency($(this).val());
        if(val === 0) $(this).val('');
        else $(this).val(val);
    });

    // Calculate Row Subtotal and Grand Totals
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

    function getRomanMonth(month) {
        const roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return roman[month - 1] || 'I';
    }

    function composePoNumber() {
        let poDate = $('input[name="po_date"]').val();
        let brandOption = $('select[name="brand_id"] option:selected');
        let categoryOption = $('select[name="po_category"] option:selected');
        
        let brandCode = brandOption.data('code') || 'XXX';
        let categoryCode = categoryOption.data('code') || 'XXX';
        
        if (poDate) {
            let dateObj = new Date(poDate);
            let month = dateObj.getMonth() + 1;
            let monthRoman = getRomanMonth(month);
            let year = dateObj.getFullYear();
            
<<<<<<< HEAD
            // Format: {no_urut}/PO-{category_code}/{company_code}-{brand_code}/{bulan_romawi}/{tahun}
=======
>>>>>>> b0ffaead9940c1a378462ed239abbd364b8667dc
            let poNumber = `${currentSequence}/PO-${categoryCode}/${companyCode}-${brandCode}/${monthRoman}/${year}`;
            $('input[name="po_number"]').val(poNumber);
        }
    }

    function checkSequenceUpdate() {
        let poDate = $('input[name="po_date"]').val();
        if (!poDate) return;

        let lastD = new Date(lastDate);
        let newD = new Date(poDate);

        // Reset sequence if month or year changes
        if (lastD.getMonth() !== newD.getMonth() || lastD.getFullYear() !== newD.getFullYear()) {
             $.ajax({
                url: "{{ route('purchase-orders.generate-number') }}",
                type: "GET",
                data: { po_date: poDate },
                success: function(response) {
<<<<<<< HEAD
                    if(response.next_sequence) {
                        currentSequence = response.next_sequence;
=======
                    if(response.po_number) {
                        currentSequence = response.po_number.split('/')[0];
>>>>>>> b0ffaead9940c1a378462ed239abbd364b8667dc
                        lastDate = poDate;
                        composePoNumber();
                    }
                }
            });
        } else {
            composePoNumber();
        }
    }

<<<<<<< HEAD
    // Listeners
=======
    composePoNumber();

>>>>>>> b0ffaead9940c1a378462ed239abbd364b8667dc
    $('input[name="po_date"]').on('change input', function() {
        checkSequenceUpdate();
    });

    $('select[name="brand_id"], select[name="po_category"]').on('change', function() {
        composePoNumber();
    });

    // Initial composition
    composePoNumber();
});
</script>
@endpush
