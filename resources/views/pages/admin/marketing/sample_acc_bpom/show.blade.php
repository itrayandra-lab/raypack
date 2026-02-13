@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-eye"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <!-- Status Badge -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-info" style="margin-bottom: 15px; padding: 10px 15px;">
                            <div class="row">
                                <div class="col-md-6">
                                    <i class="fa fa-info-circle"></i>
                                    <strong>Status:</strong> 
                                    <span class="badge {{ $accRequest->status_color }}">{{ $accRequest->status_label }}</span>
                                </div>
                                <div class="col-md-6 text-right">
                                    <small class="text-muted">{{ $accRequest->created_at->format('d M Y H:i') }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Information -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">Informasi Request</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-4">
                                <table class="table table-bordered table-condensed">
                                    <tr>
                                        <td width="45%"><strong>Tanggal Pengajuan</strong></td>
                                        <td>: {{ $accRequest->formatted_request_date }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Dibuat Oleh</strong></td>
                                        <td>: {{ $accRequest->creator->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Kode Formula</strong></td>
                                        <td>: <strong class="text-primary">{{ $accRequest->formula->formula_no ?? '-' }}</strong></td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div class="col-md-4">
                                <table class="table table-bordered table-condensed">
                                    <tr>
                                        <td width="45%"><strong>No. Request Asal</strong></td>
                                        <td>: {{ $accRequest->formula->sampleRequest->no_request ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Customer</strong></td>
                                        <td>: {{ $accRequest->formula->sampleRequest->customer->nama_customer ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Nama Produk</strong></td>
                                        <td>: {{ $accRequest->formula->product_name ?? '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div class="col-md-4">
                                <table class="table table-bordered table-condensed">
                                    <tr>
                                        <td width="45%"><strong>Merek BPOM</strong></td>
                                        <td>: {{ $accRequest->bpom_brand_name }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Produk BPOM</strong></td>
                                        <td>: {{ $accRequest->bpom_product_name }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Jenis Kemasan</strong></td>
                                        <td>: {{ $accRequest->bpom_packaging_type }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-12">
                                <table class="table table-bordered table-condensed">
                                    <tr>
                                        <td width="15%"><strong>Netto Produk</strong></td>
                                        <td>
                                            @if($accRequest->nettoDetails && $accRequest->nettoDetails->count() > 0)
                                                @foreach($accRequest->nettoDetails as $netto)
                                                    <span class="badge badge-info">{{ $netto->formatted_netto }}</span>
                                                @endforeach
                                            @else
                                                <span class="text-muted">Belum ada netto</span>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Documents & Notes -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">Dokumen & Catatan</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-12">
                                <table class="table table-bordered table-condensed">
                                    <tr>
                                        <td width="15%"><strong>File Product Knowledge</strong></td>
                                        <td width="35%">
                                            @if($accRequest->product_knowledge_file)
                                                <a href="{{ Storage::url($accRequest->product_knowledge_file) }}" 
                                                   class="btn btn-info btn-xs" target="_blank">
                                                    <i class="fa fa-file-pdf-o"></i> Lihat PDF
                                                </a>
                                            @else
                                                <span class="text-muted">Tidak ada file</span>
                                            @endif
                                        </td>
                                        <td width="15%"><strong>Catatan</strong></td>
                                        <td>{{ $accRequest->additional_note ?: 'Tidak ada catatan' }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="form-group">
                    @if(in_array($accRequest->status_acc, ['pending', 'revision_needed']))
                        <a href="{{ route('marketing.sample-acc-bpom.edit', $accRequest->id) }}" class="btn btn-warning">
                            <i class="fa fa-edit"></i> Edit Request
                        </a>
                    @endif
                    
                    <a href="{{ route('marketing.sample-acc-bpom.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.table-condensed td {
    padding: 6px 10px;
    vertical-align: middle;
}

.table-condensed {
    margin-bottom: 0;
}

.panel-body .table {
    margin-bottom: 0;
}

.badge {
    font-size: 11px;
    padding: 4px 8px;
}

.badge-info {
    background-color: #5bc0de;
    margin-right: 5px;
    margin-bottom: 3px;
    display: inline-block;
}
</style>
@endpush