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
                        <div class="alert alert-info">
                            <div class="row">
                                <div class="col-md-8">
                                    <i class="fa fa-info-circle"></i>
                                    <strong>Status Request:</strong> 
                                    <span class="badge {{ $accRequest->status_color }}">{{ $accRequest->status_label }}</span>
                                </div>
                                <div class="col-md-4 text-right">
                                    <small class="text-muted">Dibuat: {{ $accRequest->created_at->format('d F Y H:i') }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Basic Information -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">Informasi Dasar</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Tanggal Pengajuan</strong></td>
                                        <td width="5%">:</td>
                                        <td>{{ $accRequest->formatted_request_date }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Dibuat Oleh</strong></td>
                                        <td>:</td>
                                        <td>{{ $accRequest->creator->name ?? '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Status ACC</strong></td>
                                        <td width="5%">:</td>
                                        <td><span class="badge {{ $accRequest->status_color }}">{{ $accRequest->status_label }}</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Last Update</strong></td>
                                        <td>:</td>
                                        <td>{{ $accRequest->updated_at->format('d F Y H:i') }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Formula Information -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">Informasi Formula</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Kode Formula</strong></td>
                                        <td width="5%">:</td>
                                        <td><strong class="text-primary">{{ $accRequest->formula->formula_no ?? '-' }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Nama Produk</strong></td>
                                        <td>:</td>
                                        <td>{{ $accRequest->formula->product_name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Tanggal Formula</strong></td>
                                        <td>:</td>
                                        <td>{{ $accRequest->formula->created_at ? $accRequest->formula->created_at->format('d F Y') : '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>No. Request Asal</strong></td>
                                        <td width="5%">:</td>
                                        <td>{{ $accRequest->formula->sampleRequest->no_request ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Customer</strong></td>
                                        <td>:</td>
                                        <td>{{ $accRequest->formula->sampleRequest->customer->nama_customer ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status Formula</strong></td>
                                        <td>:</td>
                                        <td>
                                            @if($accRequest->formula)
                                                @php
                                                    $statusColors = [
                                                        'draft' => 'badge-secondary',
                                                        'pending' => 'badge-warning',
                                                        'approved' => 'badge-success',
                                                        'completed' => 'badge-success',
                                                        'rejected' => 'badge-danger'
                                                    ];
                                                    $statusColor = $statusColors[$accRequest->formula->status] ?? 'badge-secondary';
                                                @endphp
                                                <span class="badge {{ $statusColor }}">{{ ucfirst($accRequest->formula->status) }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BPOM Information -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">Informasi BPOM</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Nama Merek BPOM</strong></td>
                                        <td width="5%">:</td>
                                        <td><strong>{{ $accRequest->bpom_brand_name }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Nama Produk BPOM</strong></td>
                                        <td>:</td>
                                        <td><strong>{{ $accRequest->bpom_product_name }}</strong></td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Netto Produk</strong></td>
                                        <td width="5%">:</td>
                                        <td>
                                            @if($accRequest->nettoDetails && $accRequest->nettoDetails->count() > 0)
                                                @foreach($accRequest->nettoDetails as $netto)
                                                    <span class="badge badge-info">{{ $netto->formatted_netto }}</span>
                                                    @if(!$loop->last) @endif
                                                @endforeach
                                            @else
                                                <span class="text-muted">Belum ada netto</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Jenis Kemasan</strong></td>
                                        <td>:</td>
                                        <td>{{ $accRequest->bpom_packaging_type }}</td>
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
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><strong>File Product Knowledge</strong></label>
                                    <div>
                                        @if($accRequest->product_knowledge_file)
                                            <a href="{{ Storage::url($accRequest->product_knowledge_file) }}" 
                                               class="btn btn-info btn-sm" target="_blank">
                                                <i class="fa fa-file-pdf-o"></i> Lihat File PDF
                                            </a>
                                            <br><small class="text-muted">{{ basename($accRequest->product_knowledge_file) }}</small>
                                        @else
                                            <span class="text-muted">Tidak ada file</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><strong>Catatan Tambahan</strong></label>
                                    <div class="well well-sm">
                                        {{ $accRequest->additional_note ?: 'Tidak ada catatan tambahan' }}
                                    </div>
                                </div>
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
.table-borderless td {
    border: none !important;
    padding: 5px 8px;
}

.panel-body .table {
    margin-bottom: 0;
}

.badge {
    font-size: 11px;
    padding: 4px 8px;
}

.well {
    background-color: #f5f5f5;
    border: 1px solid #e3e3e3;
    border-radius: 4px;
    padding: 10px;
    margin-bottom: 0;
    min-height: 60px;
}

.badge-info {
    background-color: #5bc0de;
    margin-right: 5px;
    margin-bottom: 3px;
    display: inline-block;
}
</style>
@endpush