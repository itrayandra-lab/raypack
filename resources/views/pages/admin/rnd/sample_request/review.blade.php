@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-warning alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-exclamation-triangle"></i> Review Request Sample</h4>
            <p><strong>Silakan review request sample dari Marketing dan berikan keputusan:</strong></p>
            <ul class="mb-0">
                <li><strong>Approve (Release)</strong> - Setujui request untuk dilanjutkan ke tahap produksi</li>
                <li><strong>Reject</strong> - Tolak request dengan alasan yang jelas</li>
                <li><strong>Catatan R&D</strong> - Wajib diisi untuk memberikan feedback kepada Marketing</li>
            </ul>
        </div>
        
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $sampleRequest->no_request }}</h3>
            </div>
            <div class="panel-body">
                <!-- Request Information -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Request</h4>
                        <hr>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td><strong>No. Request</strong></td>
                                <td>{{ $sampleRequest->no_request }}</td>
                            </tr>
                            <tr>
                                <td><strong>Customer</strong></td>
                                <td>{{ $sampleRequest->customer->nama_customer ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Brand</strong></td>
                                <td>{{ $sampleRequest->brand->brand_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Nama Produk</strong></td>
                                <td>{{ $sampleRequest->product_name }}</td>
                            </tr>
                            <tr>
                                <td><strong>Type Request</strong></td>
                                <td>{{ $sampleRequest->type_request }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td><strong>Kategori</strong></td>
                                <td>{{ $sampleRequest->category->category_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Target Price</strong></td>
                                <td>{{ $sampleRequest->target_price ? 'Rp ' . number_format($sampleRequest->target_price, 0, ',', '.') : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Launching Schedule</strong></td>
                                <td>{{ $sampleRequest->launching_schedule ? $sampleRequest->launching_schedule->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Dibuat Oleh</strong></td>
                                <td>{{ $sampleRequest->creator->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Status Saat Ini</strong></td>
                                <td><span class="badge badge-warning">Menunggu Review</span></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Product Details -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-cube"></i> Detail Produk</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Tujuan Produk:</strong></label>
                            <p>{{ $sampleRequest->product_purpose }}</p>
                        </div>
                    </div>
                </div>

                @if($sampleRequest->benchmark)
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Benchmark:</strong></label>
                            <p>{{ $sampleRequest->benchmark }}</p>
                        </div>
                    </div>
                </div>
                @endif

                @if($sampleRequest->active_ingredients)
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Active Ingredients:</strong></label>
                            <p>{{ $sampleRequest->active_ingredients }}</p>
                        </div>
                    </div>
                </div>
                @endif

                @if($sampleRequest->note_marketing)
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Catatan dari Marketing:</strong></label>
                            <div class="alert alert-info">
                                {{ $sampleRequest->note_marketing }}
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Review Form -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-danger"><i class="fa fa-check-circle"></i> Review & Keputusan</h4>
                        <hr>
                    </div>
                </div>

                <form action="{{ route('rnd.sample-requests.process-review', $sampleRequest->id) }}" method="POST">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Keputusan <span class="text-danger">*</span></label>
                                <select name="status" class="form-control" required>
                                    <option value="">Pilih Keputusan</option>
                                    <option value="release">Approve (Release)</option>
                                    <option value="reject">Reject (Tolak)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan R&D <span class="text-danger">*</span></label>
                                <textarea name="note_rnd" class="form-control" rows="5" required 
                                    placeholder="Berikan feedback, alasan approve/reject, atau saran perbaikan untuk Marketing..."></textarea>
                                <small class="text-muted">Minimal 10 karakter. Catatan ini akan dilihat oleh Marketing.</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <a href="{{ route('rnd.sample-requests.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-check"></i> Submit Review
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