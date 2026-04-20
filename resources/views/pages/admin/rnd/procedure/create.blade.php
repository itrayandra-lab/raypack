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
                                                        data-customer="{{ $formula->customer ? $formula->customer->full_name : '' }}"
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
                                    <div class="panel-group" id="accordion">
                                        <div class="panel panel-default">
                                            <div class="panel-heading">
                                                <h4 class="panel-title">
                                                    <a data-toggle="collapse" data-parent="#accordion" href="#collapseBasic">
                                                        <i class="fa fa-info-circle"></i> Informasi Dasar
                                                        <i class="fa fa-angle-down pull-right"></i>
                                                    </a>
                                                </h4>
                                            </div>
                                            <div id="collapseBasic" class="panel-collapse collapse in">
                                                <div class="panel-body">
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
                                                                <tr>
                                                                    <th>Customer:</th>
                                                                    <td id="info-customer">-</td>
                                                                </tr>
                                                            </table>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <table class="table table-borderless">
                                                                <tr>
                                                                    <th width="40%">No Percobaan:</th>
                                                                    <td id="info-trial-no">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Netto:</th>
                                                                    <td id="info-netto">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Total %:</th>
                                                                    <td id="info-total-percentage">-</td>
                                                                </tr>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="panel panel-default">
                                            <div class="panel-heading">
                                                <h4 class="panel-title">
                                                    <a data-toggle="collapse" data-parent="#accordion" href="#collapseSpec" class="collapsed">
                                                        <i class="fa fa-flask"></i> Spesifikasi
                                                        <i class="fa fa-angle-down pull-right"></i>
                                                    </a>
                                                </h4>
                                            </div>
                                            <div id="collapseSpec" class="panel-collapse collapse">
                                                <div class="panel-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <table class="table table-borderless">
                                                                <tr>
                                                                    <th width="40%">Bentuk:</th>
                                                                    <td id="spec-form">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Warna:</th>
                                                                    <td id="spec-color">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Aroma:</th>
                                                                    <td id="spec-odor">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Kemasan:</th>
                                                                    <td id="spec-packaging">-</td>
                                                                </tr>
                                                            </table>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <table class="table table-borderless">
                                                                <tr>
                                                                    <th width="40%">Viskositas:</th>
                                                                    <td id="spec-viscosity">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Viskositas (Time):</th>
                                                                    <td id="spec-viscosity-time">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>pH:</th>
                                                                    <td id="spec-ph">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Homogenitas:</th>
                                                                    <td id="spec-homogeneity">-</td>
                                                                </tr>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="panel panel-default">
                                            <div class="panel-heading">
                                                <h4 class="panel-title">
                                                    <a data-toggle="collapse" data-parent="#accordion" href="#collapseIngredients" class="collapsed">
                                                        <i class="fa fa-list"></i> Daftar Bahan Baku
                                                        <i class="fa fa-angle-down pull-right"></i>
                                                    </a>
                                                </h4>
                                            </div>
                                            <div id="collapseIngredients" class="panel-collapse collapse">
                                                <div class="panel-body">
                                                    <div class="table-responsive">
                                                        <table class="table table-bordered table-sm">
                                                            <thead class="bg-primary" style="background-color: #337ab7; color: white;">
                                                                <tr>
                                                                    <th width="5%">No</th>
                                                                    <th width="8%">Fase</th>
                                                                    <th width="35%">Bahan Baku</th>
                                                                    <th width="10%">%</th>
                                                                    <th width="22%">Fungsi</th>
                                                                    <th width="20%">Supplier</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody id="ingredients-tbody">
                                                                <tr>
                                                                    <td colspan="6" class="text-center text-muted">Tidak ada data</td>
                                                                </tr>
                                                            </tbody>
                                                            <tfoot>
                                                                <tr style="background:#f5f5f5;font-weight:700;">
                                                                    <td colspan="3" class="text-right">Total</td>
                                                                    <td id="ingredients-total-pct" class="text-left">-</td>
                                                                    <td colspan="2"></td>
                                                                </tr>
                                                            </tfoot>
                                                        </table>
                                                    </div>
                                                </div>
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
    .table-borderless td, .table-borderless th {
        border: none !important;
        padding: 5px 8px !important;
    }
    .panel-title a {
        display: block;
        text-decoration: none;
        color: #333;
    }
    .panel-title a:hover {
        text-decoration: none;
        color: #337ab7;
    }
    .panel-title a .fa-angle-down {
        transition: transform 0.3s;
    }
    .panel-title a.collapsed .fa-angle-down {
        transform: rotate(-90deg);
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
            // Tampilkan loading
            $('#formula-info').show();
            $('#procedure-section').hide();
            $('#ingredients-tbody').html('<tr><td colspan="6" class="text-center"><i class="fa fa-spinner fa-spin"></i> Memuat data...</td></tr>');
            $('#info-formula-no, #info-product-name, #info-customer, #info-trial-no, #info-netto, #info-total-percentage').text('...');
            $('#ingredients-total-pct').text('...');

            $.get("{{ route('procedures.formula-info', ':id') }}".replace(':id', val))
                .done(function(data) {
                    
                    $('#info-formula-no').text(data.formula_no);
                    $('#info-product-name').text(data.product_name);
                    $('#info-customer').text(data.customer_name);
                    $('#info-trial-no').text(data.trial_no);
                    $('#info-netto').text(data.netto);
                    $('#info-total-percentage').text(data.total_percentage + '%');
                    
                    $('#spec-form').text(data.specification.form);
                    $('#spec-color').text(data.specification.color);
                    $('#spec-odor').text(data.specification.odor);
                    $('#spec-viscosity').text(data.specification.viscosity);
                    $('#spec-viscosity-time').text(data.specification.viscosity_time);
                    $('#spec-ph').text(data.specification.ph);
                    $('#spec-homogeneity').text(data.specification.homogeneity);
                    $('#spec-packaging').text(data.specification.packaging);
                    
                    const tbody = $('#ingredients-tbody');
                    tbody.empty();
                    if (data.ingredients && data.ingredients.length > 0) {
                        let totalPct = 0;
                        data.ingredients.forEach(function(ing) {
                            tbody.append(`
                                <tr>
                                    <td class="text-center">${ing.no}</td>
                                    <td class="text-center"><span class="badge badge-info">${ing.phase}</span></td>
                                    <td><small>${ing.name}</small></td>
                                    <td class="text-left">${ing.percentage}%</td>
                                    <td><small>${ing.function}</small></td>
                                    <td><small>${ing.supplier}</small></td>
                                </tr>
                            `);
                            totalPct += parseFloat(ing.percentage) || 0;
                        });
                        $('#ingredients-total-pct').text(totalPct % 1 === 0 ? totalPct.toFixed(0) + '%' : totalPct.toFixed(2) + '%');
                    } else {
                        tbody.append('<tr><td colspan="6" class="text-center text-muted">Tidak ada data</td></tr>');
                        $('#ingredients-total-pct').text('-');
                    }
                    
                    $('#formula-info').show();
                    $('#procedure-section').show();
                })
                .fail(function() {
                    Swal.fire('Error', 'Gagal mengambil data formulasi', 'error');
                });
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