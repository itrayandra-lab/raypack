@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    <a href="{{ route('formulas.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> <span>Kembali ke Index</span>
                    </a>
                    <a href="{{ route('formulas.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>Buat Formulasi Baru</span>
                    </a>
                </div>

                @if($formulaGroups->count() > 0)
                    @foreach($formulaGroups as $requestNo => $formulas)
                        @php
                            $firstFormula = $formulas->first();
                            $sampleRequest = $firstFormula->sampleRequest;
                        @endphp
                        
                        <div class="panel panel-default" style="margin-top: 20px;">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <strong>No Request: {{ $requestNo }}</strong>
                                    @if($sampleRequest)
                                        | Customer: {{ $sampleRequest->customer->nama_customer ?? '-' }}
                                        | Brand: {{ $sampleRequest->brand->brand_name ?? '-' }}
                                    @endif
                                </h4>
                            </div>
                            <div class="panel-body">
                                @foreach($formulas as $formula)
                                    <div class="formula-section" style="margin-bottom: 30px;">
                                        <h5 class="text-primary">
                                            <strong>{{ $formula->formula_no }}</strong> - {{ $formula->product_name }}
                                            <span class="badge {{ $formula->status_color }}">{{ $formula->status_label }}</span>
                                        </h5>
                                        
                                        @if($formula->details->count() > 0)
                                            <div class="table-responsive">
                                                <table class="table table-striped table-bordered table-condensed">
                                                    <thead class="bg-light">
                                                        <tr>
                                                            <th>No</th>
                                                            <th>Tanggal</th>
                                                            <th>Customer</th>
                                                            <th>Nama Produk</th>
                                                            <th>Bahan Baku</th>
                                                            <th>%</th>
                                                            <th>Jumlah Ditimbang (gr)</th>
                                                            <th>Fungsi</th>
                                                            <th>Supplier</th>
                                                            <th>Penambahan/Pergantian</th>
                                                            <th>Netto</th>
                                                            <th>Satuan</th>
                                                            <th>Operator</th>
                                                            <th>Sales</th>
                                                            <th>No Request</th>
                                                            <th>Status Halal</th>
                                                            <th>Formulator</th>
                                                            <th>Fase</th>
                                                            <th>Waktu</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
     