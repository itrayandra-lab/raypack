@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Formula Header Info -->
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-flask"></i> Informasi Formulasi
                </h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">No. Formulasi:</th>
                                <td><strong class="text-primary">{{ $formula->formula_no }}</strong></td>
                            </tr>
                            <tr>
                                <th>Nama Produk:</th>
                                <td><strong>{{ $formula->product_name }}</strong></td>
                            </tr>
                            <tr>
                                <th>Customer:</th>
                                <td>{{ $formula->customer ? $formula->customer->nama_customer : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">No Percobaan:</th>
                                <td><span class="badge badge-warning">{{ $formula->trial_no }}</span></td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td><span class="badge {{ $formula->status_color }}">{{ $formula->status_label }}</span></td>
                            </tr>
                            <tr>
                                <th>Tanggal Trial:</th>
                                <td>{{ $formula->trial_date ? $formula->trial_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Procedure Form -->
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-edit"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <i class="fa fa-exclamation-triangle"></i>
                    <strong>Perhatian:</strong> Mengedit prosedur akan mengganti semua step yang sudah ada. Pastikan Anda telah menyimpan backup jika diperlukan.
                </div>

                <form id="editProcedureForm" action="{{ route('procedures.update', $formula->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row" id="procedure-steps">
                        @if($formula->procedures->count() > 0)
                            @foreach($formula->procedures as $index => $procedure)
                                <div class="col-md-6">
                                    <div class="step-card" data-step="{{ $index + 1 }}">
                                        <button type="button" class="btn btn-danger btn-xs step-remove-btn" onclick="removeStep({{ $index + 1 }})" title="Hapus Step">
                                            <i class="fa fa-times"></i>
                                        </button>
                                        <div class="step-header">
                                            <i class="fa fa-list-ol"></i> Step {{ $index + 1 }}
                                        </div>
                                        <div class="form-group">
                                            <textarea class="form-control" name="procedures[{{ $index }}][description]" 
                                                      id="step_{{ $index + 1 }}" rows="3" 
                                                      placeholder="Deskripsi langkah prosedur..."
                                                      required>{{ $procedure->description }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="col-md-6">
                                <div class="step-card" data-step="1">
                                    <button type="button" class="btn btn-danger btn-xs step-remove-btn" onclick="removeStep(1)" title="Hapus Step">
                                        <i class="fa fa-times"></i>
                                    </button>
                                    <div class="step-header">
                                        <i class="fa fa-list-ol"></i> Step 1
                                    </div>
                                    <div class="form-group">
                                        <textarea class="form-control" name="procedures[0][description]" 
                                                  id="step_1" rows="3" 
                                                  placeholder="Deskripsi langkah prosedur..."
                                                  required></textarea>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="form-group text-center">
                        <button type="button" class="btn btn-info" id="add-step-btn">
                            <i class="fa fa-plus"></i> Tambah Step
                        </button>
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Update Prosedur
                        </button>
                        <a href="{{ route('procedures.show', $formula->id) }}" class="btn btn-info">
                            <i class="fa fa-eye"></i> Lihat Detail
                        </a>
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
    background-color: #f0ad4e;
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
<script>
$(document).ready(function() {
    let stepCounter = {{ $formula->procedures->count() > 0 ? $formula->procedures->count() : 1 }};
    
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
    
    // Reindex steps to ensure proper array indexing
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
    $('#editProcedureForm').on('submit', function(e) {
        let isValid = true;
        let errorMessage = '';
        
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