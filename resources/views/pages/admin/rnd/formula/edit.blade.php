@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $formula->formula_no }}</h3>
            </div>
            <div class="panel-body">
                <!-- Formula Header Form -->
                <form action="{{ route('formulas.update', $formula->id) }}" method="POST" id="formula-header-form">
                    @csrf
                    @method('PUT')
                    
                <!-- Sample Request Information -->
                @if($formula->sampleRequest)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-info"><i class="fa fa-info-circle"></i> Informasi Sample Request</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <tr>
                                    <td width="20%"><strong>No. Request</strong></td>
                                    <td width="30%">{{ $formula->sampleRequest->no_request }}</td>
                                    <td width="20%"><strong>Brand</strong></td>
                                    <td width="30%">{{ $formula->sampleRequest->brand ? $formula->sampleRequest->brand->brand_name : '-' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Kategori</strong></td>
                                    <td>{{ $formula->sampleRequest->category ? $formula->sampleRequest->category->category_name : '-' }}</td>
                                    <td><strong>Status Request</strong></td>
                                    <td><span class="badge badge-success">{{ $formula->sampleRequest->status_label }}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Tujuan Produk</strong></td>
                                    <td colspan="3">{{ $formula->sampleRequest->product_purpose ?? '-' }}</td>
                                </tr>
                            </table>
                        </div>
                        <hr>
                    </div>
                </div>
                @endif
                    <!-- Basic Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Formulasi</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>No. Formulasi</label>
                                <input type="text" class="form-control" value="{{ $formula->formula_no }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Trial / Sequence</label>
                                <input type="text" class="form-control" value="Trial {{ $formula->trial_no }} | Seq {{ $formula->sequence_no }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status Formulasi <span class="text-danger">*</span></label>
                                <div class="status-workflow-container">
                                    @if($formula->status == 'draft')
                                        <div class="status-current-badge">
                                            <span class="badge badge-secondary badge-lg">
                                                <i class="fa fa-file-o"></i> Status Saat Ini: DRAFT
                                            </span>
                                        </div>
                                        <div class="status-next-actions">
                                            <p class="text-muted mb-2">Pilih status selanjutnya:</p>
                                            <div class="radio-group">
                                                <label class="radio-option">
                                                    <input type="radio" name="status" value="draft" {{ $formula->status == 'draft' ? 'checked' : '' }}>
                                                    <span class="radio-label">
                                                        <i class="fa fa-file-o text-secondary"></i> Tetap Draft
                                                    </span>
                                                </label>
                                                <label class="radio-option">
                                                    <input type="radio" name="status" value="checking">
                                                    <span class="radio-label">
                                                        <i class="fa fa-search text-warning"></i> Lanjut ke Checking
                                                    </span>
                                                </label>
                                            </div>
                                        </div>
                                    @elseif($formula->status == 'checking')
                                        <div class="status-current-badge">
                                            <span class="badge badge-warning badge-lg">
                                                <i class="fa fa-search"></i> Status Saat Ini: CHECKING
                                            </span>
                                        </div>
                                        <div class="status-next-actions">
                                            <p class="text-muted mb-2">Pilih status selanjutnya:</p>
                                            <div class="radio-group">
                                                <label class="radio-option">
                                                    <input type="radio" name="status" value="checking" {{ $formula->status == 'checking' ? 'checked' : '' }}>
                                                    <span class="radio-label">
                                                        <i class="fa fa-search text-warning"></i> Tetap Checking
                                                    </span>
                                                </label>
                                                <label class="radio-option">
                                                    <input type="radio" name="status" value="release">
                                                    <span class="radio-label">
                                                        <i class="fa fa-check text-success"></i> Release Formula
                                                    </span>
                                                </label>
                                            </div>
                                        </div>
                                    @elseif($formula->status == 'release')
                                        <div class="status-current-badge">
                                            <span class="badge badge-success badge-lg">
                                                <i class="fa fa-check"></i> Status Saat Ini: RELEASE
                                            </span>
                                        </div>
                                        <div class="alert alert-success">
                                            <i class="fa fa-info-circle"></i> 
                                            <strong>Formula telah dirilis!</strong> Status tidak dapat diubah lagi.
                                        </div>
                                        <input type="hidden" name="status" value="release">
                                    @else
                                        <div class="status-current-badge">
                                            <span class="badge badge-info badge-lg">
                                                <i class="fa fa-refresh"></i> Status Saat Ini: {{ strtoupper($formula->status) }}
                                            </span>
                                        </div>
                                        <input type="hidden" name="status" value="{{ $formula->status }}">
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Total Persentase</label>
                                <input type="text" class="form-control" value="{{ $formula->total_percentage }}%" readonly id="total-percentage-display">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Customer <span class="text-danger">*</span></label>
                                <select name="customer_id" class="form-control select2" required>
                                    <option value="">Pilih Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ $formula->customer_id == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->nama_customer }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nama Produk <span class="text-danger">*</span></label>
                                <input type="text" name="product_name" class="form-control" value="{{ $formula->product_name }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Formulasi <span class="text-danger">*</span></label>
                                <input type="date" name="trial_date" class="form-control" value="{{ $formula->trial_date->format('Y-m-d') }}" required>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Team Information -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Sales (Marketing)</label>
                                <select name="sales_id" class="form-control select2">
                                    <option value="">Pilih Sales</option>
                                    @foreach($marketingEmployees as $employee)
                                        <option value="{{ $employee->id }}" {{ $formula->sales_id == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->name }}
                                        </option>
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
                                        <option value="{{ $employee->id }}" {{ $formula->formulator_id == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Operator (R&D)</label>
                                <select name="operator_id" class="form-control select2">
                                    <option value="">Pilih Operator</option>
                                    @foreach($rndEmployees as $employee)
                                        <option value="{{ $employee->id }}" {{ $formula->operator_id == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Formula Specifications -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Netto <span class="text-danger">*</span></label>
                                <input type="number" name="netto" class="form-control" step="0.001" min="0.001" value="{{ $formula->netto }}" required id="netto-input">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="unit" class="form-control select2" required>
                                    <option value="">Pilih Satuan</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->symbol }}" {{ $formula->unit == $uom->symbol ? 'selected' : '' }}>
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
                                <textarea name="notes" class="form-control" rows="3">{{ $formula->notes }}</textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <button type="submit" class="btn btn-warning">
                                    <i class="fa fa-save"></i> Update Header Formulasi
                                </button>
                                <a href="{{ route('formulas.show', $formula->id) }}" class="btn btn-info">
                                    <i class="fa fa-eye"></i> Lihat Detail
                                </a>
                                <a href="{{ route('formulas.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
                
                <!-- Formula Composition -->
                <div class="row">
                    <div class="col-md-12">
                        <hr>
                        <h4 class="text-primary"><i class="fa fa-flask"></i> Komposisi Formula</h4>
                        <hr>
                    </div>
                </div>
                
                <!-- Add Ingredient Form -->
                <div class="panel panel-success">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <i class="fa fa-plus"></i> Tambah Bahan Baku
                        </h4>
                    </div>
                    <div class="panel-body">
                        <form id="add-ingredient-form">
                            <div class="row">
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Fase <span class="text-danger">*</span></label>
                                        <select name="phase" class="form-control select2" required id="phase-select">
                                            <option value="">Pilih Fase</option>
                                            @foreach(range('A', 'Z') as $phase)
                                                <option value="{{ $phase }}">Fase {{ $phase }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Bahan Baku <span class="text-danger">*</span></label>
                                        <select name="ingredient_master_id" class="form-control select2" required id="ingredient-select">
                                            <option value="">Pilih Bahan Baku</option>
                                            @foreach($ingredients as $ingredient)
                                                <option value="{{ $ingredient->id }}">{{ $ingredient->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Supplier</label>
                                        <select name="supplier_id" class="form-control select2" id="supplier-select">
                                            <option value="">Pilih Supplier</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Fungsi</label>
                                        <select name="function_id" class="form-control select2" id="function-select">
                                            <option value="">Pilih Fungsi</option>
                                            @foreach($functions as $function)
                                                <option value="{{ $function->id }}">{{ $function->function_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Persentase (%) <span class="text-danger">*</span></label>
                                        <input type="number" name="percentage" class="form-control" step="0.001" min="0.001" max="100" required id="percentage-input">
                                    </div>
                                </div>
                                <div class="col-md-1">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <button type="submit" class="btn btn-success btn-block">
                                            <i class="fa fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Jumlah Ditimbang ({{ $formula->unit }})</label>
                                        <input type="number" name="quantity_weighted" class="form-control" step="0.001" readonly id="quantity-display">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Catatan Perubahan</label>
                                        <input type="text" name="note_change" class="form-control" placeholder="Catatan untuk penambahan/pergantian bahan ini...">
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Existing Ingredients -->
                <div class="panel panel-info">
                    <div class="panel-heading">
                        <h4 class="panel-title">Komposisi Saat Ini</h4>
                    </div>
                    <div class="panel-body">
                        <div id="ingredients-list">
                            @if($formula->details->count() > 0)
                                @php
                                    $phases = $formula->details->groupBy('phase');
                                @endphp
                                
                                @foreach($phases as $phase => $details)
                                    <h5 class="text-info"><i class="fa fa-circle"></i> Fase {{ $phase }}</h5>
                                    <div class="table-responsive">
                                        <table class="table table-striped table-bordered">
                                            <thead>
                                                <tr>
                                                    <th width="5%">No</th>
                                                    <th width="20%">Bahan Baku</th>
                                                    <th width="15%">Supplier</th>
                                                    <th width="10%">Fungsi</th>
                                                    <th width="8%">% </th>
                                                    <th width="12%">Jumlah ({{ $formula->unit }})</th>
                                                    <th width="10%">Waktu Input</th>
                                                    <th width="15%">Catatan</th>
                                                    <th width="5%">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($details as $index => $detail)
                                                    <tr id="ingredient-row-{{ $detail->id }}">
                                                        <td>{{ $index + 1 }}</td>
                                                        <td>{{ $detail->ingredientMaster->name ?? '-' }}</td>
                                                        <td>{{ $detail->supplier ? $detail->supplier->prefix . ' ' . $detail->supplier->supplier_name : '-' }}</td>
                                                        <td>{{ $detail->function->function_name ?? '-' }}</td>
                                                        <td class="text-right">{{ $detail->percentage }}</td>
                                                        <td class="text-right">{{ $detail->quantity_weighted }}</td>
                                                        <td>{{ $detail->logged_at->format('H:i:s') }}</td>
                                                        <td>{{ $detail->note_change ?? '-' }}</td>
                                                        <td>
                                                            <button type="button" class="btn btn-danger btn-xs delete-ingredient" data-id="{{ $detail->id }}">
                                                                <i class="fa fa-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr class="bg-light">
                                                    <th colspan="4">Subtotal Fase {{ $phase }}</th>
                                                    <th class="text-right">{{ $details->sum('percentage') }}%</th>
                                                    <th class="text-right">{{ $details->sum('quantity_weighted') }}</th>
                                                    <th colspan="3"></th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                @endforeach
                                
                                <!-- Total Summary -->
                                <div class="panel panel-default">
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h5><strong>Total Keseluruhan:</strong></h5>
                                            </div>
                                            <div class="col-md-3 text-right">
                                                <h5><strong id="grand-total-percentage">{{ $formula->total_percentage }}%</strong></h5>
                                            </div>
                                            <div class="col-md-3 text-right">
                                                <h5><strong id="grand-total-quantity">{{ $formula->details->sum('quantity_weighted') }} {{ $formula->unit }}</strong></h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="alert alert-warning">
                                    <i class="fa fa-exclamation-triangle"></i> Belum ada komposisi bahan yang ditambahkan. Gunakan form di atas untuk menambahkan bahan.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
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

/* Status Workflow Styling */
.status-workflow-container {
    background: #f8f9fa;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 15px;
    margin-top: 5px;
}

.status-current-badge {
    text-align: center;
    margin-bottom: 15px;
}

.badge-lg {
    font-size: 14px;
    padding: 8px 16px;
    border-radius: 6px;
}

.status-next-actions {
    margin-top: 10px;
}

.radio-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.radio-option {
    display: flex;
    align-items: center;
    padding: 10px 12px;
    background: #fff;
    border: 2px solid #e9ecef;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
    margin-bottom: 0;
    font-weight: normal;
}

.radio-option:hover {
    border-color: #007bff;
    background: #f8f9ff;
}

.radio-option input[type="radio"] {
    margin-right: 10px;
    margin-top: 0;
}

.radio-option input[type="radio"]:checked + .radio-label {
    color: #007bff;
    font-weight: 600;
}

.radio-option:has(input[type="radio"]:checked) {
    border-color: #007bff;
    background: #f8f9ff;
}

.radio-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
}

.radio-label i {
    font-size: 16px;
}

/* Status specific colors */
.status-workflow-container .alert {
    margin-bottom: 0;
    margin-top: 10px;
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });

    // Status change confirmation
    $('input[name="status"]').on('change', function() {
        const selectedStatus = $(this).val();
        const currentStatus = '{{ $formula->status }}';
        
        if (selectedStatus === 'release' && currentStatus !== 'release') {
            Swal.fire({
                title: 'Konfirmasi Release Formula',
                text: 'Setelah status diubah ke Release, formula tidak dapat diedit lagi. Apakah Anda yakin?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Release Formula',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (!result.isConfirmed) {
                    // Reset ke status sebelumnya
                    $('input[name="status"][value="' + currentStatus + '"]').prop('checked', true);
                }
            });
        }
    });

    // Form submission confirmation for status change
    $('#formula-header-form').on('submit', function(e) {
        const selectedStatus = $('input[name="status"]:checked').val();
        const currentStatus = '{{ $formula->status }}';
        
        if (selectedStatus === 'release' && currentStatus !== 'release') {
            e.preventDefault();
            
            Swal.fire({
                title: 'Konfirmasi Final Release',
                html: '<p><strong>Perhatian!</strong> Anda akan mengubah status formula ke <span class="badge badge-success">RELEASE</span></p>' +
                      '<p>Setelah dirilis, formula tidak dapat diedit lagi dan menjadi final.</p>' +
                      '<p>Pastikan semua data sudah benar sebelum melanjutkan.</p>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Release Formula',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit form
                    this.submit();
                }
            });
        }
    });

    // Add new phase functionality
    $('#add-new-phase-btn').on('click', function() {
        Swal.fire({
            title: 'Tambah Fase Baru',
            text: 'Semua fase A-Z sudah tersedia di dropdown. Silakan pilih fase yang diinginkan.',
            icon: 'info',
            confirmButtonText: 'OK'
        });
    });

    // Calculate quantity when percentage changes
    $('#percentage-input, #netto-input').on('input', function() {
        calculateQuantity();
    });

    function calculateQuantity() {
        const percentage = parseFloat($('#percentage-input').val()) || 0;
        const netto = parseFloat($('#netto-input').val()) || 0;
        const quantity = (percentage / 100) * netto;
        $('#quantity-display').val(quantity.toFixed(3));
    }

    // Load suppliers when ingredient is selected
    $('#ingredient-select').on('change', function() {
        const ingredientId = $(this).val();
        const supplierSelect = $('#supplier-select');
        
        supplierSelect.empty().append('<option value="">Pilih Supplier</option>');
        
        if (ingredientId) {
            $.ajax({
                url: "{{ route('formula-details.suppliers', ':id') }}".replace(':id', ingredientId),
                method: 'GET',
                success: function(suppliers) {
                    suppliers.forEach(function(supplier) {
                        const fullName = supplier.prefix ? supplier.prefix + ' ' + supplier.supplier_name : supplier.supplier_name;
                        supplierSelect.append('<option value="' + supplier.id + '">' + fullName + '</option>');
                    });
                },
                error: function(xhr) {
                    console.log('Error loading suppliers:', xhr.responseText);
                }
            });
        }
    });

    // Add ingredient
    $('#add-ingredient-form').on('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            formula_id: {{ $formula->id }},
            phase: $('select[name="phase"]').val(),
            ingredient_master_id: $('select[name="ingredient_master_id"]').val(),
            supplier_id: $('select[name="supplier_id"]').val(),
            function_id: $('select[name="function_id"]').val(),
            percentage: $('input[name="percentage"]').val(),
            note_change: $('input[name="note_change"]').val(),
            _token: '{{ csrf_token() }}'
        };

        $.ajax({
            url: "{{ route('formula-details.store') }}",
            method: 'POST',
            data: formData,
            success: function(response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Bahan berhasil ditambahkan',
                    timer: 1500
                });
                
                // Reset form
                $('#add-ingredient-form')[0].reset();
                $('.select2').val(null).trigger('change');
                
                // Reload ingredients list
                location.reload();
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: xhr.responseJSON?.message || 'Gagal menambahkan bahan'
                });
            }
        });
    });

    // Delete ingredient
    $(document).on('click', '.delete-ingredient', function() {
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Hapus Bahan?',
            text: 'Bahan akan dihapus dari komposisi formula.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('formula-details.destroy', ':id') }}".replace(':id', id),
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: 'Bahan berhasil dihapus',
                            timer: 1500
                        });
                        
                        // Remove row and reload
                        location.reload();
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Gagal menghapus bahan'
                        });
                    }
                });
            }
        });
    });
});
</script>
@endpush