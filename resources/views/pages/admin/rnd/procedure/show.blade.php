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
                                <th>Tanggal Trial:</th>
                                <td>{{ $formula->trial_date ? $formula->trial_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                        </table>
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
</style>
@endpush