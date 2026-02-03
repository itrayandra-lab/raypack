@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-plus"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Petunjuk:</strong> Pilih formulasi terlebih dahulu, kemudian tambahkan step-step prosedur pembuatan. Anda dapat menambah atau mengurangi step sesuai kebutuhan.
                </div>

                <form id="procedureForm" action="{{ route('procedures.store') }}" method="POST">
                    @csrf
                    
                    <!-- Formula Selection -->
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">1. Pilih Formulasi</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="formula_id">Formulasi <span class="text-danger">*</span></label>
                                        <select class="form-control select2" id="formula_id" name="formula_id" required>
                                            <option value="">-- Pilih Formulasi --</option>
                                            @foreach($formulas as $formula)
                                                <option value="{{ $formula->id }}" 
                                                        data-formula-no="{{ $formula->formula_no }}"
                                                        data-product-name="{{ $formula->product_name }}"
                                                        data-customer="{{ $formula->customer ? $formula->customer->nama_customer : '' }}"
                                                        data-trial-no="{{ $formula->trial_no }}"
                                                        data-status="{{ $formula->status_label }}">
                                                    {{ $formula->formula_no }} - {{ $formula->product_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Formula Info Display -->
                            <div id="formula-info" class="row" style="display: none;">
                                <div class="col-md-12">
                                    <div class="well">
                                        <h5><strong>Informasi Formulasi:</strong></h5>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <table class="table table-borderless">
                                                    <tr>
                                                        <th width="40%">No. Formulasi:</th>
                                                        <td id="info-formula-no">-</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Nama Produk:</th>
                                                        <td id="info-product-name">-</td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-borderless">
                                                    <tr>
                                                        <th width="40%">Customer:</th>
                                                        <td id="info-customer">-</td>
                                                    </tr>
                                                    <tr>
                                                        <th>No Percobaan:</th>
                                                        <td id="info-trial-no">-</td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Procedure Steps -->
                    <div class="panel panel-default" id="procedure-panel" style="display: none;">
                        <div class="panel-heading">
                            <h4 class="panel-title">2. Buat Step Prosedur</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row" id="procedure-steps">
                                <!-- Steps will be added here dynamically -->
                            </div>
                            
                            <div class="form-group text-center">
                                <button type="button" class="btn btn-info" id="add-step-btn">
                                    <i class="fa fa-plus"></i> Tambah Step
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="form-group" id="submit-buttons" style="display: none;">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Simpan Prosedur
                        </button>
                        <a href="{{ route('procedures.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.step-card {
    border: 1px solid #ddd;
    border-radius: 5px;
    padding: 15px;
    margin-bottom: 15px;
    background-color: #f9f9f9;
    position: relative;
}
.step-header {
    background-color: #337ab7;
    color: white;
    padding: 5px 10px;
    border-radius: 3px;
    margin-bottom: 10px;
    font-weight: bold;
    font-size: 12px;
    display: inline-block;
}
.step-remove-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    padding: 2px 6px;
    font-size: 10px;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    let stepCounter = 0;
    
    // Initialize Select2
    $('.select2').select2({
        placeholder: '-- Pilih Formulasi --',
        allowClear: true
    });
    
    // Formula selection change
    $('#formula_id').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        
        if ($(this).val()) {
            // Show formula info
            $('#info-formula-no').text(selectedOption.data('formula-no'));
            $('#info-product-name').text(selectedOption.data('product-name'));
            $('#info-customer').text(selectedOption.data('customer') || '-');
            $('#info-trial-no').text(selectedOption.data('trial-no'));
            
            $('#formula-info').show();
            $('#procedure-panel').show();
            $('#submit-buttons').show();
            
            // Add first step automatically
            if (stepCounter === 0) {
                addStep();
            }
        } else {
            $('#formula-info').hide();
            $('#procedure-panel').hide();
            $('#submit-buttons').hide();
            $('#procedure-steps').empty();
            stepCounter = 0;
        }
    });
    
    // Add step function
    function addStep() {
        stepCounter++;
        const stepHtml = `
            <div class="col-md-6">
                <div class="step-card" data-step="${stepCounter}">
                    <button type="button" class="btn btn-danger btn-xs step-remove-btn" onclick="removeStep(${stepCounter})" title="Hapus Step">
                        <i class="fa fa-times"></i>
                    </button>
                    <div class="step-header">
                        <i class="fa fa-list-ol"></i> Step ${stepCounter}
                    </div>
                    <div class="form-group">
                        <textarea class="form-control" name="procedures[${stepCounter-1}][description]" 
                                  id="step_${stepCounter}" rows="3" 
                                  placeholder="Deskripsi langkah prosedur..."
                                  required></textarea>
                    </div>
                </div>
            </div>
        `;
        $('#procedure-steps').append(stepHtml);
    }
    
    // Remove step function
    function removeStep(stepNumber) {
        if (stepCounter > 1) {
            $(`.step-card[data-step="${stepNumber}"]`).closest('.col-md-6').remove();
            stepCounter--;
            reindexSteps();
        } else {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Minimal harus ada 1 step prosedur.'
            });
        }
    }
    
    // Make removeStep global
    window.removeStep = removeStep;
    
    // Reindex steps after removal
    function reindexSteps() {
        let newIndex = 0;
        $('#procedure-steps .step-card').each(function() {
            newIndex++;
            $(this).attr('data-step', newIndex);
            $(this).find('.step-header').html(`<i class="fa fa-list-ol"></i> Step ${newIndex}`);
            $(this).find('textarea').attr('name', `procedures[${newIndex-1}][description]`);
            $(this).find('textarea').attr('id', `step_${newIndex}`);
            $(this).find('.step-remove-btn').attr('onclick', `removeStep(${newIndex})`);
        });
        stepCounter = newIndex;
    }
    
    // Add step button click
    $('#add-step-btn').on('click', function() {
        addStep();
    });
    
    // Form validation
    $('#procedureForm').on('submit', function(e) {
        let isValid = true;
        let errorMessage = '';
        
        // Check if formula is selected
        if (!$('#formula_id').val()) {
            isValid = false;
            errorMessage = 'Silakan pilih formulasi terlebih dahulu.';
        }
        
        // Check if at least one step exists
        if (stepCounter === 0) {
            isValid = false;
            errorMessage = 'Minimal harus ada 1 step prosedur.';
        }
        
        // Check if all steps have description
        $('.step-card textarea').each(function() {
            if ($(this).val().trim().length < 10) {
                isValid = false;
                errorMessage = 'Semua step harus memiliki deskripsi minimal 10 karakter.';
                $(this).focus();
                return false;
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Validasi Error',
                text: errorMessage
            });
        }
    });
});
</script>
@endpush