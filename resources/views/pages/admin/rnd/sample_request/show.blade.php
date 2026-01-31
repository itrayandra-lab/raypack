@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Status Alert -->
        @if($sampleRequest->status === 'new')
            <div class="alert alert-info alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-info-circle"></i> Status: Baru</h4>
                <p>Sample Request masih dalam status baru. Sebagai R&D, Anda bisa mengedit atau langsung melakukan review.</p>
            </div>
        @elseif($sampleRequest->status === 'pending')
            <div class="alert alert-warning alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-clock-o"></i> Status: Menunggu Review</h4>
                <p><strong>Perlu Review!</strong> Sample Request ini menunggu review dari tim R&D. Silakan lakukan review dan berikan keputusan.</p>
            </div>
        @elseif($sampleRequest->status === 'release')
            <div class="alert alert-success alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-check-circle"></i> Status: Disetujui</h4>
                <p>Sample Request telah disetujui dan akan dilanjutkan ke tahap produksi.</p>
            </div>
        @elseif($sampleRequest->status === 'reject')
            <div class="alert alert-danger alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-times-circle"></i> Status: Ditolak</h4>
                <p>Sample Request telah ditolak dengan alasan yang tercantum dalam catatan R&D.</p>
            </div>
        @endif
        
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $sampleRequest->no_request }}</h3>
            </div>
            <div class="panel-body">
                <!-- Action Buttons -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="pull-right">
                            @if(Auth::user()->hasRole('admin') || $sampleRequest->created_by == Auth::user()->id)
                                <a href="{{ route('rnd.sample-requests.edit', $sampleRequest->id) }}" class="btn btn-warning btn-sm">
                                    <i class="fa fa-edit"></i> Edit Request
                                </a>
                            @endif
                            <a href="{{ route('rnd.sample-requests.index') }}" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                        <div class="clearfix"></div>
                        <hr>
                    </div>
                </div>

                <!-- Main Content Layout -->
                <div class="row">
                    <!-- Left Column - Request Details -->
                    <div class="col-md-8">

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
                                <td width="40%"><strong>No. Request</strong></td>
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
                                <td width="40%"><strong>Kategori</strong></td>
                                <td>{{ $sampleRequest->category->category_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Target Price</strong></td>
                                <td>{{ $sampleRequest->target_price ? 'Rp ' . number_format($sampleRequest->target_price, 0, ',', '.') : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Distribution Channel</strong></td>
                                <td>{{ $sampleRequest->distribution_channel }}</td>
                            </tr>
                            <tr>
                                <td><strong>Launching Schedule</strong></td>
                                <td>{{ $sampleRequest->launching_schedule ? $sampleRequest->launching_schedule->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Status</strong></td>
                                <td>
                                    @php
                                        $statusLabels = [
                                            'new' => 'Baru',
                                            'pending' => 'Menunggu Review',
                                            'release' => 'Disetujui',
                                            'reject' => 'Ditolak',
                                            'cancel' => 'Dibatalkan'
                                        ];
                                        $statusColors = [
                                            'new' => 'badge-info',
                                            'pending' => 'badge-warning',
                                            'release' => 'badge-success',
                                            'reject' => 'badge-danger',
                                            'cancel' => 'badge-secondary'
                                        ];
                                    @endphp
                                    <span class="badge {{ $statusColors[$sampleRequest->status] ?? 'badge-secondary' }}">
                                        {{ $statusLabels[$sampleRequest->status] ?? $sampleRequest->status }}
                                    </span>
                                </td>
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

                <!-- Product Specifications -->
                @if($sampleRequest->skin_type || $sampleRequest->product_application || $sampleRequest->color || $sampleRequest->fragrance || $sampleRequest->formulation)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-flask"></i> Spesifikasi Produk</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            @if($sampleRequest->skin_type)
                            <tr>
                                <td width="40%"><strong>Skin Type</strong></td>
                                <td>{{ $sampleRequest->skin_type }}</td>
                            </tr>
                            @endif
                            @if($sampleRequest->product_application)
                            <tr>
                                <td><strong>Product Application</strong></td>
                                <td>{{ $sampleRequest->product_application }}</td>
                            </tr>
                            @endif
                            @if($sampleRequest->color)
                            <tr>
                                <td><strong>Color</strong></td>
                                <td>{{ $sampleRequest->color }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            @if($sampleRequest->fragrance)
                            <tr>
                                <td width="40%"><strong>Fragrance</strong></td>
                                <td>{{ $sampleRequest->fragrance }}</td>
                            </tr>
                            @endif
                            @if($sampleRequest->formulation)
                            <tr>
                                <td><strong>Formulasi</strong></td>
                                <td>{{ $sampleRequest->formulation }}</td>
                            </tr>
                            @endif
                            @if($sampleRequest->netto_value)
                            <tr>
                                <td><strong>Netto</strong></td>
                                <td>{{ $sampleRequest->netto_value }} {{ $sampleRequest->nettoUom->symbol ?? '' }}</td>
                            </tr>
                            @endif
                        </table>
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

                <!-- Packaging -->
                @if($sampleRequest->primary_packaging_names || $sampleRequest->secondary_packaging_names)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-archive"></i> Kemasan</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        @if($sampleRequest->primary_packaging_names)
                        <div class="form-group">
                            <label><strong>Primary Packaging:</strong></label>
                            <ul class="list-unstyled">
                                @foreach($sampleRequest->primary_packaging_names as $packageName)
                                    <li><i class="fa fa-check-circle text-success"></i> {{ $packageName }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        @if($sampleRequest->secondary_packaging_names)
                        <div class="form-group">
                            <label><strong>Secondary Packaging:</strong></label>
                            <ul class="list-unstyled">
                                @foreach($sampleRequest->secondary_packaging_names as $packageName)
                                    <li><i class="fa fa-check-circle text-success"></i> {{ $packageName }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                <!-- Additional Information -->
                @if($sampleRequest->claim || $sampleRequest->how_to_use)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-file-text"></i> Informasi Tambahan</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    @if($sampleRequest->claim)
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Klaim Produk:</strong></label>
                            <p>{{ $sampleRequest->claim }}</p>
                        </div>
                    </div>
                    @endif
                    @if($sampleRequest->how_to_use)
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Cara Pemakaian:</strong></label>
                            <p>{{ $sampleRequest->how_to_use }}</p>
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                <!-- Notes -->
                @if($sampleRequest->note_marketing || $sampleRequest->note_rnd)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-comments"></i> Catatan</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    @if($sampleRequest->note_marketing)
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Catatan Marketing:</strong></label>
                            <div class="alert alert-info">
                                {{ $sampleRequest->note_marketing }}
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($sampleRequest->note_rnd)
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Feedback dari R&D:</strong></label>
                            <div class="alert {{ $sampleRequest->status === 'release' ? 'alert-success' : 'alert-warning' }}">
                                {{ $sampleRequest->note_rnd }}
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                <!-- Audit Trail -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-history"></i> Riwayat</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>Dibuat Oleh</strong></td>
                                <td>{{ $sampleRequest->creator->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Divisi Pembuat</strong></td>
                                <td>
                                    @if($sampleRequest->creator && $sampleRequest->creator->employee && $sampleRequest->creator->employee->division)
                                        {{ $sampleRequest->creator->employee->division->division_name }}
                                        <span class="badge badge-info">{{ $sampleRequest->creator->employee->division->code_div }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal Dibuat</strong></td>
                                <td>{{ $sampleRequest->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>Diupdate Oleh</strong></td>
                                <td>{{ $sampleRequest->updater->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal Update</strong></td>
                                <td>{{ $sampleRequest->updated_at ? $sampleRequest->updated_at->format('d/m/Y H:i') : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                    </div> <!-- End Left Column -->

                    <!-- Right Column - Review Section -->
                    <div class="col-md-4">
                        @if($sampleRequest->status === 'pending' && Auth::user()->can('edit rnd sample requests'))
                            <div class="panel panel-warning">
                                <div class="panel-heading">
                                    <h4 class="panel-title"><i class="fa fa-check-circle"></i> Review & Keputusan</h4>
                                </div>
                                <div class="panel-body">
                                    <div class="alert alert-warning">
                                        <h5><i class="fa fa-exclamation-triangle"></i> Review Sample Request</h5>
                                        <p><strong>Silakan review Sample Request dari Marketing dan berikan keputusan:</strong></p>
                                        <ul class="mb-0">
                                            <li><strong>Approve (Release)</strong> - Setujui request untuk dilanjutkan ke tahap produksi</li>
                                            <li><strong>Reject</strong> - Tolak request dengan alasan yang jelas</li>
                                            <li><strong>Catatan R&D</strong> - Wajib diisi untuk memberikan feedback kepada Marketing</li>
                                        </ul>
                                    </div>

                                    <form action="{{ route('rnd.sample-requests.process-review', $sampleRequest->id) }}" method="POST">
                                        @csrf
                                        
                                        <div class="form-group">
                                            <label>Keputusan <span class="text-danger">*</span></label>
                                            <select name="status" class="form-control" required>
                                                <option value="">Pilih Keputusan</option>
                                                <option value="release">Approve (Release)</option>
                                                <option value="reject">Reject (Tolak)</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Catatan R&D <span class="text-danger">*</span></label>
                                            <textarea name="note_rnd" class="form-control" rows="8" required 
                                                placeholder="Berikan feedback, alasan approve/reject, atau saran perbaikan untuk Marketing..."></textarea>
                                            <small class="text-muted">Minimal 10 karakter. Catatan ini akan dilihat oleh Marketing.</small>
                                        </div>
                                        
                                        <div class="form-group">
                                            <button type="submit" class="btn btn-primary btn-block">
                                                <i class="fa fa-check"></i> Submit Review
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @else
                            <!-- Status Information Panel -->
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h4 class="panel-title"><i class="fa fa-info-circle"></i> Status Request</h4>
                                </div>
                                <div class="panel-body">
                                    @if($sampleRequest->status === 'new')
                                        <div class="alert alert-info">
                                            <h5><i class="fa fa-info-circle"></i> Status: Baru</h5>
                                            <p>Sample Request masih dalam status baru. Sebagai R&D, Anda bisa mengedit atau langsung melakukan review.</p>
                                        </div>
                                    @elseif($sampleRequest->status === 'release')
                                        <div class="alert alert-success">
                                            <h5><i class="fa fa-check-circle"></i> Status: Disetujui</h5>
                                            <p>Sample Request telah disetujui dan akan dilanjutkan ke tahap produksi.</p>
                                        </div>
                                    @elseif($sampleRequest->status === 'reject')
                                        <div class="alert alert-danger">
                                            <h5><i class="fa fa-times-circle"></i> Status: Ditolak</h5>
                                            <p>Sample Request telah ditolak dengan alasan yang tercantum dalam catatan R&D.</p>
                                        </div>
                                    @elseif($sampleRequest->status === 'cancel')
                                        <div class="alert alert-secondary">
                                            <h5><i class="fa fa-ban"></i> Status: Dibatalkan</h5>
                                            <p>Sample Request telah dibatalkan.</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div> <!-- End Right Column -->

                </div> <!-- End Main Content Layout -->
            </div>
        </div>
    </div>
</div>
@endsection