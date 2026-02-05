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
                    <strong>Petunjuk:</strong> Pilih formulasi terlebih dahulu, kemudian tambahkan step-step prosedur pembuatan.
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
                                                        data-trial-no="{{ $formula->trial_no }}">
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

                    <!-- Procedure Steps UI -->
                    <div id="procedure-section" style="display: none;">
                        <div class="panel panel-success">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-plus"></i> Tambah Prosedur
                                </h4>
                            </div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Step <span class="text-danger">*</span></label>
                                            <input type="text" id="input-phase" class="form-control" placeholder="Contoh: Step 1 atau Pencampuran">
                                        </div>
                                    </div>
                                    <div class="col-md-9">
                                        <div class="form-group">
                                            <label>Deskripsi Prosedur <span class="text-danger">*</span></label>
                                            <textarea id="input-description" class="form-control" rows="2" placeholder="Deskripsi langkah prosedur..."></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-1">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <button type="button" id="btn-add-step" class="btn btn-success btn-block">
                                                <i class="fa fa-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="procedures-table">
                                <thead>
                                    <tr>
                                        <th width="50">No</th>
                                        <th width="100">Step</th>
                                        <th>Prosedur</th>
                                        <th width="100">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="procedures-tbody">
                                    <tr id="no-data-row">
                                        <td colspan="4" class="text-center text-muted">Belum ada step prosedur</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Hidden Inputs Container -->
                        <div id="hidden-inputs-container"></div>

                        <div class="form-group mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> Simpan Prosedur
                            </button>
                            <a href="{{ route('procedures.index') }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                        </div>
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
    .select2-container { width: 100% !important; }
    .phase-badge {
        display: inline-block;
        min-width: 24px;
        height: 24px;
        line-height: 24px;
        padding: 0 8px;
        text-align: center;
        border-radius: 12px;
        background-color: #00bcd4;
        color: white;
        font-weight: bold;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    let procedures = [];
    
    $('.select2').select2();

    $('#formula_id').on('change', function() {
        const val = $(this).val();
        if (val) {
            const opt = $(this).find('option:selected');
            $('#info-formula-no').text(opt.data('formula-no'));
            $('#info-product-name').text(opt.data('product-name'));
            $('#info-customer').text(opt.data('customer') || '-');
            $('#info-trial-no').text(opt.data('trial-no'));
            
            $('#formula-info').show();
            $('#procedure-section').show();
        } else {
            $('#formula-info').hide();
            $('#procedure-section').hide();
        }
    });

    $('#btn-add-step').on('click', function() {
        const phase = $('#input-phase').val().trim();
        const description = $('#input-description').val().trim();

        if (!phase || !description) {
            Swal.fire('Error', 'Step dan Deskripsi harus diisi!', 'error');
            return;
        }

        if (description.length < 10) {
            Swal.fire('Error', 'Deskripsi minimal 10 karakter!', 'error');
            return;
        }

        procedures.push({ phase, description });
        renderTable();
        
        // Reset inputs
        $('#input-description').val('');
        $('#input-phase').val('');
    });

    function renderTable() {
        const tbody = $('#procedures-tbody');
        const container = $('#hidden-inputs-container');
        
        tbody.empty();
        container.empty();

        if (procedures.length === 0) {
            tbody.append('<tr id="no-data-row"><td colspan="4" class="text-center text-muted">Belum ada step prosedur</td></tr>');
            return;
        }

        procedures.forEach((proc, index) => {
            const row = `
                <tr>
                    <td>${index + 1}</td>
                    <td><span class="phase-badge">${proc.phase}</span></td>
                    <td>${proc.description}</td>
                    <td>
                        <button type="button" class="btn btn-danger btn-xs btn-remove" data-index="${index}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            tbody.append(row);

            // Add hidden inputs for form submission
            container.append(`
                <input type="hidden" name="procedures[${index}][phase]" value="${proc.phase}">
                <input type="hidden" name="procedures[${index}][description]" value="${proc.description}">
            `);
        });
    }

    $(document).on('click', '.btn-remove', function() {
        const index = $(this).data('index');
        procedures.splice(index, 1);
        renderTable();
    });

    $('#procedureForm').on('submit', function(e) {
        if (procedures.length === 0) {
            e.preventDefault();
            Swal.fire('Error', 'Minimal harus ada 1 step prosedur!', 'error');
        }
    });
});
</script>
@endpush