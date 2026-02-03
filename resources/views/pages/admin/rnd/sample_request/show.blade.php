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
            <div class="alert alert-warning" style="border-left: 5px solid #f39c12; background: #fff8e1; border-radius: 8px; box-shadow: 0 2px 8px rgba(243, 156, 18, 0.2);" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 style="color: #e67e22; margin-bottom: 10px;">
                    <i class="fa fa-clock-o" style="margin-right: 8px;"></i>
                    Review Diperlukan
                </h4>
                <p style="color: #8b6914; margin: 0;">
                    Sample Request ini menunggu review dari tim R&D. Silakan berikan keputusan di panel sebelah kanan.
                </p>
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
                                <td><strong>Mekanisme Aplikasi</strong></td>
                                <td>{{ $sampleRequest->appMech->name ?? '-' }}</td>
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
                        @if(!empty($sampleRequest->secondary_packaging_names))
                        <div class="form-group">
                            <label><strong>Finishing & Aksesori:</strong></label>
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
                            <div class="panel panel-primary" style="border: 2px solid #3498db; border-radius: 10px; box-shadow: 0 4px 12px rgba(52, 152, 219, 0.15); position: sticky; top: 20px;">
                                <div class="panel-heading" style="background: linear-gradient(135deg, #3498db, #2980b9); color: white; border-radius: 8px 8px 0 0; position: relative;">
                                    <h4 class="panel-title" style="font-size: 16px; font-weight: 600; margin: 0;">
                                        <i class="fa fa-clipboard-check" style="margin-right: 8px;"></i> 
                                        Review & Keputusan
                                    </h4>
                                    <span style="position: absolute; top: -8px; right: -8px; background: #e74c3c; color: white; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold; animation: gentle-pulse 3s infinite;">
                                        <i class="fa fa-exclamation"></i>
                                    </span>
                                </div>
                                <div class="panel-body" style="background: #f8fbff; padding: 20px;">
                                    <div class="alert alert-info" style="background: #e3f2fd; border: 1px solid #bbdefb; color: #1565c0; margin-bottom: 20px; border-radius: 6px;">
                                        <h5 style="margin: 0 0 8px 0; font-weight: 600;">
                                            <i class="fa fa-info-circle" style="margin-right: 6px;"></i>
                                            Silakan berikan keputusan
                                        </h5>
                                        <p style="margin: 0; font-size: 14px;">Sample Request dari Marketing memerlukan review Anda.</p>
                                    </div>

                                    <div style="background: white; padding: 15px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #e3f2fd;">
                                        <ul style="margin: 0; padding-left: 18px; color: #555; font-size: 14px;">
                                            <li style="margin-bottom: 6px;"><strong style="color: #27ae60;">Approve</strong> - Setujui untuk produksi</li>
                                            <li style="margin-bottom: 6px;"><strong style="color: #e74c3c;">Reject</strong> - Tolak dengan alasan</li>
                                            <li><strong style="color: #3498db;">Catatan</strong> - Feedback opsional</li>
                                        </ul>
                                    </div>

                                    <form action="{{ route('rnd.sample-requests.process-review', $sampleRequest->id) }}" method="POST">
                                        @csrf
                                        
                                        <div class="form-group">
                                            <label style="font-weight: 600; color: #2c3e50; margin-bottom: 8px;">
                                                <i class="fa fa-gavel" style="margin-right: 6px;"></i> Keputusan <span class="text-danger">*</span>
                                            </label>
                                            <select name="status" class="form-control" required style="border: 2px solid #3498db; border-radius: 6px; height: 42px; font-size: 15px;">
                                                <option value="">Pilih keputusan...</option>
                                                <option value="release">✓ Approve (Release)</option>
                                                <option value="reject">✗ Reject (Tolak)</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label style="font-weight: 600; color: #2c3e50; margin-bottom: 8px;">
                                                <i class="fa fa-comment-o" style="margin-right: 6px;"></i> Catatan R&D
                                            </label>
                                            <textarea name="note_rnd" class="form-control" rows="4" 
                                                style="border: 2px solid #95a5a6; border-radius: 6px; resize: vertical; font-size: 14px;"
                                                placeholder="Berikan feedback atau alasan keputusan..."></textarea>
                                            <small class="text-muted" style="font-size: 12px;">Opsional. Akan dilihat oleh Marketing.</small>
                                        </div>
                                        
                                        <div class="form-group" style="margin-top: 20px;">
                                            <button type="submit" class="btn btn-primary btn-block" style="background: linear-gradient(135deg, #3498db, #2980b9); border: none; font-size: 16px; font-weight: 600; padding: 12px; border-radius: 6px; box-shadow: 0 2px 4px rgba(52, 152, 219, 0.3); transition: all 0.2s ease;">
                                                <i class="fa fa-paper-plane" style="margin-right: 8px;"></i> 
                                                Submit Review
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

@push('styles')
<style>
@keyframes gentle-pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.05); opacity: 0.9; }
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(52, 152, 219, 0.4) !important;
}
</style>
@endpush