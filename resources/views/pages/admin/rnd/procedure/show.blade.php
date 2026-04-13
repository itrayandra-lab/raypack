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
                                    <thead>
                                        <tr>
                                            <th width="50">No</th>
                                            <th>Bahan</th>
                                            <th width="100">%</th>
                                            <th width="150">Fungsi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">Loading...</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="2" class="text-right">Total:</th>
                                            <th id="ingredients-total">-</th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Procedure Details -->
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-list-ol"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="panel-action mb-4">
                    <a href="{{ route('procedures.edit', $formula->id) }}" class="btn btn-warning btn-sm">
                        <i class="fa fa-edit"></i> Edit Prosedur
                    </a>
                    <a href="{{ route('procedures.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali ke Daftar
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th width="50">No</th>
                                <th width="150">Step</th>
                                <th>Prosedur Pembuatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($formula->procedures as $index => $procedure)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td><span class="phase-badge">{{ $procedure->phase ?: '-' }}</span></td>
                                    <td>{{ $procedure->description }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Belum ada step prosedur</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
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
<script>
$(document).ready(function() {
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
                    data.ingredients.forEach(function(ing) {
                        ingredientsTbody.append(`
                            <tr>
                                <td class="text-center">${ing.no}</td>
                                <td><small>${ing.name}</small></td>
                                <td class="text-right">${ing.percentage}%</td>
                                <td><small>${ing.function}</small></td>
                            </tr>
                        `);
                    });
                } else {
                    ingredientsTbody.append('<tr><td colspan="4" class="text-center text-muted">Tidak ada data</td></tr>');
                }
                
                // Update total percentage
                $('#ingredients-total').text(data.total_percentage + '%');
            })
            .fail(function() {
                console.error('Gagal mengambil data formulasi');
                $('#spec-table tbody').html('<tr><td colspan="2" class="text-center text-danger">Gagal memuat data</td></tr>');
                $('#ingredients-table tbody').html('<tr><td colspan="4" class="text-center text-danger">Gagal memuat data</td></tr>');
            });
    }
});
</script>
@endpush