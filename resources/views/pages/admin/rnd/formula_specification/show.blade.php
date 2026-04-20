@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-info-circle"></i> {{ $page }}
                    <div class="pull-right">
                        @can('edit formula specifications')
                        <a href="{{ route('formula-specifications.edit', $specification->id) }}" class="btn btn-xs btn-warning">
                            <i class="fa fa-edit"></i> Edit
                        </a>
                        @endcan
                        <a href="{{ route('formula-specifications.index') }}" class="btn btn-xs btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-striped">
                            <tr>
                                <th width="35%">No. Formula</th>
                                <td>{{ $specification->formula->formula_no }}</td>
                            </tr>
                            <tr>
                                <th>Nama Produk</th>
                                <td>{{ $specification->formula->product_name }}</td>
                            </tr>
                            <tr>
                                <th>Customer</th>
                                <td>{{ $specification->formula->customer ? $specification->formula->customer->full_name : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-striped">
                            <tr>
                                <th width="35%">Operator</th>
                                <td>{{ $specification->formula->operator ? $specification->formula->operator->name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Dev R&D</th>
                                <td>{{ $specification->dev_rnd_date ? $specification->dev_rnd_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>
                                    <span class="badge {{ $specification->status_color }}">
                                        {{ $specification->status_label }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr>

                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">Spesifikasi Fisik</h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-bordered">
                                    <tbody>
                                        <tr>
                                            <td width="20%" class="bg-light"><strong>Warna</strong></td>
                                            <td>{{ $specification->color ?: '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Bentuk</strong></td>
                                            <td>{{ $specification->form_types ?: '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Bau</strong></td>
                                            <td>{{ $specification->odor ?: '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Kemasan</strong></td>
                                            <td>{{ $specification->packagingType ? $specification->packagingType->package_name : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Homogenitas</strong></td>
                                            <td>{{ $specification->homogeneity ?: '-' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">Parameter Uji</h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-bordered">
                                    <thead class="bg-dark text-white">
                                        <tr>
                                            <th colspan="2">Parameter Uji</th>
                                            <th width="30%">Standar</th>
                                            <th width="30%">Hasil Pemeriksaan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="2" class="bg-light"><strong>pH</strong></td>
                                            <td>{{ $specification->ph_standard ?: '-' }}</td>
                                            <td>{{ $specification->ph_result ?: '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td rowspan="5" class="bg-light" style="vertical-align: middle;"><strong>Viskositas</strong></td>
                                            <td class="bg-light"><strong>Rotor</strong></td>
                                            <td>{{ $specification->viscosity_standard_rotor ?: '-' }}</td>
                                            <td>{{ $specification->viscosity_result_rotor ?: '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Revs</strong></td>
                                            <td>{{ $specification->revs_standard ?: '-' }}</td>
                                            <td>{{ $specification->revs_result ?: '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Time</strong></td>
                                            <td>{{ $specification->viscosity_time_standard ?: '-' }}</td>
                                            <td>{{ $specification->viscosity_time_result ?: '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Angel</strong></td>
                                            <td>{{ $specification->angle_standard ?: '-' }}</td>
                                            <td>{{ $specification->angle_result ?: '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Range</strong></td>
                                            <td>{{ $specification->range_standard ?: '-' }}</td>
                                            <td>{{ $specification->range_result ?: '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td colspan="2" class="bg-light"><strong>Berat Jenis</strong></td>
                                            <td>{{ $specification->density_standard ?: '-' }}</td>
                                            <td>{{ $specification->density_result ?: '-' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                @if($specification->note)
                <div class="row">
                    <div class="col-md-12">
                        <div class="well">
                            <strong>Catatan:</strong><br>
                            {{ $specification->note }}
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
    .bg-dark { background-color: #343a40 !important; color: white !important; }
    .bg-light { background-color: #f8f9fa !important; }
    .label-badge-info { background-color: #5bc0de; }
    .label-badge-warning { background-color: #f0ad4e; }
    .label-badge-success { background-color: #5cb85c; }
    .label-badge-danger { background-color: #d9534f; }
    .label-badge-secondary { background-color: #777; }
</style>
@endpush
