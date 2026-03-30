@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('monitoring all sample requests')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>{{ $page }}</strong>.</p>
                    <hr>
                    <p class="mb-0">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-home"></i> Kembali ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $sampleRequest->no_request }}</h3>
            </div>
            <div class="panel-body">
                <!-- Action Buttons -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="pull-right">
                            <a href="{{ route('sample-requests.index') }}" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> Kembali ke Monitoring
                            </a>
                        </div>
                        <div class="clearfix"></div>
                        <hr>
                    </div>
                </div>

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
                                <td>{{ $sampleRequest->customer->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Brand</strong></td>
                                <td>{{ $sampleRequest->brand->brand_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Sales</strong></td>
                                <td>{{ $sampleRequest->customer->salesPic->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Nama Produk</strong></td>
                                <td>{{ $sampleRequest->product_name }}</td>
                            </tr>
                            <tr>
                                <td><strong>Type Request</strong></td>
                                <td>{{ $sampleRequest->type_request }}</td>
                            </tr>
                            <tr>
                                <td><strong>Mekanisme Aplikasi</strong></td>
                                <td>{{ $sampleRequest->appMech->name ?? '-' }}</td>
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

                <!-- Creator Information -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-user"></i> Informasi Pembuat</h4>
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
                                <td><strong>Divisi</strong></td>
                                <td>
                                    @if($sampleRequest->creator && $sampleRequest->creator->employee && $sampleRequest->creator->employee->division)
                                        {{ $sampleRequest->creator->employee->division->division_name }}
                                        @php $divCode = $sampleRequest->creator->employee->division->code_div; @endphp
                                        @if($divCode === 'MKT')
                                            <span class="badge badge-warning">{{ $divCode }}</span>
                                        @elseif($divCode === 'RND')
                                            <span class="badge badge-success">{{ $divCode }}</span>
                                        @else
                                            <span class="badge badge-info">{{ $divCode }}</span>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>Tanggal Dibuat</strong></td>
                                <td>{{ $sampleRequest->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Terakhir Update</strong></td>
                                <td>
                                    {{ $sampleRequest->updated_at ? $sampleRequest->updated_at->format('d/m/Y H:i') : '-' }}
                                    @if($sampleRequest->updater)
                                        <br><small class="text-muted">oleh {{ $sampleRequest->updater->name }}</small>
                                    @endif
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
                        <div style="background: #fff8e1; border-left: 4px solid #f39c12; border-radius: 6px; padding: 14px 18px; margin-bottom: 16px;">
                            <div style="font-weight: 700; color: #e67e22; font-size: 14px; margin-bottom: 6px;">
                                <i class="fa fa-flask" style="margin-right: 6px;"></i>
                                Kandungan Bahan Aktif
                            </div>
                            <div style="color: #333; font-size: 14px; line-height: 1.6; white-space: pre-line;">{{ $sampleRequest->active_ingredients }}</div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Packaging -->
                @if($sampleRequest->primary_packaging_names || !empty($sampleRequest->secondary_packaging_names))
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
                @if($sampleRequest->claim || $sampleRequest->how_to_use || $sampleRequest->color_reference_file)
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
                
                @if($sampleRequest->color_reference_file)
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Color Reference File:</strong></label>
                            @php
                                $fileExtension = strtolower(pathinfo($sampleRequest->color_reference_file, PATHINFO_EXTENSION));
                                $isImage = in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            @endphp
                            
                            @if($isImage)
                                <div>
                                    <img src="{{ asset('storage/' . $sampleRequest->color_reference_file) }}" 
                                         alt="Color Reference" 
                                         style="max-width: 300px; max-height: 300px; border: 1px solid #ddd; border-radius: 4px; margin-top: 5px;">
                                </div>
                            @else
                                <div style="margin-top: 5px;">
                                    <a href="{{ asset('storage/' . $sampleRequest->color_reference_file) }}" 
                                       target="_blank" 
                                       class="btn btn-sm btn-primary">
                                        <i class="fa fa-file-pdf-o"></i> {{ basename($sampleRequest->color_reference_file) }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                @endif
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
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Catatan Marketing:</strong></label>
                            <div class="alert alert-info">
                                {{ $sampleRequest->note_marketing }}
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($sampleRequest->note_rnd)
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Catatan R&D:</strong></label>
                            <div class="alert {{ $sampleRequest->status === 'release' ? 'alert-success' : ($sampleRequest->status === 'reject' ? 'alert-danger' : 'alert-warning') }}">
                                {{ $sampleRequest->note_rnd }}
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endcannot
@endsection