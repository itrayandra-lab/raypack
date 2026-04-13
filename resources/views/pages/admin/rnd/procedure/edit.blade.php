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
                                                <td id="info-formula-no">{{ $formula->formula_no }}</td>
                                            </tr>
                                            <tr>
                                                <th>Nama Produk:</th>
                                                <td id="info-product-name">{{ $formula->product_name }}</td>
                                            </tr>
                                            <tr>
                                                <th>Customer:</th>
                                                <td id="info-customer">{{ $formula->customer ? $formula->customer->full_name : '-' }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <table class="table table-borderless">
                                            <tr>
                                                <th width="40%">No Percobaan:</th>
                                                <td id="info-trial-no">{{ $formula->trial_no }}</td>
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
                                    <i class="fa fa-check-square-o"></i> Spesifikasi
                                    <i class="fa fa-angle-down pull-right"></i>
                                </a>
                            </h4>
                        </div>
                        <div id="collapseSpec" class="panel-collapse collapse">
                            <div class="panel-body">
                                <table class="table table-bordered table-sm" id="spec-table">
                                    <thead>
                                        <tr>
                                            <th>Parameter</th>
                                            <th>Spesifikasi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="2" class="text-center text-muted">Loading...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">
                                <a data-toggle="collapse" data-parent="#accordion" href="#collapseIngredients" class="collapsed">
                                    <i class="fa fa-flask"></i> Daftar Bahan Baku
                                    <i class="fa fa-angle-down pull-right"></i>
                                </a>
                            </h4>
                        </div>
                        <div id="collapseIngredients" class="panel-collapse collapse">
                            <div class="panel-body">
                                <table class="table table-bordered table-sm" id="ingredients-table">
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
                                    <tbody>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">Loading...</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr style="background:#f5f5f5;font-weight:700;">
                                            <td colspan="3" class="text-right">Total</td>
                                            <td id="ingredients-total" class="text-left">-</td>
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

        <!-- Edit Procedure Form -->
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-edit"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <form id="procedureForm" action="{{ route('procedures.update', $formula->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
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
                                    <th width="150">Step</th>
                                    <th>Prosedur</th>
                                    <th width="100">Action</th>
                                </tr>
                            </thead>
                            <tbody id="procedures-tbody">
                                <!-- Data will be loaded via JS -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Hidden Inputs Container -->
                    <div id="hidden-inputs-container"></div>

                    <div class="form-group mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Perubahan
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
    // Load existing procedures
    let procedures = @json($formula->procedures->map(function($p) {
        return [
            'phase' => $p->phase,
            'description' => $p->description
        ];
    }));
    
    $('.select2').select2();

    // Load formula information on page load
    loadFormulaInfo();

    function loadFormulaInfo() {
        $.get("{{ route('procedures.formula-info', $formula->id) }}")
            .done(function(data) {
                // Update basic information
                $('#info-netto').text(data.netto);
                $('#info-total-percentage').text(data.total_percentage + '%');
                
                // Update specification table
                const specTbody = $('#spec-table tbody');
                specTbody.empty();
                
                const specifications = [
                    { label: 'Bentuk', value: data.specification.form },
                    { label: 'Warna', value: data.specification.color },
                    { label: 'Aroma', value: data.specification.odor },
                    { label: 'Viskositas', value: data.specification.viscosity },
                    { label: 'Viskositas (Time)', value: data.specification.viscosity_time },
                    { label: 'pH', value: data.specification.ph },
                    { label: 'Homogenitas', value: data.specification.homogeneity },
                    { label: 'Kemasan', value: data.specification.packaging }
                ];
                
                specifications.forEach(function(spec) {
                    specTbody.append(`
                        <tr>
                            <td><strong>${spec.label}</strong></td>
                            <td>${spec.value}</td>
                        </tr>
                    `);
                });
                
                // Update ingredients table
                const ingredientsTbody = $('#ingredients-table tbody');
                ingredientsTbody.empty();
                
                if (data.ingredients && data.ingredients.length > 0) {
                    let totalPct = 0;
                    data.ingredients.forEach(function(ing) {
                        ingredientsTbody.append(`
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
                    $('#ingredients-total').text(totalPct % 1 === 0 ? totalPct.toFixed(0) + '%' : totalPct.toFixed(2) + '%');
                } else {
                    ingredientsTbody.append('<tr><td colspan="6" class="text-center text-muted">Tidak ada data</td></tr>');
                    $('#ingredients-total').text('-');
                }
            })
            .fail(function() {
                console.error('Gagal mengambil data formulasi');
                $('#spec-table tbody').html('<tr><td colspan="2" class="text-center text-danger">Gagal memuat data</td></tr>');
                $('#ingredients-table tbody').html('<tr><td colspan="4" class="text-center text-danger">Gagal memuat data</td></tr>');
            });
    }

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
                    <td><span class="phase-badge">${proc.phase || '-'}</span></td>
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
                <input type="hidden" name="procedures[${index}][phase]" value="${proc.phase || ''}">
                <input type="hidden" name="procedures[${index}][description]" value="${proc.description}">
            `);
        });
    }

    // Initial render
    renderTable();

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
        
        $('#input-description').val('');
        $('#input-phase').val('');
    });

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