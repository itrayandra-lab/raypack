@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div id="loading-indicator" class="alert alert-info" style="display: none;">
            <i class="fa fa-spinner fa-spin"></i> Menyimpan perubahan...
        </div>
        
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $formula->formula_no }}</h3>
                <div class="panel-actions">
                    <a href="{{ route('formulas.show', $formula->id) }}" class="btn btn-info btn-sm">
                        <i class="fa fa-eye"></i> Detail
                    </a>
                    <a href="{{ route('formulas.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="panel-body">
                <form id="formula-form">
                    @csrf
                    @method('PUT')
                </form>
                
                <hr>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Customer <span class="text-danger">*</span></label>
                            <select name="customer_id" class="form-control select2" data-field="customer_id" required>
                                <option value="">Pilih Customer</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" {{ $formula->customer_id == $customer->id ? 'selected' : '' }}>
                                        {{ $customer->nama_customer }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>No Percobaan <span class="text-danger">*</span></label>
                            <input type="text" name="trial_no" class="form-control auto-save" data-field="trial_no" value="{{ $formula->trial_no }}" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Nama Produk <span class="text-danger">*</span></label>
                            <input type="text" name="product_name" class="form-control auto-save" data-field="product_name" value="{{ $formula->product_name }}" required>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="trial_date" class="form-control auto-save" data-field="trial_date" value="{{ $formula->trial_date->format('Y-m-d') }}" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Sales (PIC)</label>
                            <input type="text" class="form-control" value="{{ $formula->customer->salesPic->name ?? '-' }}" readonly style="background-color: #f5f5f5;">
                            <small class="text-muted">Dari customer</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Sales (Marketing)</label>
                            <select name="sales_id" class="form-control select2 auto-save" data-field="sales_id">
                                <option value="">Pilih Sales</option>
                                @foreach($companies as $company)
                                    <option value="{{ $company->id }}" {{ $formula->sales_id == $company->id ? 'selected' : '' }}>
                                        {{ $company->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Formulator <span class="text-danger">*</span></label>
                            <select name="formulator_id" class="form-control select2 auto-save" data-field="formulator_id" required>
                                <option value="">Pilih Formulator</option>
                                @foreach($rndEmployees as $employee)
                                    <option value="{{ $employee->id }}" {{ $formula->formulator_id == $employee->id ? 'selected' : '' }}>
                                        {{ $employee->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>            
                
                <div class="row">
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Netto <span class="text-danger">*</span></label>
                            <input type="text" name="netto" class="form-control auto-save" data-field="netto" value="{{ rtrim(rtrim(number_format($formula->netto, 3, ',', '.'), '0'), ',') }}" required>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Satuan <span class="text-danger">*</span></label>
                            <select name="unit" class="form-control select2" data-field="unit" required>
                                <option value="">Pilih Satuan</option>
                                @foreach($uoms as $uom)
                                    <option value="{{ $uom->symbol }}" {{ $formula->unit == $uom->symbol ? 'selected' : '' }}>
                                        {{ $uom->symbol }} - {{ $uom->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Total %</label>
                            <input type="text" id="total-percentage-header" class="form-control" value="{{ rtrim(rtrim(number_format($formula->total_percentage, 4, ',', '.'), '0'), ',') }}%" readonly>
                        </div>
                    </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Catatan</label>
                        <input type="text" name="notes" class="form-control auto-save" data-field="notes" value="{{ $formula->notes }}">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group" style="margin-top: 5px;">
                        <label style="font-weight: 600; display: block;">Produk Inovasi R&D ?</label>
                        <div class="innovation-switch-wrap">
                            <span class="innovation-side {{ !$formula->is_innovation ? 'active' : '' }}" id="innovation-label-no">Tidak</span>
                            <label class="innovation-switch">
                                <input type="checkbox" id="is-innovation-toggle" {{ $formula->is_innovation ? 'checked' : '' }}>
                                <span class="innovation-slider"></span>
                            </label>
                            <span class="innovation-side {{ $formula->is_innovation ? 'active' : '' }}" id="innovation-label-yes">Ya</span>
                            @if($formula->is_innovation)
                                <span class="label label-success innovation-badge" style="font-size: 13px; padding: 6px 10px;"><i class="fa fa-lightbulb-o"></i> Produk Inovasi</span>
                            @endif
                        </div>
                        <small class="text-muted" style="display:block; margin-top:6px;">Aktifkan jika formulasi ini merupakan produk inovasi dari R&D</small>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="form-group" style="margin-top: 5px;">
                        <label style="font-weight: 600; display: block;">Customer Request Price ?</label>
                        <div class="innovation-switch-wrap">
                            <span class="innovation-side {{ !$formula->is_customer_request_price ? 'active' : '' }}" id="crp-label-no">Tidak</span>
                            <label class="innovation-switch">
                                <input type="checkbox" id="crp-toggle" {{ $formula->is_customer_request_price ? 'checked' : '' }}>
                                <span class="innovation-slider"></span>
                            </label>
                            <span class="innovation-side {{ $formula->is_customer_request_price ? 'active' : '' }}" id="crp-label-yes">Ya</span>
                            <span id="for-marketing-wrap" style="margin-left:18px; {{ $formula->is_customer_request_price ? '' : 'display:none;' }}">
                                <label style="font-weight: 600; margin:0; cursor:pointer;">
                                    <input type="checkbox" id="for-marketing-check" style="margin-right:6px;" {{ $formula->for_marketing ? 'checked' : '' }}>Untuk Marketing
                                </label>
                            </span>
                        </div>
                        <small class="text-muted" style="display:block; margin-top:6px;">Ya: nomor request memakai kode CRP</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group" style="margin-top: 5px;">
                        <label style="font-weight: 600;">No Request</label>
                        <input type="text" id="request-no-info" class="form-control" value="{{ $formula->sampleRequest?->no_request ?? '-' }}" readonly style="background-color:#f5f5f5; font-weight:700;">
                        <small class="text-muted">Nomor request memakai kode dan urutan terakhir dari Sales (Marketing)</small>
                    </div>
                </div>
            </div>
            
                <div class="row">
                    <div class="col-md-12 text-center">
                        <div class="formula-info-header">
                            <h4 id="formula-no-header"><strong>{{ $formula->formula_no }}</strong></h4>
                            <div class="status-container-center">
                                <div class="status-progress">
                                    <div class="status-step {{ $formula->status == 'draft' ? 'active' : ($formula->status == 'checking' || $formula->status == 'release' ? 'completed' : '') }}">
                                        <span class="badge {{ $formula->status == 'draft' ? 'badge-primary' : ($formula->status == 'checking' || $formula->status == 'release' ? 'badge-success' : 'badge-default') }}">
                                            {{ $formula->status == 'draft' ? '1' : '✓' }}
                                        </span> 
                                        Draft
                                        <div class="status-button-container">
                                            @if($formula->status == 'draft' && Auth::user()->can('edit formulas draft'))
                                                <button type="button" class="btn btn-primary btn-xs status-update-btn" data-status="draft">
                                                    <i class="fa fa-edit"></i> Update
                                                </button>
                                            @elseif($formula->status == 'checking' && Auth::user()->can('change status checking to draft'))
                                                <button type="button" class="btn btn-warning btn-xs status-change-btn" data-from="checking" data-to="draft">
                                                    <i class="fa fa-arrow-left"></i> Kembali ke Draft
                                                </button>
                                            @elseif($formula->status == 'draft')
                                                <button type="button" class="btn btn-default btn-xs" disabled>
                                                    <i class="fa fa-lock"></i> Locked
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="status-step {{ $formula->status == 'checking' ? 'active' : ($formula->status == 'release' ? 'completed' : '') }}">
                                        <span class="badge {{ $formula->status == 'checking' ? 'badge-warning' : ($formula->status == 'release' ? 'badge-success' : 'badge-default') }}">
                                            {{ $formula->status == 'checking' ? '2' : ($formula->status == 'release' ? '✓' : '2') }}
                                        </span> 
                                        Checking
                                        <div class="status-button-container">
                                            @if($formula->status == 'checking' && Auth::user()->can('edit formulas checking'))
                                                <button type="button" class="btn btn-warning btn-xs status-update-btn" data-status="checking">
                                                    <i class="fa fa-edit"></i> Update
                                                </button>
                                            @elseif($formula->status == 'draft' && Auth::user()->can('change status draft to checking'))
                                                <button type="button" class="btn btn-success btn-xs status-change-btn" data-from="draft" data-to="checking">
                                                    <i class="fa fa-arrow-right"></i> Lanjut
                                                </button>
                                            @elseif($formula->status == 'checking')
                                                <button type="button" class="btn btn-default btn-xs" disabled>
                                                    <i class="fa fa-lock"></i> Locked
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="status-step {{ $formula->status == 'release' ? 'completed' : '' }}">
                                        <span class="badge {{ $formula->status == 'release' ? 'badge-success' : 'badge-default' }}">
                                            {{ $formula->status == 'release' ? '✓' : '3' }}
                                        </span> 
                                        Release
                                        <div class="status-button-container">
                                            @if($formula->status == 'release')
                                                <div class="alert alert-success text-center" style="margin: 5px 0; padding: 5px;">
                                                    <i class="fa fa-check-circle"></i> Released
                                                </div>
                                            @elseif($formula->status == 'checking' && Auth::user()->can('change status checking to release'))
                                                <button type="button" class="btn btn-success btn-xs status-change-btn" data-from="checking" data-to="release">
                                                    <i class="fa fa-rocket"></i> Release
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-default btn-xs" disabled>
                                                    <i class="fa fa-lock"></i> Locked
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                @if($formula->sampleRequest && ($formula->sampleRequest->active_ingredients || $formula->sampleRequest->note_marketing || $formula->sampleRequest->skin_type || $formula->sampleRequest->product_application || $formula->sampleRequest->color || $formula->sampleRequest->fragrance || $formula->sampleRequest->netto_value))
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel-group" id="sampleRequestInfo" role="tablist">

                            @if($formula->sampleRequest->skin_type || $formula->sampleRequest->product_application || $formula->sampleRequest->color || $formula->sampleRequest->fragrance || $formula->sampleRequest->netto_value)
                            <div class="panel panel-primary">
                                <div class="panel-heading" role="tab" style="cursor:pointer; background:#6c5ce7; border-color:#6c5ce7;" data-toggle="collapse" data-target="#collapseSpesifikasi" aria-expanded="false">
                                    <h4 class="panel-title" style="margin:0;">
                                        <i class="fa fa-list-alt" style="margin-right:6px;"></i>
                                        <strong>Spesifikasi Produk</strong>
                                        <i class="fa fa-chevron-down pull-right"></i>
                                    </h4>
                                </div>
                                <div id="collapseSpesifikasi" class="panel-collapse collapse" role="tabpanel">
                                    <div class="panel-body" style="background:#f3f0ff; border-left:4px solid #6c5ce7; font-size:13px;">
                                        <table class="table table-condensed" style="margin:0;">
                                            @if($formula->sampleRequest->skin_type)
                                            <tr><td width="35%"><strong>Jenis Kulit</strong></td><td>{{ $formula->sampleRequest->skin_type }}</td></tr>
                                            @endif
                                            @if($formula->sampleRequest->product_application)
                                            <tr><td><strong>Area Aplikasi</strong></td><td>{{ $formula->sampleRequest->product_application }}</td></tr>
                                            @endif
                                            @if($formula->sampleRequest->color)
                                            <tr><td><strong>Warna Sediaan</strong></td><td>{{ $formula->sampleRequest->color }}</td></tr>
                                            @endif
                                            @if($formula->sampleRequest->fragrance)
                                            <tr><td><strong>Deskripsi Aroma</strong></td><td>{{ $formula->sampleRequest->fragrance }}</td></tr>
                                            @endif
                                            @if($formula->sampleRequest->netto_value)
                                            <tr><td><strong>Netto</strong></td><td>{{ number_format($formula->sampleRequest->netto_value, 2) }} {{ $formula->sampleRequest->nettoUom?->symbol ?? $formula->sampleRequest->nettoUom?->name ?? '' }}</td></tr>
                                            @endif
                                        </table>
                                        <div style="margin-top:10px;">
                                            <a href="{{ route('rnd.sample-requests.show', $formula->sampleRequest->id) }}" target="_blank" class="btn btn-xs" style="background:#6c5ce7; color:white; border:none;">
                                                <i class="fa fa-external-link"></i> Lihat Detail Request
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endif

                            @if($formula->sampleRequest->active_ingredients)
                            <div class="panel panel-warning">
                                <div class="panel-heading" role="tab" id="headingAktif" style="cursor:pointer;" data-toggle="collapse" data-target="#collapseAktif" aria-expanded="false">
                                    <h4 class="panel-title" style="margin:0;">
                                        <i class="fa fa-flask" style="margin-right:6px; color:#fff;"></i>
                                        <strong style="color:#fff;">Kandungan Bahan Aktif & Rekomendasi Marketing</strong>
                                        <i class="fa fa-chevron-down pull-right"></i>
                                    </h4>
                                </div>
                                <div id="collapseAktif" class="panel-collapse collapse" role="tabpanel">
                                    <div class="panel-body" style="background:#fff8e1; border-left:4px solid #f39c12; font-size:13px; line-height:1.7;">
                                        @if($formula->sampleRequest->active_ingredients)
                                            <div style="white-space:pre-line; margin-bottom:10px;">{{ $formula->sampleRequest->active_ingredients }}</div>
                                        @endif
                                        <a href="{{ route('rnd.sample-requests.show', $formula->sampleRequest->id) }}" target="_blank" class="btn btn-xs btn-warning">
                                            <i class="fa fa-external-link"></i> Lihat Detail Request
                                        </a>
                                    </div>
                                </div>
                            </div>
                            @endif

                            @if($formula->sampleRequest->note_marketing)
                            <div class="panel panel-info">
                                <div class="panel-heading" role="tab" id="headingMarketing" style="cursor:pointer;" data-toggle="collapse" data-target="#collapseMarketing" aria-expanded="false">
                                    <h4 class="panel-title" style="margin:0;">
                                        <i class="fa fa-comment" style="margin-right:6px; color:#fff;"></i>
                                        <strong style="color:#fff;">Catatan Marketing</strong>
                                        <i class="fa fa-chevron-down pull-right"></i>
                                    </h4>
                                </div>
                                <div id="collapseMarketing" class="panel-collapse collapse" role="tabpanel">
                                    <div class="panel-body" style="background:#e3f2fd; border-left:4px solid #3498db; font-size:13px; line-height:1.7;">
                                        <div style="white-space:pre-line; margin-bottom:10px;">{{ $formula->sampleRequest->note_marketing }}</div>
                                        <a href="{{ route('rnd.sample-requests.show', $formula->sampleRequest->id) }}" target="_blank" class="btn btn-xs btn-info">
                                            <i class="fa fa-external-link"></i> Lihat Detail Request
                                        </a>
                                    </div>
                                </div>
                            </div>
                            @endif

                        </div>
                    </div>
                </div>
                @endif

                <div class="row">
                    <div class="col-md-8">
                        <h4><i class="fa fa-flask"></i> Komposisi Bahan</h4>
                    </div>
                    <div class="col-md-4 text-right">
                        <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#importFormulaModal">
                            <i class="fa fa-download"></i> Import dari Formula Lain
                        </button>
                    </div>
                </div>
            
                <div class="panel panel-success">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <i class="fa fa-plus"></i> Tambah Bahan Baku
                        </h4>
                    </div>
                    <div class="panel-body">
                        <form id="add-ingredient-form">
                            <div class="row">
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Fase</label>
                                        <select name="phase" class="form-control select2">
                                            <option value="">Pilih Fase</option>
                                            @foreach(range('A', 'Z') as $phase)
                                                <option value="{{ $phase }}">Fase {{ $phase }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Bahan Baku <span class="text-danger">*</span></label>
                                        <select name="ingredient_master_id" class="form-control select2 select2-ingredient" required>
                                            <option value="">Pilih Bahan Baku</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Supplier</label>
                                        <select name="supplier_id" class="form-control select2">
                                            <option value="">Pilih Supplier</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Fungsi</label>
                                        <select name="function_id" class="form-control select2">
                                            <option value="">Pilih Fungsi</option>
                                            @foreach($functions as $function)
                                                <option value="{{ $function->id }}">{{ $function->function_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Persentase (%) <span class="text-danger">*</span></label>
                                        <input type="text" name="percentage" class="form-control" placeholder="Contoh: 0,0001 / 2,5 / 25" required>
                                    </div>
                                </div>
                                <div class="col-md-1">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <button type="submit" id="btn-submit-ingredient" class="btn btn-success btn-block">
                                            <i class="fa fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Catatan Perubahan</label>
                                        <input type="text" name="note_change" class="form-control" placeholder="Catatan untuk penambahan/pergantian bahan ini...">
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            
                <div style="margin-bottom:8px;">
                    <button type="button" class="btn btn-danger btn-sm" id="btn-delete-selected" disabled>
                        <i class="fa fa-trash"></i> Hapus Terpilih (<span id="selected-count">0</span>)
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered" id="ingredients-table">
                        <thead>
                            <tr>
                                <th width="30"><input type="checkbox" id="check-all"></th>
                                <th>No</th>
                                <th>Fase</th>
                                <th>Bahan Baku</th>
                                <th>Supplier</th>
                                <th>Fungsi</th>
                                <th>%</th>
                                <th>Jumlah</th>
                                <th>Catatan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="ingredients-tbody">
                            @forelse($formula->details->sortBy('phase') as $index => $detail)
                                <tr id="ingredient-row-{{ $detail->id }}">
                                    <td><input type="checkbox" class="check-item" value="{{ $detail->id }}"></td>
                                    <td>{{ $index + 1 }}</td>
                                    <td><span class="badge badge-info">{{ $detail->phase }}</span></td>
                                    <td>
                                        {{ $detail->ingredientMaster->name ?? '-' }}
                                        @php
                                            $ingStatus = $detail->ingredientMaster ? ($ingredientStatuses[$detail->ingredientMaster->id] ?? null) : null;
                                            $detailStock = $detail->supplier_id && isset($typeStockMap[$detail->ingredient_master_id . ':' . $detail->supplier_id])
                                                ? $typeStockMap[$detail->ingredient_master_id . ':' . $detail->supplier_id]
                                                : 'gudang';
                                            $detailHalal = $detailHalalMap[$detail->id] ?? false;
                                        @endphp
                                        @if($detailStock === 'sample')
                                            <span class="badge badge-warning" style="background-color: #ffc107; color: #000;">Sample</span>
                                        @endif
                                        @if($detailHalal)
                                            <img src="{{ asset('assets/halal_indonesia.svg') }}" class="halal-logo-icon" alt="Halal" title="Halal">
                                        @endif
                                        @if($ingStatus == 'Depleted')
                                            <span class="badge badge-warning" style="background-color: #e67e22; color: #fff;">Habis</span>
                                        @elseif($ingStatus == 'Discontinued')
                                            <span class="badge badge-danger" style="background-color: #e74c3c; color: #fff;">Tidak Dipakai</span>
                                        @endif
                                    </td>
                                    <td>{{ $detail->supplier ? $detail->supplier->full_name : '-' }}</td>
                                    <td>{{ $detail->function->function_name ?? '-' }}</td>
                                    <td class="text-right">{{ rtrim(rtrim(number_format($detail->percentage, 4, ',', '.'), '0'), ',') }}%</td>
                                    <td class="text-right">{{ rtrim(rtrim(number_format($detail->quantity_weighted, 4, ',', '.'), '0'), ',') }} {{ $formula->unit }}</td>
                                    <td>{{ $detail->note_change ?? '-' }}</td>
                                    <td>
                                        <button type="button" class="btn btn-primary btn-xs edit-ingredient" 
                                            data-id="{{ $detail->id }}"
                                            data-phase="{{ $detail->phase }}"
                                            data-ingredient="{{ $detail->ingredient_master_id }}"
                                            data-ingredient-name="{{ $detail->ingredientMaster->name ?? '' }}"
                                            data-ingredient-stock="{{ $detail->supplier_id && isset($typeStockMap[$detail->ingredient_master_id . ':' . $detail->supplier_id]) ? $typeStockMap[$detail->ingredient_master_id . ':' . $detail->supplier_id] : 'gudang' }}"
                                            data-ingredient-sample="{{ $detail->ingredientMaster && in_array($detail->ingredientMaster->id, $sampleIngredientIds) ? '1' : '0' }}"
                                            data-ingredient-halal="{{ $detailHalal ? '1' : '0' }}"
                                            data-ingredient-status="{{ $ingStatus ?? '' }}"
                                            data-supplier="{{ $detail->supplier_id }}"
                                            data-function="{{ $detail->function_id }}"
                                            data-percentage="{{ rtrim(rtrim(number_format($detail->percentage, 4, ',', '.'), '0'), ',') }}"
                                            data-note="{{ $detail->note_change }}">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-danger btn-xs delete-ingredient" data-id="{{ $detail->id }}">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr id="no-ingredients-row">
                                    <td colspan="10" class="text-center text-muted">Belum ada komposisi bahan</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($formula->details->count() > 0)
                        <tfoot id="ingredients-footer">
                            <tr class="bg-light">
                                <th colspan="6">Total</th>
                                <th class="text-right" id="total-percentage">{{ rtrim(rtrim(number_format($formula->total_percentage, 4, ',', '.'), '0'), ',') }}%</th>
                                <th class="text-right" id="total-quantity">
                                    {{ rtrim(rtrim(number_format($formula->details->sum('quantity_weighted'), 4, ',', '.'), '0'), ',') }} / {{ rtrim(rtrim(number_format($formula->netto, 3, ',', '.'), '0'), ',') }} {{ $formula->unit }}
                                </th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Import Formula --}}
<div class="modal fade" id="importFormulaModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 90%; width: 1000px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-download"></i> Import Komposisi dari Formula Lain</h4>
            </div>
            <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i> Pilih formula yang ingin diimport komposisinya. Semua bahan dari formula tersebut akan ditambahkan ke formula ini.
                </div>
                
                <div class="form-group">
                    <label>Cari Formula <span class="text-danger">*</span></label>
                    <select id="import-formula-select" class="form-control" style="width: 100%;">
                        <option value="">Ketik untuk mencari formula...</option>
                    </select>
                    <small class="text-muted">Cari berdasarkan nomor formula atau nama produk</small>
                </div>
                
                <div id="formula-preview" style="display: none; margin-top: 20px;">
                    <h5><strong>Preview Komposisi:</strong></h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover">
                            <thead class="bg-light" style="position: sticky; top: 0; z-index: 10; background: #f5f5f5;">
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="8%">Fase</th>
                                    <th width="25%">Bahan Baku</th>
                                    <th width="18%">Supplier</th>
                                    <th width="15%">Fungsi</th>
                                    <th width="10%" class="text-right">%</th>
                                    <th width="19%">Catatan</th>
                                </tr>
                            </thead>
                            <tbody id="formula-preview-tbody">
                            </tbody>
                            <tfoot style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 10;">
                                <tr class="bg-light">
                                    <th colspan="5" class="text-right">Total</th>
                                    <th class="text-right" id="preview-total-percentage">0%</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="border-top: 2px solid #ddd;">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    <i class="fa fa-times"></i> Batal
                </button>
                <button type="button" class="btn btn-primary" id="btn-import-formula" disabled>
                    <i class="fa fa-download"></i> Import Komposisi
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
.innovation-switch-wrap {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-top: 6px;
}
.innovation-side {
    font-weight: 600;
    color: #888;
}
.innovation-side.active {
    color: #28a745;
}
.innovation-switch {
    position: relative;
    display: inline-block;
    width: 46px;
    height: 24px;
    margin: 0;
}
.innovation-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}
.innovation-slider {
    position: absolute;
    cursor: pointer;
    top: 0; left: 0; right: 0; bottom: 0;
    background-color: #ccc;
    border-radius: 24px;
    transition: 0.3s;
}
.innovation-slider:before {
    content: "";
    position: absolute;
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    border-radius: 50%;
    transition: 0.3s;
}
.innovation-switch input:checked + .innovation-slider {
    background-color: #28a745;
}
.innovation-switch input:checked + .innovation-slider:before {
    transform: translateX(22px);
}
.status-container-center {
    background: #f8f9fa;
    border: 2px solid #007bff;
    border-radius: 8px;
    padding: 20px;
    margin: 15px auto;
    max-width: 700px;
}

.formula-info-header {
    margin-bottom: 20px;
    padding: 20px;
    background: #f9f9f9;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.formula-info-header h4 {
    margin-bottom: 15px;
    color: #495057;
}

.status-progress {
    display: flex;
    justify-content: space-between;
    margin-bottom: 15px;
    position: relative;
}

.status-progress::before {
    content: '';
    position: absolute;
    top: 15px;
    left: 60px;
    right: 60px;
    height: 2px;
    background: #dee2e6;
    z-index: 1;
}

.status-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    z-index: 2;
    background: #f8f9fa;
    padding: 0 10px;
    font-size: 12px;
    font-weight: 600;
    min-width: 120px;
}

.status-step.active {
    color: #007bff;
}

.status-step.completed {
    color: #28a745;
}

.status-step .badge {
    margin-bottom: 5px;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}

.status-button-container {
    margin-top: 8px;
    min-height: 25px;
}

.status-update-btn, .status-change-btn {
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 3px;
}

.status-update-btn:hover, .status-change-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.swal2-popup.swal2-success-bg {
    background-color: #d4edda !important;
    border: 1px solid #c3e6cb !important;
}

.swal2-popup.swal2-success-bg .swal2-title {
    color: #155724 !important;
}

.swal2-popup.swal2-success-bg .swal2-content {
    color: #155724 !important;
}

.select2-container {
    width: 100% !important;
}

.select2-container--default .select2-selection--single {
    height: 34px !important;
    border: 1px solid #ddd !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}

.halal-logo-icon {
    height: 22px;
    width: auto;
    margin-left: 4px;
    vertical-align: middle;
    display: inline-block;
}

#loading-indicator {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
    min-width: 250px;
    background: #17a2b8;
    border: none;
    color: white;
    border-radius: 5px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.panel-edit-mode {
    border: 3px solid #28a745 !important;
    box-shadow: 0 0 20px rgba(40, 167, 69, 0.3) !important;
    transition: all 0.3s ease;
}

.panel-edit-mode .panel-heading {
    background-color: #28a745 !important;
    border-color: #28a745 !important;
    color: white !important;
}

.panel-edit-mode .panel-body {
    background-color: #f1f9f4 !important;
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });

    $('.select2-ingredient').select2({
        width: '100%',
        minimumInputLength: 0,
        ajax: {
            url: '{{ route("formulas.search-ingredients") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    search: params.term,
                    page: params.page || 1
                };
            },
            processResults: function(data) {
                return {
                    results: data.results,
                    pagination: {
                        more: data.pagination.more
                    }
                };
            },
            cache: true
        },
        templateResult: function(data) {
            if (!data.id) return data.text;
            const $result = $('<span>' + data.text + '</span>');
            if (data.type_stock === 'sample') {
                $result.append(' <span class="badge badge-warning" style="background-color: #ffc107; color: #000; font-size: 10px; padding: 2px 5px; margin-left: 4px;">Sample</span>');
            } else {
                $result.append(' <span class="badge badge-primary" style="background-color: #007bff; color: #fff; font-size: 10px; padding: 2px 5px; margin-left: 4px;">Gudang</span>');
            }
            if (data.status === 'Depleted') {
                $result.append(' <span class="badge badge-warning" style="background-color: #e67e22; color: #fff; font-size: 10px; padding: 2px 5px; margin-left: 4px;">Habis</span>');
            } else if (data.status === 'Discontinued') {
                $result.append(' <span class="badge badge-danger" style="background-color: #e74c3c; color: #fff; font-size: 10px; padding: 2px 5px; margin-left: 4px;">Tidak Dipakai</span>');
            }
            if (data.is_halal) {
                $result.append(' <img src="{{ asset('assets/halal_indonesia.svg') }}" class="halal-logo-icon" alt="Halal" title="Halal">');
            }
            return $result;
        },
        templateSelection: function(data) {
            if (!data.id) return data.text;
            const typeStock = data.type_stock || (data.element && $(data.element).data('type-stock'));
            const status = data.status || (data.element && $(data.element).data('status'));
            const isHalal = data.is_halal || (data.element && $(data.element).data('is-halal'));
            const $result = $('<span>' + data.text + '</span>');
            if (typeStock === 'sample') {
                $result.append(' <span class="badge badge-warning" style="background-color: #ffc107; color: #000; font-size: 9px; padding: 1px 4px; margin-left: 4px;">Sample</span>');
            } else if (typeStock === 'gudang') {
                $result.append(' <span class="badge badge-primary" style="background-color: #007bff; color: #fff; font-size: 9px; padding: 1px 4px; margin-left: 4px;">Gudang</span>');
            }
            if (status === 'Depleted') {
                $result.append(' <span class="badge badge-warning" style="background-color: #e67e22; color: #fff; font-size: 9px; padding: 1px 4px; margin-left: 4px;">Habis</span>');
            } else if (status === 'Discontinued') {
                $result.append(' <span class="badge badge-danger" style="background-color: #e74c3c; color: #fff; font-size: 9px; padding: 1px 4px; margin-left: 4px;">Tidak Dipakai</span>');
            }
            if (isHalal) {
                $result.append(' <img src="{{ asset('assets/halal_indonesia.svg') }}" class="halal-logo-icon" alt="Halal" title="Halal">');
            }
            return $result;
        }
    });

    const sampleIngredientIds = @json($sampleIngredientIds);
    const ingredientStatuses = @json($ingredientStatuses);
    function getIngredientStatus(id) {
        return ingredientStatuses[id] || null;
    }
    let saveTimeout;
    let ingredientCounter = {{ $formula->details->count() }};
    let isAutoSaving = false;
    let pendingChanges = {};
    let editingDetailId = null;
    
    function formatNumber(val, decimals = 4) {
        if (val === null || val === undefined || isNaN(val)) return '0';
        return new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: decimals
        }).format(val);
    }

    function calculateTotalQuantity() {
        let total = 0;
        $('#ingredients-tbody tr').each(function() {
            const quantityText = $(this).find('td:nth-child(8)').text();
            // Parse Indonesian format: remove dots (thousands), replace comma with dot (decimal)
            const quantity = parseFloat(quantityText.replace(/\./g, '').replace(',', '.'));
            if (!isNaN(quantity)) {
                total += quantity;
            }
        });
        return total;
    }
    
    function showSaveIndicator() {
        if (!isAutoSaving) {
            isAutoSaving = true;
            $('#loading-indicator').show();
        }
    }
    
    function hideSaveIndicator() {
        isAutoSaving = false;
        $('#loading-indicator').hide();
    }
    
    function autoSave(field, value) {
        if (value === undefined || value === null || value === '') {
            return;
        }
        
        clearTimeout(saveTimeout);
        pendingChanges[field] = value;
        
        saveTimeout = setTimeout(function() {
            $('#loading-indicator').show();
            
            const formData = {
                [field]: value,
                _token: '{{ csrf_token() }}',
                _method: 'PUT'
            };

            $.ajax({
                url: "{{ route('formulas.update', $formula->id) }}",
                method: 'POST',
                data: formData,
                dataType: 'json',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(response) {
                    $('#loading-indicator').hide();
                    delete pendingChanges[field];
                    console.log('Auto-save success:', field, value);

                    if (response.no_request !== undefined && response.no_request !== null) {
                        $('#request-no-info').val(response.no_request);
                    }
                    if (field === 'is_customer_request_price' || field === 'for_marketing') {
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'No Request: ' + (response.no_request || '-'), showConfirmButton: false, timer: 2500 });
                    }

                    if (field === 'trial_no' && response.formula_no) {
                        $('#formula-no-header strong').text(response.formula_no);
                        $('.panel-title').each(function() {
                            var t = $(this).text();
                            if (t.indexOf('{{ $formula->formula_no }}') !== -1) {
                                $(this).text(t.replace('{{ $formula->formula_no }}', response.formula_no));
                            }
                        });
                    }

                    if (field === 'netto') {
                        var newNetto = parseFloat(value);
                        if (!isNaN(newNetto) && newNetto > 0) {
                            var totalQty = 0;
                            $('#ingredients-tbody tr').each(function() {
                                var pctText = $(this).find('td:nth-child(7)').text();
                                var pct = parseFloat(pctText.replace('%', '').replace(',', '.')) || 0;
                                var qty = (pct / 100) * newNetto;
                                totalQty += qty;
                                $(this).find('td:nth-child(8)').text(formatNumber(qty) + ' {{ $formula->unit }}');
                            });
                            $('#total-quantity').text(formatNumber(totalQty) + ' / ' + formatNumber(newNetto) + ' {{ $formula->unit }}');
                        }
                    }
                },
                error: function(xhr, status, error) {
                    $('#loading-indicator').hide();
                    console.log('Auto-save error:', xhr.status, xhr.responseText);
                    
                    if (xhr.status === 422 && (field === 'for_marketing' || field === 'is_customer_request_price')) {
                        const message = xhr.responseJSON && xhr.responseJSON.errors ? Object.values(xhr.responseJSON.errors)[0][0] : 'Data tidak valid.';
                        Swal.fire('Data belum lengkap', message, 'warning');
                        if (field === 'for_marketing') { $('#for-marketing-check').prop('checked', false); }
                    }

                    if (xhr.status !== 422) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Terjadi kesalahan saat menyimpan. Silakan refresh halaman, data Anda aman.',
                            confirmButtonText: 'OK'
                        });
                    }
                }
            });
        }, 1000);
    }

    $('#is-innovation-toggle').on('change', function() {
        const checked = this.checked;
        $('#innovation-label-yes').toggleClass('active', checked);
        $('#innovation-label-no').toggleClass('active', !checked);
        autoSave('is_innovation', checked ? 1 : 0);

        if (checked) {
            if ($('.innovation-badge').length === 0) {
                $('.innovation-switch-wrap').append('<span class="label label-success innovation-badge" style="font-size: 13px; padding: 6px 10px;"><i class="fa fa-lightbulb-o"></i> Produk Inovasi</span>');
            }
        } else {
            $('.innovation-badge').remove();
        }
    });

    // Customer Request Price / Untuk Marketing: disimpan otomatis, nomor request mengikuti aturan penomoran.
    $('#crp-toggle').on('change', function() {
        const checked = this.checked;
        $('#crp-label-yes').toggleClass('active', checked);
        $('#crp-label-no').toggleClass('active', !checked);
        $('#for-marketing-wrap').toggle(checked);
        if (!checked) { $('#for-marketing-check').prop('checked', false); }
        autoSave('is_customer_request_price', checked ? 1 : 0);
    });
    $('#for-marketing-check').on('change', function() {
        autoSave('for_marketing', this.checked ? 1 : 0);
    });

    $('.auto-save').on('input change', function() {
        const field = $(this).data('field');
        let value = $(this).val();
        
        if (field === 'netto') {
            // Sanitize for backend: remove dots, replace comma with dot
            value = value.replace(/\./g, '').replace(',', '.');
            
            // Also update total quantity display in footer immediately for UX
            const totalQty = calculateTotalQuantity();
            $('#total-quantity').text(formatNumber(totalQty) + ' / ' + formatNumber(parseFloat(value)) + ' {{ $formula->unit }}');
        }
        
        if (field && value !== undefined && value !== '') {
            autoSave(field, value);
        }
    });

    $('.select2').on('change', function() {
        const field = $(this).data('field');
        const value = $(this).val();
        if (field && value !== undefined && value !== '') {
            autoSave(field, value);
        }
    });

    $('select[name="ingredient_master_id"]').on('change', function() {
        const raw = $(this).val();
        const supplierSelect = $('select[name="supplier_id"]');

        supplierSelect.empty().append('<option value="">Pilih Supplier</option>');

        if (!raw) return;

        const parts = raw.split('|');
        const ingredientId = parts[0];
        const selectedStock = parts[1] || 'gudang';

        if (ingredientId) {
            $.ajax({
                url: "{{ route('formula-details.suppliers', ':id') }}".replace(':id', ingredientId),
                method: 'GET',
                success: function(suppliers) {
                    let preferredSupplierId = null;
                    let sampleSupplierId = null;
                    suppliers.forEach(function(supplier) {
                        const fullName = supplier.full_name || supplier.supplier_name;
                        const stockLabel = supplier.type_stock === 'sample' ? 'Sample' : 'Gudang';
                        const option = new Option(fullName + ' (' + stockLabel + ')', supplier.id, false, false);
                        option.setAttribute('data-type-stock', supplier.type_stock || '');
                        option.setAttribute('data-status', supplier.status || '');
                        supplierSelect.append(option);
                        if (supplier.type_stock === 'sample' && sampleSupplierId === null) {
                            sampleSupplierId = supplier.id;
                        }
                        if (supplier.type_stock !== 'sample' && preferredSupplierId === null) {
                            preferredSupplierId = supplier.id;
                        }
                    });
                    supplierSelect.select2();
                    const target = selectedStock === 'sample'
                        ? (sampleSupplierId || preferredSupplierId)
                        : (preferredSupplierId || sampleSupplierId);
                    if (target) {
                        supplierSelect.val(target).trigger('change');
                    }
                }
            });
        }
    });

    $('#add-ingredient-form').on('submit', function(e) {
        e.preventDefault();
        
        let percentage = $('input[name="percentage"]').val();
        if (percentage) {
            percentage = percentage.replace(',', '.');
        }
        
        const isEdit = editingDetailId !== null;
        const url = isEdit
            ? "{{ route('formula-details.update', 0) }}".replace('/0', '/' + editingDetailId)
            : "{{ route('formula-details.store') }}";
        
        const formData = {
            formula_id: {{ $formula->id }},
            phase: $('select[name="phase"]').val(),
            ingredient_master_id: ($('select[name="ingredient_master_id"]').val() || '').split('|')[0],
            supplier_id: $('select[name="supplier_id"]').val(),
            function_id: $('select[name="function_id"]').val(),
            percentage: percentage,
            note_change: $('input[name="note_change"]').val(),
            _token: '{{ csrf_token() }}'
        };
        if (isEdit) {
            formData._method = 'PUT';
        }

        Swal.fire({
            position: 'bottom-end',
            icon: 'info',
            title: isEdit ? 'Memperbarui bahan...' : 'Menambahkan bahan...',
            showConfirmButton: false,
            toast: true,
            timer: 500
        });

        const $btn = $('#btn-submit-ingredient');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            success: function(response) {
                $('#no-ingredients-row').remove();
                
                const ingStatus = getIngredientStatus(response.detail.ingredient_master_id);
                let statusBadge = '';
                if (ingStatus === 'Depleted') statusBadge = '<span class="badge badge-warning" style="background-color: #e67e22; color: #fff;">Habis</span>';
                else if (ingStatus === 'Discontinued') statusBadge = '<span class="badge badge-danger" style="background-color: #e74c3c; color: #fff;">Tidak Dipakai</span>';
                const detailStock = response.detail.type_stock || 'gudang';
                const stockBadge = detailStock === 'sample'
                    ? '<span class="badge badge-warning" style="background-color: #ffc107; color: #000;">Sample</span>'
                    : '';
                const halalBadge = response.detail.is_halal
                    ? '<img src="{{ asset('assets/halal_indonesia.svg') }}" class="halal-logo-icon" alt="Halal" title="Halal">'
                    : '';

                const newRow = `
                    <tr id="ingredient-row-${response.detail.id}">
                        <td><input type="checkbox" class="check-item" value="${response.detail.id}"></td>
                        <td>${isEdit ? $(`#ingredient-row-${editingDetailId}`).find('td:nth-child(2)').text() : ++ingredientCounter}</td>
                        <td><span class="badge badge-info">${response.detail.phase}</span></td>
                        <td>${response.detail.ingredient_master?.name || '-'} ${stockBadge} ${halalBadge} ${statusBadge}</td>
                        <td>${response.detail.supplier ? (response.detail.supplier.full_name || response.detail.supplier.supplier_name) : '-'}</td>
                        <td>${response.detail.function?.function_name || '-'}</td>
                        <td class="text-right">${formatNumber(response.detail.percentage)}%</td>
                        <td class="text-right">${formatNumber(response.detail.quantity_weighted)} {{ $formula->unit }}</td>
                        <td>${response.detail.note_change || '-'}</td>
                        <td>
                            <button type="button" class="btn btn-primary btn-xs edit-ingredient" 
                                data-id="${response.detail.id}"
                                data-phase="${response.detail.phase}"
                                data-ingredient="${response.detail.ingredient_master_id}"
                                data-ingredient-name="${response.detail.ingredient_master?.name || ''}"
                                data-ingredient-stock="${response.detail.type_stock || 'gudang'}"
                                data-ingredient-sample="${detailStock === 'sample' ? '1' : '0'}"
                                data-ingredient-halal="${response.detail.is_halal ? '1' : '0'}"
                                data-ingredient-status="${ingStatus || ''}"
                                data-supplier="${response.detail.supplier_id}"
                                data-function="${response.detail.function_id}"
                                data-percentage="${formatNumber(response.detail.percentage)}"
                                data-note="${response.detail.note_change || ''}">
                                <i class="fa fa-edit"></i>
                            </button>
                            <button type="button" class="btn btn-danger btn-xs delete-ingredient" data-id="${response.detail.id}">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
                
                if (isEdit) {
                    $(`#ingredient-row-${editingDetailId}`).replaceWith(newRow);
                } else {
                    $('#ingredients-tbody').append(newRow);
                }
                
                const totalQty = calculateTotalQuantity();
                
                if ($('#ingredients-footer').length === 0) {
                    $('#ingredients-table').append(`
                        <tfoot id="ingredients-footer">
                            <tr class="bg-light">
                                <th colspan="6">Total</th>
                                <th class="text-right" id="total-percentage">${formatNumber(response.total_percentage)}%</th>
                                <th class="text-right" id="total-quantity">
                                    ${formatNumber(totalQty)} / ${formatNumber(response.netto)} {{ $formula->unit }}
                                </th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                    `);
                } else {
                    $('#total-percentage').text(formatNumber(response.total_percentage) + '%');
                    $('#total-quantity').text(formatNumber(totalQty) + ' / ' + formatNumber(response.netto) + ' {{ $formula->unit }}');
                }
                
                $('#total-percentage-header').val(formatNumber(response.total_percentage) + '%');
                
                editingDetailId = null;
                $('#add-ingredient-form')[0].reset();
                $('.select2').val(null).trigger('change');
                
                const formPanel = $('#add-ingredient-form').closest('.panel');
                formPanel.removeClass('panel-edit-mode');
                formPanel.find('.panel-heading').html('<h4 class="panel-title"><i class="fa fa-plus"></i> Tambah Bahan Baku</h4>');
                
                Swal.fire({
                    position: 'bottom-end',
                    icon: 'success',
                    title: isEdit ? 'Bahan berhasil diperbarui' : 'Bahan berhasil ditambahkan',
                    showConfirmButton: false,
                    toast: true,
                    timer: 2000
                });
                $btn.prop('disabled', false).html('<i class="fa fa-plus"></i>');
            },
            error: function(xhr) {
                $btn.prop('disabled', false).html('<i class="fa fa-plus"></i>');
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: xhr.responseJSON?.message || 'Gagal memproses bahan',
                    confirmButtonText: 'OK'
                });
            }
        });
    });

    $('.status-change-btn').on('click', function() {
        const fromStatus = $(this).data('from');
        const toStatus = $(this).data('to');
        
        let confirmText = '';
        let confirmColor = '#28a745';
        
        if (fromStatus === 'draft' && toStatus === 'checking') {
            confirmText = 'Apakah Anda yakin ingin mengubah status dari Draft ke Checking?';
        } else if (fromStatus === 'checking' && toStatus === 'release') {
            confirmText = 'Apakah Anda yakin ingin merelease formula ini? Formula yang sudah release tidak dapat diubah lagi.';
            confirmColor = '#dc3545';
        } else if (fromStatus === 'checking' && toStatus === 'draft') {
            confirmText = 'Apakah Anda yakin ingin mengembalikan status dari Checking ke Draft?';
            confirmColor = '#ffc107';
        }
        
        Swal.fire({
            title: 'Konfirmasi Perubahan Status',
            text: confirmText,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: confirmColor,
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Ubah Status',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#loading-indicator').show();
                
                const formData = {
                    status: toStatus,
                    _token: '{{ csrf_token() }}',
                    _method: 'PUT'
                };

                $.ajax({
                    url: "{{ route('formulas.update', $formula->id) }}",
                    method: 'POST',
                    data: formData,
                    dataType: 'json',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    success: function(response) {
                        $('#loading-indicator').hide();
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Berhasil Diubah!',
                            text: `Status berhasil diubah ke ${toStatus.charAt(0).toUpperCase() + toStatus.slice(1)}`,
                            confirmButtonText: 'OK',
                            timer: 2000,
                            timerProgressBar: true,
                            background: '#d4edda',
                            color: '#155724'
                        }).then(() => {
                            if (response.redirect_url) {
                                window.location.href = response.redirect_url;
                            } else {
                                window.location.reload();
                            }
                        });
                    },
                    error: function(xhr, status, error) {
                        $('#loading-indicator').hide();
                        console.log('Status change error:', xhr.status, xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: xhr.responseJSON?.message || 'Terjadi kesalahan saat mengubah status.',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            }
        });
    });

    $(document).on('click', '.delete-ingredient', function() {
        const id = $(this).data('id');
        const checkUrl = "{{ route('formula-details.check-booking', ':id') }}".replace(':id', id);

        $.get(checkUrl, function(data) {
            if (data.blocked) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Tidak Dapat Dihapus',
                    text: data.message,
                    confirmButtonText: 'OK'
                });
                return;
            }

            Swal.fire({
                title: 'Hapus Bahan?',
                text: 'Bahan akan dihapus dari komposisi formula.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('formula-details.destroy', ':id') }}".replace(':id', id),
                        method: 'DELETE',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function(response) {
                            $(`#ingredient-row-${id}`).remove();
                            
                            if ($('#ingredients-tbody tr').length === 0) {
                                $('#ingredients-tbody').append(`
                                    <tr id="no-ingredients-row">
                                        <td colspan="10" class="text-center text-muted">Belum ada komposisi bahan</td>
                                    </tr>
                                `);
                                $('#ingredients-footer').remove();
                            } else {
                                const totalQty = calculateTotalQuantity();
                                $('#total-percentage').text(formatNumber(response.total_percentage) + '%');
                                $('#total-quantity').text(formatNumber(totalQty) + ' / ' + formatNumber(response.netto) + ' {{ $formula->unit }}');
                                
                                // Update total percentage in header
                                $('#total-percentage-header').val(formatNumber(response.total_percentage) + '%');

                                $('#ingredients-tbody tr').each(function(index) {
                                    $(this).find('td:nth-child(2)').text(index + 1);
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Warning!',
                                text: xhr.responseJSON?.error || xhr.responseJSON?.message || 'Gagal menghapus bahan',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                }
            });
        });
    });

    function populateEditForm(data) {
        editingDetailId = data.id;

        const formPanel = $('#add-ingredient-form').closest('.panel');
        formPanel.addClass('panel-edit-mode');
        formPanel.find('.panel-heading').html('<h4 class="panel-title"><i class="fa fa-edit"></i> Edit Bahan Baku</h4>');

        $('html, body').animate({ scrollTop: formPanel.offset().top - 100 }, 500);

        $('select[name="phase"]').val(data.phase).trigger('change');

        const ingredientSelect = $('select[name="ingredient_master_id"]');
        if (data.ingredient && data.ingredientName) {
            const ingredientStock = data.ingredientStock || 'gudang';
            const variantValue = data.ingredient + '|' + ingredientStock;
            const option = new Option(data.ingredientName, variantValue, true, true);
            option.setAttribute('data-type-stock', ingredientStock);
            option.setAttribute('data-is-sample', data.ingredientSample);
            option.setAttribute('data-is-halal', data.ingredientHalal);
            option.setAttribute('data-status', data.ingredientStatus || '');
            ingredientSelect.append(option).trigger('change');
        } else {
            ingredientSelect.val(data.ingredient).trigger('change');
        }

        $('select[name="function_id"]').val(data.function).trigger('change');
        $('input[name="percentage"]').val(data.percentage);
        $('input[name="note_change"]').val(data.note);

        if (data.ingredient) {
            $(document).ajaxComplete(function(event, xhr, settings) {
                if (settings.url.includes('formula-details/suppliers/')) {
                    $('select[name="supplier_id"]').val(data.supplier).trigger('change');
                    $(document).off('ajaxComplete');
                }
            });
        }

        Swal.fire({
            position: 'top-end',
            icon: 'info',
            title: 'Mode Edit — ubah data lalu klik Simpan',
            showConfirmButton: false,
            toast: true,
            timer: 2000
        });
    }

    $(document).on('click', '.edit-ingredient', function() {
        const btn = $(this);
        const data = btn.data();
        const checkUrl = "{{ route('formula-details.check-booking', ':id') }}".replace(':id', data.id);

        $.get(checkUrl, function(checkData) {
            if (checkData.blocked) {
                Swal.fire({
                    title: 'Bahan Memiliki Booking Aktif',
                    html: checkData.message + '<br><br>Apakah Anda yakin ingin mengubahnya?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Ya, Tetap Edit',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        populateEditForm(data);
                    }
                });
                return;
            }

            populateEditForm(data);
        });
    });

});
</script>

<script>
// ── Import Formula Feature ────────────────────────────────────────────────
$(document).ready(function() {
    let selectedFormulaData = null;
    
    // Initialize Select2 for formula search
    $('#import-formula-select').select2({
        dropdownParent: $('#importFormulaModal'),
        placeholder: 'Ketik untuk mencari formula...',
        minimumInputLength: 0,
        ajax: {
            url: '{{ route("purchase-orders-in.search-formulas") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    q: params.term,
                    page: params.page || 1
                };
            },
            processResults: function(data) {
                return {
                    results: data.results,
                    pagination: {
                        more: data.pagination.more
                    }
                };
            },
            cache: true
        }
    });
    
    // When formula is selected, load its details
    $('#import-formula-select').on('select2:select', function(e) {
        const formulaId = e.params.data.id;
        
        // Load formula details
        $.get('{{ url("portal/formulas") }}/' + formulaId + '/details', function(response) {
            selectedFormulaData = response;
            displayFormulaPreview(response);
            $('#btn-import-formula').prop('disabled', false);
        }).fail(function() {
            Swal.fire('Error', 'Gagal memuat detail formula', 'error');
        });
    });
    
    // Display formula preview
    function displayFormulaPreview(formula) {
        const tbody = $('#formula-preview-tbody');
        tbody.empty();
        
        let totalPercentage = 0;
        
        if (formula.details && formula.details.length > 0) {
            formula.details.forEach(function(detail, index) {
                const percentage = parseFloat(detail.percentage) || 0;
                totalPercentage += percentage;
                
                tbody.append(`
                    <tr>
                        <td class="text-center">${index + 1}</td>
                        <td class="text-center"><span class="badge badge-info">${detail.phase || '-'}</span></td>
                        <td>${detail.ingredient_master?.name || '-'}</td>
                        <td><small>${detail.supplier?.full_name || '-'}</small></td>
                        <td><small>${detail.function?.function_name || '-'}</small></td>
                        <td class="text-right"><strong>${formatNumber(percentage)}%</strong></td>
                        <td><small class="text-muted">${detail.note_change || '-'}</small></td>
                    </tr>
                `);
            });
            
            // Add summary info
            tbody.append(`
                <tr class="info">
                    <td colspan="7" class="text-center">
                        <strong><i class="fa fa-info-circle"></i> Total ${formula.details.length} bahan akan diimport</strong>
                    </td>
                </tr>
            `);
        } else {
            tbody.append('<tr><td colspan="7" class="text-center text-muted">Tidak ada komposisi</td></tr>');
        }
        
        $('#preview-total-percentage').text(formatNumber(totalPercentage) + '%');
        $('#formula-preview').slideDown();
    }
    
    // Import formula composition
    $('#btn-import-formula').on('click', function() {
        if (!selectedFormulaData || !selectedFormulaData.details || selectedFormulaData.details.length === 0) {
            Swal.fire('Peringatan', 'Formula yang dipilih tidak memiliki komposisi', 'warning');
            return;
        }
        
        Swal.fire({
            title: 'Import Komposisi?',
            html: `Anda akan mengimport <strong>${selectedFormulaData.details.length} bahan</strong> dari formula <strong>${selectedFormulaData.formula_no}</strong>.<br><br>Semua komposisi existing akan <strong>direplace</strong> dengan komposisi dari formula ini.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Import',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                importFormulaComposition();
            }
        });
    });
    
    function importFormulaComposition() {
        const formulaId = {{ $formula->id }};
        const sourceFormulaId = selectedFormulaData.id;
        
        $.ajax({
            url: '{{ url("portal/formulas") }}/' + formulaId + '/import-composition',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                source_formula_id: sourceFormulaId
            },
            success: function(response) {
                Swal.fire({
                    title: 'Berhasil!',
                    text: response.message || 'Komposisi berhasil diimport',
                    icon: 'success'
                }).then(function() {
                    location.reload();
                });
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || 'Gagal mengimport komposisi';
                Swal.fire('Error', message, 'error');
            }
        });
    }
    
    // Reset modal when closed
    $('#importFormulaModal').on('hidden.bs.modal', function() {
        $('#import-formula-select').val(null).trigger('change');
        $('#formula-preview').hide();
        $('#btn-import-formula').prop('disabled', true);
        selectedFormulaData = null;
    });
    
    function formatNumber(num) {
        return parseFloat(num).toFixed(4).replace(/\.?0+$/, '').replace('.', ',');
    }

    // Checkbox select all
    $('#check-all').on('change', function() {
        $('.check-item').prop('checked', $(this).is(':checked'));
        updateDeleteButton();
    });

    $(document).on('change', '.check-item', function() {
        updateDeleteButton();
    });

    function updateDeleteButton() {
        const selected = $('.check-item:checked').length;
        $('#selected-count').text(selected);
        $('#btn-delete-selected').prop('disabled', selected === 0);
    }

    // Batch delete
    $('#btn-delete-selected').on('click', function() {
        const ids = $('.check-item:checked').map(function() {
            return $(this).val();
        }).get();

        if (ids.length === 0) return;

        Swal.fire({
            title: 'Hapus ' + ids.length + ' Bahan?',
            text: 'Bahan yang dipilih akan dihapus dari komposisi formula.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus Semua!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("formula-details.batch-destroy") }}',
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}',
                        ids: ids
                    },
                    success: function(response) {
                        ids.forEach(function(id) {
                            $(`#ingredient-row-${id}`).remove();
                        });

                        if ($('#ingredients-tbody tr').length === 0) {
                            $('#ingredients-tbody').append(`
                                <tr id="no-ingredients-row">
                                    <td colspan="10" class="text-center text-muted">Belum ada komposisi bahan</td>
                                </tr>
                            `);
                            $('#ingredients-footer').remove();
                        } else {
                            const totalQty = calculateTotalQuantity();
                            $('#total-percentage').text(formatNumber(response.total_percentage) + '%');
                            $('#total-quantity').text(formatNumber(totalQty) + ' / ' + formatNumber(response.netto) + ' {{ $formula->unit }}');
                            $('#total-percentage-header').val(formatNumber(response.total_percentage) + '%');

                            $('#ingredients-tbody tr').each(function(index) {
                                $(this).find('td:nth-child(2)').text(index + 1);
                            });
                        }

                        $('#check-all').prop('checked', false);
                        updateDeleteButton();

                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            confirmButtonText: 'OK'
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Warning!',
                            text: xhr.responseJSON?.error || xhr.responseJSON?.message || 'Gagal menghapus bahan',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            }
        });
    });
});
</script>

@endpush