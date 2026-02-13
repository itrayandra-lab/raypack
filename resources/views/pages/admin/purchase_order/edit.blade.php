@extends('layouts.admin.app')
@section('title', 'Edit Purchase Order')
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush
@section('content')

<div class="row">
    <div class="col-md-12">
        <form action="{{ route('purchase-orders.update', $purchaseOrder->id) }}" method="POST" id="po-form">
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
                                <label>PO Number <span class="text-danger">*</span></label>
                                <input type="text" name="po_number" class="form-control" value="{{ $purchaseOrder->po_number }}" readonly placeholder="Auto-generated">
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
                                <label>Brand <span class="text-danger">*</span></label>
                                <select name="brand_id" class="form-control select2" required>
                                    <option value="">Select Brand</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}" data-code="{{ $brand->brand_code }}" {{ $purchaseOrder->brand_id == $brand->id ? 'selected' : '' }}>{{ $brand->brand_name }}</option>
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
                                        <option value="{{ $customer->id }}" {{ $purchaseOrder->customer_id == $customer->id ? 'selected' : '' }}>{{ $customer->nama_customer }}</option>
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
                                        <option value="{{ $supplier->id }}" {{ $purchaseOrder->supplier_id == $supplier->id ? 'selected' : '' }}>{{ $supplier->supplier_name }}</option>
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
                                        <option value="{{ $cat->id }}" data-code="{{ $cat->code }}" {{ $purchaseOrder->po_category == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control select2" required>
                                    <option value="">Select Status</option>
                                    @foreach($statuses as $sts)
                                        <option value="{{ $sts->id }}" {{ $purchaseOrder->status == $sts->id ? 'selected' : '' }}>{{ $sts->name }}</option>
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
                                <th width="30%">Product / Description</th>
                                <th width="15%">Qty</th>
                                <th width="20%">Price</th>
                                <th width="20%">Subtotal</th>
                                <th width="15%">Notes</th>
                                <th width="5%"><button type="button" class="btn btn-success btn-sm add-row"><i class="fa fa-plus"></i></button></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($purchaseOrder->items as $index => $item)
                            <tr class="item-row">
                                <td>
                                    <select name="items[{{ $index }}][product_id]" class="form-control select2 product-select" >
                                        <option value="">Select Product</option>
                                        @foreach($products as $prod)
                                            <option value="{{ $prod->id }}" {{ $item->product_id == $prod->id ? 'selected' : '' }}>{{ $prod->name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="items[{{ $index }}][description]" class="form-control mt-1" value="{{ $item->description }}" placeholder="Free text description">
                                </td>
                                <td><input type="number" name="items[{{ $index }}][qty]" class="form-control qty-input" value="{{ $item->qty }}" min="1" required></td>
                                <td><input type="number" name="items[{{ $index }}][price_per_qty]" class="form-control price-input" value="{{ $item->price_per_qty }}" min="0" required></td>
                                <td><input type="text" class="form-control subtotal-input" value="{{ number_format($item->qty * $item->price_per_qty, 2, '.', '') }}" readonly></td>
                                <td><input type="text" name="items[{{ $index }}][notes]" class="form-control" value="{{ $item->notes }}"></td>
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
                                    <td><input type="text" id="grand-subtotal" class="form-control" readonly value="{{ $purchaseOrder->subtotal }}"></td>
                                </tr>
                                <tr>
                                    <th>
                                        Tax Status 
                                        <label class="radio-inline"><input type="radio" name="tax_status" value="yes" class="tax-status" {{ $purchaseOrder->tax_status ? 'checked' : '' }}> Yes</label>
                                        <label class="radio-inline"><input type="radio" name="tax_status" value="no" class="tax-status" {{ !$purchaseOrder->tax_status ? 'checked' : '' }}> No</label>
                                    </th>
                                    <td><input type="text" id="tax-amount" name="tax" class="form-control" readonly value="{{ $purchaseOrder->tax }}"></td>
                                </tr>
                                <tr>
                                    <th>Grand Total</th>
                                    <td><input type="text" id="grand-total" name="grand_total" class="form-control" readonly value="{{ $purchaseOrder->grand_total }}"></td>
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
    $('.select2').select2();

    let rowIdx = {{ $purchaseOrder->items->count() }};

    // Add Row
    $('.add-row').click(function() {
        let tr = `
            <tr class="item-row">
                <td>
                    <select name="items[${rowIdx}][product_id]" class="form-control select2 product-select">
                        <option value="">Select Product</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="items[${rowIdx}][description]" class="form-control mt-1" placeholder="Free text description">
                </td>
                <td><input type="number" name="items[${rowIdx}][qty]" class="form-control qty-input" value="1" min="1" required></td>
                <td><input type="number" name="items[${rowIdx}][price_per_qty]" class="form-control price-input" value="0" min="0" required></td>
                <td><input type="text" class="form-control subtotal-input" readonly></td>
                <td><input type="text" name="items[${rowIdx}][notes]" class="form-control"></td>
                <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i></button></td>
            </tr>
        `;
        $('#items-table tbody').append(tr);
        $('.select2').select2();
        rowIdx++;
    });

    // Remove Row
    $(document).on('click', '.remove-row', function() {
        if ($('#items-table tbody tr').length > 1) {
            $(this).closest('tr').remove();
            calculateTotals();
        }
    });

    // Calculate Row Subtotal and Grand Totals
    $(document).on('input change', '.qty-input, .price-input, .tax-status', function() {
        let row = $(this).closest('tr');
        if (row.length) {
            let qty = parseFloat(row.find('.qty-input').val()) || 0;
            let price = parseFloat(row.find('.price-input').val()) || 0;
            row.find('.subtotal-input').val((qty * price).toFixed(2));
        }
        calculateTotals();
    });

    function calculateTotals() {
        let totalSub = 0;
        $('.subtotal-input').each(function() {
            totalSub += parseFloat($(this).val()) || 0;
        });

        $('#grand-subtotal').val(totalSub.toFixed(2));

        let taxStatus = $('input[name="tax_status"]:checked').val();
        let taxAmount = 0;
        let taxRate = 11; // Default fallback, should be dynamic ideally

        if (taxStatus === 'yes') {
            taxAmount = totalSub * (taxRate / 100);
        }

        $('#tax-amount').val(taxAmount.toFixed(2));
        $('#grand-total').val((totalSub + taxAmount).toFixed(2));
    }
    
    // Initial Calc
    calculateTotals();

    // Instant PO Number Logic (Edit Version - sequence is fixed)
    const companyCode = "{{ $companyCode }}";
    const currentSequence = "{{ $currentSequence }}";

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
            
            // Format: [Sequence]/PO-[CategoryCode]/[CompanyCode]-[BrandCode]/[MonthRoman]/[Year]
            let poNumber = `${currentSequence}/PO-${categoryCode}/${companyCode}-${brandCode}/${monthRoman}/${year}`;
            console.log("Edit Mode Composed PO Number:", poNumber);
            $('input[name="po_number"]').val(poNumber);
        }
    }

    // Listeners for PO Number
    $('input[name="po_date"]').on('change input', function() {
        composePoNumber();
    });

    $('select[name="brand_id"], select[name="po_category"]').on('select2:select select2:unselect change', function() {
        composePoNumber();
    });
});
</script>
@endpush
