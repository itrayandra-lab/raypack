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

        <!-- Procedure Details -->
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-list-ol"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="panel-action mb-3">
                    <a href="{{ route('procedures.edit', $formula->id) }}" class="btn btn-warning btn-sm">
                        <i class="fa fa-edit"></i> Edit Prosedur
                    </a>
                    <a href="{{ route('procedures.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali ke Daftar
                    </a>
                </div>

                @if($formula->procedures->count() > 0)
                    <div class="procedure-list">
                        @foreach($formula->procedures as $procedure)
                            <div class="procedure-step mb-4">
                                <div class="step-header">
                                    <h4 class="text-primary">
                                        <span class="badge badge-primary">Step {{ $procedure->step_no }}</span>
                                    </h4>
                                    <small class="text-muted">
                                        <i class="fa fa-clock-o"></i> 
                                        Dibuat: {{ $procedure->logged_at->format('d/m/Y H:i:s') }}
                                    </small>
                                </div>
                                <div class="step-content">
                                    <div class="well">
                                        {!! nl2br(e($procedure->description)) !!}
                                    </div>
                                </div>
                            </div>
                            @if(!$loop->last)
                                <hr class="step-divider">
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="alert alert-warning">
                        <i class="fa fa-exclamation-triangle"></i>
                        <strong>Belum ada prosedur!</strong> Formulasi ini belum memiliki prosedur pembuatan.
                        <a href="{{ route('procedures.edit', $formula->id) }}" class="btn btn-sm btn-warning ml-2">
                            <i class="fa fa-plus"></i> Tambah Prosedur
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.procedure-step {
    border-left: 4px solid #337ab7;
    padding-left: 15px;
}
.step-header {
    margin-bottom: 10px;
}
.step-content .well {
    background-color: #f8f9fa;
    border: 1px solid #e9ecef;
    margin-bottom: 0;
    line-height: 1.6;
}
.step-divider {
    border-top: 2px dashed #ddd;
    margin: 20px 0;
}
</style>
@endpush