@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('formulas.store') }}" method="POST">
                    @csrf
                    
                    <!-- Basic Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Dasar</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="radio-inline">
                                    <input type="radio" name="create_manual_request" value="0" checked> Pilih Request Existing
                                </label>
                                <label class="radio-inline">
                                    <input type="radio" name="create_manual_request" value="1"> Buat Request Internal (Manual)
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Existing Request Section -->
                    <div id="existing-request-section">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Sample Request <span class="text-danger">*</span></label>
                                    <select name="sample_request_id" class="form-control select2" id="sample-request-select">
                                        <option value="">Pilih Sample Request</option>
                                        @foreach($approvedRequests as $request)
                                            <option value="{{ $request->id }}" 
                                                    data-customer="{{ $request->customer_id }}"
                                                    data-product="{{ $request->product_name }}"
                                                    data-sales-id="{{ $request->creator ? $request->creator->employee_id : '' }}">
                                                {{ $request->no_request }} - {{ $request->product_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Customer <span class="text-danger">*</span></label>
                                    <select name="customer_id" class="form-control select2" required id="customer-select">
                                        <option value="">Pilih Customer</option>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}">{{ $customer->nama_customer }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Manual Request Section -->
                    <div id="manual-request-section" style="display: none;">
                        <input type="hidden" name="customer_id" value="10" disabled id="manual-customer-id">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Customer <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" value="Lunaray Cahya Abadi" readonly>
                                    <small class="text-muted">Default untuk Inovasi Internal</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Kategori Produk <span class="text-danger">*</span></label>
                                    <select name="category_id" class="form-control select2" id="manual_category_id">
                                        <option value="">Pilih Kategori</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->category_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Jenis Permintaan <span class="text-danger">*</span></label>
                                    <select name="type_request" class="form-control select2" id="manual_type_request">
                                        <option value="">Pilih Jenis</option>
                                        @foreach(type_request_samples() as $type)
                                            <option value="{{ $type }}">{{ $type }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Tujuan Produk <span class="text-danger">*</span></label>
                                    <select name="product_purpose" class="form-control select2" id="manual_product_purpose">
                                        <option value="">Pilih Tujuan</option>
                                        @foreach(product_purposeds() as $purpose)
                                            <option value="{{ $purpose }}">{{ $purpose }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Shared Fields -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>No Percobaan <span class="text-danger">*</span></label>
                                <input type="text" name="trial_no" class="form-control" value="1" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Formulasi <span class="text-danger">*</span></label>
                                <input type="date" name="trial_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Nama Produk <span class="text-danger">*</span></label>
                                <input type="text" name="product_name" class="form-control" required id="product-name-input">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Team Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-users"></i> Tim Formulasi</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Sales (Marketing)</label>
                                <select name="sales_id" class="form-control select2">
                                    <option value="">Pilih Sales</option>
                                    @foreach($marketingEmployees as $employee)
                                        <option value="{{ $employee->id }}">{{ $employee->company->nama ?? $employee->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Formulator (R&D)</label>
                                <select name="formulator_id" class="form-control select2">
                                    <option value="">Pilih Formulator</option>
                                    @foreach($rndEmployees as $employee)
                                        <option value="{{ $employee->id }}" {{ auth()->user()->employee_id == $employee->id ? 'selected' : '' }}>{{ $employee->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <!-- <div class="col-md-4">
                            <div class="form-group">
                                <label>Operator (R&D)</label>
                                <select name="operator_id" class="form-control select2">
                                    <option value="">Pilih Operator</option>
                                    @foreach($rndEmployees as $employee)
                                        <option value="{{ $employee->id }}">{{ $employee->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div> -->
                    </div>
                    
                    <!-- Formula Specifications -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-flask"></i> Spesifikasi Formula</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Netto <span class="text-danger">*</span></label>
                                <input type="number" name="netto" class="form-control" step="0.001" min="0.001" value="100" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="unit" class="form-control select2" required>
                                    <option value="">Pilih Satuan</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->symbol }}" {{ $uom->symbol == 'gr' ? 'selected' : '' }}>
                                            {{ $uom->symbol }} - {{ $uom->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="notes" class="form-control" rows="3" placeholder="Catatan tambahan untuk formulasi ini..."></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <a href="{{ route('formulas.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-save"></i> Buat Formulasi
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.select2-container--default .select2-selection--single {
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    min-height: 34px !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px !important;
    padding-left: 12px !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}

.select2-container--default.select2-container--focus .select2-selection--single {
    border-color: #66afe9 !important;
    outline: 0 !important;
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075), 0 0 8px rgba(102, 175, 233, .6) !important;
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });

    // Auto-populate fields when sample request is selected
    $('#sample-request-select').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const customerId = selectedOption.data('customer');
        const productName = selectedOption.data('product');
        const salesId = selectedOption.data('sales-id');
        
        if (customerId) {
            $('#customer-select').val(customerId).trigger('change');
        }
        
        if (productName) {
            $('#product-name-input').val(productName); // Keep editable
        }

        if (salesId) {
            $('select[name="sales_id"]').val(salesId).trigger('change');
        }
    });

    // Handle Manual vs Existing Request Toggle
    $('input[name="create_manual_request"]').on('change', function() {
        const isManual = $(this).val() == '1';
        
        if (isManual) {
            $('#existing-request-section').hide();
            $('#manual-request-section').show();
            
            // Disable existing fields
            $('#sample-request-select').prop('required', false).val('').trigger('change');
            $('#customer-select').prop('required', false).prop('disabled', true);
            
            // Enable manual fields and set requirements
            $('#manual-customer-id').prop('disabled', false);
            $('#manual_category_id').prop('required', true);
            $('#manual_type_request').prop('required', true);
            $('#manual_product_purpose').prop('required', true);
            
            // Clear product name if it was set by existing request
            $('#product-name-input').val('');
        } else {
            $('#existing-request-section').show();
            $('#manual-request-section').hide();
            
            // Enable existing fields
            $('#sample-request-select').prop('required', true);
            $('#customer-select').prop('required', true).prop('disabled', false); // Re-enable
            
            // Disable manual fields
            $('#manual-customer-id').prop('disabled', true);
            $('#manual_category_id').prop('required', false).val('').trigger('change');
            $('#manual_type_request').prop('required', false).val('').trigger('change');
            $('#manual_product_purpose').prop('required', false).val('').trigger('change');
        }
    });

    // Check URL parameter for mode=manual
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('mode') === 'manual') {
        $('input[name="create_manual_request"][value="1"]').prop('checked', true).trigger('change');
    } else {
        // Trigger default state
        $('input[name="create_manual_request"][value="0"]').trigger('change');
    }
});
</script>
@endpush