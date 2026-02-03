@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Sample Request Info -->
        <div class="alert alert-success alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-check-circle"></i> Sample Request: {{ $sampleRequest->no_request }}</h4>
            <p><strong>{{ $sampleRequest->product_name }}</strong> - {{ $sampleRequest->customer->nama_customer ?? '' }}</p>
            <p>Membuat formulasi dari sample request yang sudah disetujui. Data akan otomatis terisi dari sample request.</p>
        </div>
        
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('formulas.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="sample_request_id" value="{{ $sampleRequest->id }}">
                    <input type="hidden" name="customer_id" value="{{ $sampleRequest->customer_id }}">
                    <input type="hidden" name="product_name" value="{{ $sampleRequest->product_name }}">
                    
                    <!-- Sample Request Information (Read Only) -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Sample Request</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <table class="table table-bordered">
                                <tr>
                                    <td width="20%"><strong>No. Sample Request</strong></td>
                                    <td width="30%">{{ $sampleRequest->no_request }}</td>
                                    <td width="20%"><strong>Customer</strong></td>
                                    <td width="30%">{{ $sampleRequest->customer->nama_customer ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Brand</strong></td>
                                    <td>{{ $sampleRequest->brand->brand_name ?? '' }}</td>
                                    <td><strong>Kategori</strong></td>
                                    <td>{{ $sampleRequest->category->category_name ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Nama Produk</strong></td>
                                    <td colspan="3">{{ $sampleRequest->product_name }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Formula Configuration -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-flask"></i> Konfigurasi Formulasi</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>No Percobaan <span class="text-danger">*</span></label>
                                <input type="text" name="trial_no" class="form-control" value="1" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal Formulasi <span class="text-danger">*</span></label>
                                <input type="date" name="trial_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Netto <span class="text-danger">*</span></label>
                                <input type="number" name="netto" class="form-control" step="0.001" min="0.001" 
                                       value="{{ $sampleRequest->netto_value ?? 100 }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="unit" class="form-control select2" required>
                                    <option value="">Pilih Satuan</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->symbol }}" 
                                                {{ ($sampleRequest->nettoUom && $sampleRequest->nettoUom->symbol == $uom->symbol) || $uom->symbol == 'gr' ? 'selected' : '' }}>
                                            {{ $uom->symbol }} - {{ $uom->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Team Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-users"></i> Tim Formulasi</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Sales (Marketing)</label>
                                <select name="sales_id" class="form-control select2">
                                    <option value="">Pilih Sales</option>
                                    @foreach($marketingEmployees as $employee)
                                        <option value="{{ $employee->id }}" 
                                                {{ $sampleRequest->creator && $sampleRequest->creator->employee_id == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Formulator (R&D)</label>
                                <select name="formulator_id" class="form-control select2">
                                    <option value="">Pilih Formulator</option>
                                    @foreach($rndEmployees as $employee)
                                        <option value="{{ $employee->id }}">{{ $employee->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Operator (R&D)</label>
                                <select name="operator_id" class="form-control select2">
                                    <option value="">Pilih Operator</option>
                                    @foreach($rndEmployees as $employee)
                                        <option value="{{ $employee->id }}">{{ $employee->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Additional Information -->
                    @if($sampleRequest->active_ingredients || $sampleRequest->claim || $sampleRequest->note_marketing)
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-file-text"></i> Informasi Tambahan dari Sample Request</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        @if($sampleRequest->active_ingredients)
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Active Ingredients</label>
                                <textarea class="form-control" rows="2" readonly>{{ $sampleRequest->active_ingredients }}</textarea>
                            </div>
                        </div>
                        @endif
                        @if($sampleRequest->claim)
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Klaim Produk</label>
                                <textarea class="form-control" rows="2" readonly>{{ $sampleRequest->claim }}</textarea>
                            </div>
                        </div>
                        @endif
                    </div>
                    
                    @if($sampleRequest->note_marketing)
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan dari Marketing</label>
                                <textarea class="form-control" rows="2" readonly>{{ $sampleRequest->note_marketing }}</textarea>
                            </div>
                        </div>
                    </div>
                    @endif
                    @endif
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan Formulasi</label>
                                <textarea name="notes" class="form-control" rows="3" placeholder="Catatan tambahan untuk formulasi ini..."></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <a href="{{ route('formulas.pending-requests') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-save"></i> Buat Formulasi
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.select2-container--default .select2-selection--single {
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    min-height: 34px !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px !important;
    padding-left: 12px !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}

.select2-container--default.select2-container--focus .select2-selection--single {
    border-color: #66afe9 !important;
    outline: 0 !important;
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075), 0 0 8px rgba(102, 175, 233, .6) !important;
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });
});
</script>
@endpush