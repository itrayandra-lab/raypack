@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div id="loading-indicator" class="alert alert-info" style="display: none;">
            <i class="fa fa-spinner fa-spin"></i> Menyimpan perubahan...
        </div>
        
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $formula->formula_no }}</h3>
                <div class="panel-actions">
                    <a href="{{ route('formulas.show', $formula->id) }}" class="btn btn-info btn-sm">
                        <i class="fa fa-eye"></i> Detail
                    </a>
                    <a href="{{ route('formulas.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="panel-body">
                <form id="formula-form">
                    @csrf
                    @method('PUT')
                </form>
                
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Customer <span class="text-danger">*</span></label>
                            <select name="customer_id" class="form-control select2" data-field="customer_id" required>
                                <option value="">Pilih Customer</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" {{ $formula->customer_id == $customer->id ? 'selected' : '' }}>
                                        {{ $customer->nama_customer }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>No Percobaan <span class="text-danger">*</span></label>
                            <input type="text" name="trial_no" class="form-control auto-save" data-field="trial_no" value="{{ $formula->trial_no }}" required>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nama Produk <span class="text-danger">*</span></label>
                            <input type="text" name="product_name" class="form-control auto-save" data-field="product_name" value="{{ $formula->product_name }}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="trial_date" class="form-control auto-save" data-field="trial_date" value="{{ $formula->trial_date->format('Y-m-d') }}" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Sales</label>
                            <select name="sales_id" class="form-control select2" data-field="sales_id">
                                <option value="">Pilih Sales</option>
                                @foreach($marketingEmployees as $employee)
                                    <option value="{{ $employee->id }}" {{ $formula->sales_id == $employee->id ? 'selected' : '' }}>
                                        {{ $employee->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Formulator</label>
                            <select name="formulator_id" class="form-control select2" data-field="formulator_id">
                                <option value="">Pilih Formulator</option>
                                @foreach($rndEmployees as $employee)
                                    <option value="{{ $employee->id }}" {{ $formula->formulator_id == $employee->id ? 'selected' : '' }}>
                                        {{ $employee->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Operator</label>
                            <select name="operator_id" class="form-control select2" data-field="operator_id">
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
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Netto <span class="text-danger">*</span></label>
                            <input type="number" name="netto" class="form-control auto-save" data-field="netto" step="0.001" value="{{ rtrim(rtrim($formula->netto, '0'), '.') }}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Satuan <span class="text-danger">*</span></label>
                            <select name="unit" class="form-control select2" data-field="unit" required>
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
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Total %</label>
                            <input type="text" class="form-control" value="{{ rtrim(rtrim($formula->total_percentage, '0'), '.') }}%" readonly>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Catatan</label>
                            <input type="text" name="notes" class="form-control auto-save" data-field="notes" value="{{ $formula->notes }}">
                        </div>
                    </div>
                </div>
            
                <div class="row">
                    <div class="col-md-12 text-center">
                        <div class="formula-info-header">
                            <h4><strong>{{ $formula->formula_no }}</strong></h4>
                            <div class="status-container-center">
                                <div class="status-progress">
                                    <div class="status-step {{ $formula->status == 'draft' ? 'active' : ($formula->status == 'checking' || $formula->status == 'release' ? 'completed' : '') }}">
                                        <span class="badge {{ $formula->status == 'draft' ? 'badge-primary' : ($formula->status == 'checking' || $formula->status == 'release' ? 'badge-success' : 'badge-default') }}">
                                            {{ $formula->status == 'draft' ? '1' : '✓' }}
                                        </span> 
                                        Draft
                                        <div class="status-button-container">
                                            @if($formula->status == 'draft' && Auth::user()->can('edit formulas draft'))
                                                <button type="button" class="btn btn-primary btn-xs status-update-btn" data-status="draft">
                                                    <i class="fa fa-edit"></i> Update
                                                </button>
                                            @elseif($formula->status == 'checking' && Auth::user()->can('change status checking to draft'))
                                                <button type="button" class="btn btn-warning btn-xs status-change-btn" data-from="checking" data-to="draft">
                                                    <i class="fa fa-arrow-left"></i> Kembali ke Draft
                                                </button>
                                            @elseif($formula->status == 'draft')
                                                <button type="button" class="btn btn-default btn-xs" disabled>
                                                    <i class="fa fa-lock"></i> Locked
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="status-step {{ $formula->status == 'checking' ? 'active' : ($formula->status == 'release' ? 'completed' : '') }}">
                                        <span class="badge {{ $formula->status == 'checking' ? 'badge-warning' : ($formula->status == 'release' ? 'badge-success' : 'badge-default') }}">
                                            {{ $formula->status == 'checking' ? '2' : ($formula->status == 'release' ? '✓' : '2') }}
                                        </span> 
                                        Checking
                                        <div class="status-button-container">
                                            @if($formula->status == 'checking' && Auth::user()->can('edit formulas checking'))
                                                <button type="button" class="btn btn-warning btn-xs status-update-btn" data-status="checking">
                                                    <i class="fa fa-edit"></i> Update
                                                </button>
                                            @elseif($formula->status == 'draft' && Auth::user()->can('change status draft to checking'))
                                                <button type="button" class="btn btn-success btn-xs status-change-btn" data-from="draft" data-to="checking">
                                                    <i class="fa fa-arrow-right"></i> Lanjut
                                                </button>
                                            @elseif($formula->status == 'checking')
                                                <button type="button" class="btn btn-default btn-xs" disabled>
                                                    <i class="fa fa-lock"></i> Locked
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="status-step {{ $formula->status == 'release' ? 'completed' : '' }}">
                                        <span class="badge {{ $formula->status == 'release' ? 'badge-success' : 'badge-default' }}">
                                            {{ $formula->status == 'release' ? '✓' : '3' }}
                                        </span> 
                                        Release
                                        <div class="status-button-container">
                                            @if($formula->status == 'release')
                                                <div class="alert alert-success text-center" style="margin: 5px 0; padding: 5px;">
                                                    <i class="fa fa-check-circle"></i> Released
                                                </div>
                                            @elseif($formula->status == 'checking' && Auth::user()->can('change status checking to release'))
                                                <button type="button" class="btn btn-success btn-xs status-change-btn" data-from="checking" data-to="release">
                                                    <i class="fa fa-rocket"></i> Release
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-default btn-xs" disabled>
                                                    <i class="fa fa-lock"></i> Locked
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <h4><i class="fa fa-flask"></i> Komposisi Bahan</h4>
                    </div>
                </div>
            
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
                                        <select name="phase" class="form-control select2" required>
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
                                        <select name="ingredient_master_id" class="form-control select2" required>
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
                                        <select name="supplier_id" class="form-control select2">
                                            <option value="">Pilih Supplier</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Fungsi</label>
                                        <select name="function_id" class="form-control select2">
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
                                        <input type="number" name="percentage" class="form-control" step="0.001" min="0.001" max="100" required>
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
                                        <label>Catatan Perubahan</label>
                                        <input type="text" name="note_change" class="form-control" placeholder="Catatan untuk penambahan/pergantian bahan ini...">
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            
                <div class="table-responsive">
                    <table class="table table-striped table-bordered" id="ingredients-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Fase</th>
                                <th>Bahan Baku</th>
                                <th>Supplier</th>
                                <th>Fungsi</th>
                                <th>%</th>
                                <th>Jumlah</th>
                                <th>Catatan</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="ingredients-tbody">
                            @forelse($formula->details->sortBy('phase') as $index => $detail)
                                <tr id="ingredient-row-{{ $detail->id }}">
                                    <td>{{ $index + 1 }}</td>
                                    <td><span class="badge badge-info">{{ $detail->phase }}</span></td>
                                    <td>{{ $detail->ingredientMaster->name ?? '-' }}</td>
                                    <td>{{ $detail->supplier ? $detail->supplier->prefix . ' ' . $detail->supplier->supplier_name : '-' }}</td>
                                    <td>{{ $detail->function->function_name ?? '-' }}</td>
                                    <td class="text-right">{{ rtrim(rtrim($detail->percentage, '0'), '.') }}%</td>
                                    <td class="text-right">{{ rtrim(rtrim($detail->quantity_weighted, '0'), '.') }} {{ $formula->unit }}</td>
                                    <td>{{ $detail->note_change ?? '-' }}</td>
                                    <td>
                                        <button type="button" class="btn btn-danger btn-xs delete-ingredient" data-id="{{ $detail->id }}">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr id="no-ingredients-row">
                                    <td colspan="9" class="text-center text-muted">Belum ada komposisi bahan</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($formula->details->count() > 0)
                        <tfoot id="ingredients-footer">
                            <tr class="bg-light">
                                <th colspan="5">Total</th>
                                <th class="text-right" id="total-percentage">{{ rtrim(rtrim($formula->total_percentage, '0'), '.') }}%</th>
                                <th class="text-right" id="total-quantity">
                                    {{ rtrim(rtrim($formula->details->sum('quantity_weighted')), '.') }} / {{ rtrim(rtrim($formula->netto, '0'), '.') }} {{ $formula->unit }}
                                </th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
.status-container-center {
    background: #f8f9fa;
    border: 2px solid #007bff;
    border-radius: 8px;
    padding: 20px;
    margin: 15px auto;
    max-width: 700px;
}

.formula-info-header {
    margin-bottom: 20px;
    padding: 20px;
    background: #f9f9f9;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.formula-info-header h4 {
    margin-bottom: 15px;
    color: #495057;
}

.status-progress {
    display: flex;
    justify-content: space-between;
    margin-bottom: 15px;
    position: relative;
}

.status-progress::before {
    content: '';
    position: absolute;
    top: 15px;
    left: 60px;
    right: 60px;
    height: 2px;
    background: #dee2e6;
    z-index: 1;
}

.status-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    z-index: 2;
    background: #f8f9fa;
    padding: 0 10px;
    font-size: 12px;
    font-weight: 600;
    min-width: 120px;
}

.status-step.active {
    color: #007bff;
}

.status-step.completed {
    color: #28a745;
}

.status-step .badge {
    margin-bottom: 5px;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}

.status-button-container {
    margin-top: 8px;
    min-height: 25px;
}

.status-update-btn, .status-change-btn {
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 3px;
}

.status-update-btn:hover, .status-change-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.swal2-popup.swal2-success-bg {
    background-color: #d4edda !important;
    border: 1px solid #c3e6cb !important;
}

.swal2-popup.swal2-success-bg .swal2-title {
    color: #155724 !important;
}

.swal2-popup.swal2-success-bg .swal2-content {
    color: #155724 !important;
}

.select2-container {
    width: 100% !important;
}

.select2-container--default .select2-selection--single {
    height: 34px !important;
    border: 1px solid #ddd !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}

#loading-indicator {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
    min-width: 250px;
    background: #17a2b8;
    border: none;
    color: white;
    border-radius: 5px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });

    let saveTimeout;
    let ingredientCounter = {{ $formula->details->count() }};
    let isAutoSaving = false;
    let pendingChanges = {};
    
    function calculateTotalQuantity() {
        let total = 0;
        $('#ingredients-tbody tr').each(function() {
            const quantityText = $(this).find('td:nth-child(7)').text();
            const quantity = parseFloat(quantityText.replace(/[^\d.]/g, ''));
            if (!isNaN(quantity)) {
                total += quantity;
            }
        });
        return parseFloat(total).toString().replace(/\.?0+$/, '');
    }
    
    function showSaveIndicator() {
        if (!isAutoSaving) {
            isAutoSaving = true;
            $('#loading-indicator').show();
        }
    }
    
    function hideSaveIndicator() {
        isAutoSaving = false;
        $('#loading-indicator').hide();
    }
    
    function autoSave(field, value) {
        if (!value || value === '') {
            return;
        }
        
        clearTimeout(saveTimeout);
        pendingChanges[field] = value;
        
        saveTimeout = setTimeout(function() {
            $('#loading-indicator').show();
            
            const formData = {
                [field]: value,
                _token: '{{ csrf_token() }}',
                _method: 'PUT'
            };

            $.ajax({
                url: "{{ route('formulas.update', $formula->id) }}",
                method: 'POST',
                data: formData,
                dataType: 'json',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(response) {
                    $('#loading-indicator').hide();
                    delete pendingChanges[field];
                    console.log('Auto-save success:', field, value);
                },
                error: function(xhr, status, error) {
                    $('#loading-indicator').hide();
                    console.log('Auto-save error:', xhr.status, xhr.responseText);
                    
                    if (xhr.status !== 422) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Terjadi kesalahan saat menyimpan. Silakan refresh halaman, data Anda aman.',
                            confirmButtonText: 'OK'
                        });
                    }
                }
            });
        }, 1000);
    }

    $('.auto-save').on('input change', function() {
        const field = $(this).data('field');
        const value = $(this).val();
        if (field && value !== undefined && value !== '') {
            autoSave(field, value);
        }
    });

    $('.select2').on('change', function() {
        const field = $(this).data('field');
        const value = $(this).val();
        if (field && value !== undefined && value !== '') {
            autoSave(field, value);
        }
    });

    $('select[name="ingredient_master_id"]').on('change', function() {
        const ingredientId = $(this).val();
        const supplierSelect = $('select[name="supplier_id"]');
        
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
                    supplierSelect.select2();
                }
            });
        }
    });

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

        Swal.fire({
            position: 'bottom-end',
            icon: 'info',
            title: 'Menambahkan bahan...',
            showConfirmButton: false,
            toast: true,
            timer: 500
        });

        $.ajax({
            url: "{{ route('formula-details.store') }}",
            method: 'POST',
            data: formData,
            success: function(response) {
                $('#no-ingredients-row').remove();
                
                ingredientCounter++;
                const newRow = `
                    <tr id="ingredient-row-${response.detail.id}">
                        <td>${ingredientCounter}</td>
                        <td><span class="badge badge-info">${response.detail.phase}</span></td>
                        <td>${response.detail.ingredient_master?.name || '-'}</td>
                        <td>${response.detail.supplier ? (response.detail.supplier.prefix + ' ' + response.detail.supplier.supplier_name) : '-'}</td>
                        <td>${response.detail.function?.function_name || '-'}</td>
                        <td class="text-right">${parseFloat(response.detail.percentage).toString().replace(/\.?0+$/, '')}%</td>
                        <td class="text-right">${parseFloat(response.detail.quantity_weighted).toString().replace(/\.?0+$/, '')} {{ $formula->unit }}</td>
                        <td>${response.detail.note_change || '-'}</td>
                        <td>
                            <button type="button" class="btn btn-danger btn-xs delete-ingredient" data-id="${response.detail.id}">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
                
                $('#ingredients-tbody').append(newRow);
                
                if ($('#ingredients-footer').length === 0) {
                    $('#ingredients-table').append(`
                        <tfoot id="ingredients-footer">
                            <tr class="bg-light">
                                <th colspan="5">Total</th>
                                <th class="text-right" id="total-percentage">${parseFloat(response.total_percentage).toString().replace(/\.?0+$/, '')}%</th>
                                <th class="text-right" id="total-quantity">
                                    ${calculateTotalQuantity()} / ${parseFloat(response.netto).toString().replace(/\.?0+$/, '')} {{ $formula->unit }}
                                </th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                    `);
                } else {
                    $('#total-percentage').text(parseFloat(response.total_percentage).toString().replace(/\.?0+$/, '') + '%');
                    $('#total-quantity').text(calculateTotalQuantity() + ' / ' + parseFloat(response.netto).toString()+ ' {{ $formula->unit }}');
                }
                
                $('#add-ingredient-form')[0].reset();
                $('.select2').val(null).trigger('change');
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: xhr.responseJSON?.message || 'Gagal menambahkan bahan',
                    confirmButtonText: 'OK'
                });
            }
        });
    });

    $('.status-change-btn').on('click', function() {
        const fromStatus = $(this).data('from');
        const toStatus = $(this).data('to');
        
        let confirmText = '';
        let confirmColor = '#28a745';
        
        if (fromStatus === 'draft' && toStatus === 'checking') {
            confirmText = 'Apakah Anda yakin ingin mengubah status dari Draft ke Checking?';
        } else if (fromStatus === 'checking' && toStatus === 'release') {
            confirmText = 'Apakah Anda yakin ingin merelease formula ini? Formula yang sudah release tidak dapat diubah lagi.';
            confirmColor = '#dc3545';
        } else if (fromStatus === 'checking' && toStatus === 'draft') {
            confirmText = 'Apakah Anda yakin ingin mengembalikan status dari Checking ke Draft?';
            confirmColor = '#ffc107';
        }
        
        Swal.fire({
            title: 'Konfirmasi Perubahan Status',
            text: confirmText,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: confirmColor,
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Ubah Status',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#loading-indicator').show();
                
                const formData = {
                    status: toStatus,
                    _token: '{{ csrf_token() }}',
                    _method: 'PUT'
                };

                $.ajax({
                    url: "{{ route('formulas.update', $formula->id) }}",
                    method: 'POST',
                    data: formData,
                    dataType: 'json',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    success: function(response) {
                        $('#loading-indicator').hide();
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Berhasil Diubah!',
                            text: `Status berhasil diubah ke ${toStatus.charAt(0).toUpperCase() + toStatus.slice(1)}`,
                            confirmButtonText: 'OK',
                            timer: 2000,
                            timerProgressBar: true,
                            background: '#d4edda',
                            color: '#155724'
                        }).then(() => {
                            window.location.reload();
                        });
                    },
                    error: function(xhr, status, error) {
                        $('#loading-indicator').hide();
                        console.log('Status change error:', xhr.status, xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: xhr.responseJSON?.message || 'Terjadi kesalahan saat mengubah status.',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            }
        });
    });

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
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(response) {
                        $(`#ingredient-row-${id}`).remove();
                        
                        if ($('#ingredients-tbody tr').length === 0) {
                            $('#ingredients-tbody').append(`
                                <tr id="no-ingredients-row">
                                    <td colspan="9" class="text-center text-muted">Belum ada komposisi bahan</td>
                                </tr>
                            `);
                            $('#ingredients-footer').remove();
                        } else {
                            $('#total-percentage').text(parseFloat(response.total_percentage).toString().replace(/\.?0+$/, '') + '%');
                            $('#total-quantity').text(calculateTotalQuantity() + ' / ' + parseFloat(response.netto).toString().replace(/\.?0+$/, '') + ' {{ $formula->unit }}');
                            
                            $('#ingredients-tbody tr').each(function(index) {
                                $(this).find('td:first').text(index + 1);
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: xhr.responseJSON?.message || 'Gagal menghapus bahan',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            }
        });
    });
});
</script>
@endpush