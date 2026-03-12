@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $formula->formula_no }}</h3>
            </div>
            <div class="panel-body">
                <!-- Action Buttons -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="pull-right">
                            <a href="{{ route('monitoring-rnd.index') }}" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                        <div class="clearfix"></div>
                        <hr>
                    </div>
                </div>

                <!-- Timeline Tabs -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="timeline-tabs">
                            <ul class="nav nav-tabs timeline-nav" role="tablist">
                                <li role="presentation" class="active">
                                    <a href="#request-sample" aria-controls="request-sample" role="tab" data-toggle="tab">
                                        <i class="fa fa-file-text"></i>
                                        <span class="tab-title">Request Sample</span>
                                        <span class="tab-subtitle">{{ $formula->sampleRequest->no_request ?? '-' }}</span>
                                    </a>
                                </li>
                                <li role="presentation">
                                    <a href="#formulasi" aria-controls="formulasi" role="tab" data-toggle="tab">
                                        <i class="fa fa-flask"></i>
                                        <span class="tab-title">Formulasi</span>
                                        <span class="tab-subtitle">{{ $formula->formula_no }}</span>
                                    </a>
                                </li>
                                <li role="presentation">
                                    <a href="#spesifikasi" aria-controls="spesifikasi" role="tab" data-toggle="tab">
                                        <i class="fa fa-list-alt"></i>
                                        <span class="tab-title">Spesifikasi</span>
                                        <span class="tab-subtitle">{{ $formula->details->count() }} Bahan</span>
                                    </a>
                                </li>
                                <li role="presentation">
                                    <a href="#prosedur" aria-controls="prosedur" role="tab" data-toggle="tab">
                                        <i class="fa fa-cogs"></i>
                                        <span class="tab-title">Prosedur</span>
                                        <span class="tab-subtitle">{{ $formula->procedures->count() }} Langkah</span>
                                    </a>
                                </li>
                                <li role="presentation">
                                    <a href="#verifikasi" aria-controls="verifikasi" role="tab" data-toggle="tab">
                                        <i class="fa fa-check-circle"></i>
                                        <span class="tab-title">Verifikasi</span>
                                        <span class="tab-subtitle">{{ $formula->status_label }}</span>
                                    </a>
                                </li>
                            </ul>

                            <!-- Tab Content -->
                            <div class="tab-content timeline-content">
                                <!-- Request Sample Tab -->
                                <div role="tabpanel" class="tab-pane active" id="request-sample">
                                    <div class="timeline-panel">
                                        <h4><i class="fa fa-file-text text-primary"></i> Informasi Request Sample</h4>
                                        
                                        <!-- Basic Information -->
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h5><i class="fa fa-info-circle"></i> Informasi Dasar</h5>
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>No. Request</strong></td>
                                                        <td>{{ $formula->sampleRequest->no_request ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Customer</strong></td>
                                                        <td>{{ $formula->customer->full_name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Brand</strong></td>
                                                        <td>{{ $formula->sampleRequest->brand->brand_name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Nama Produk</strong></td>
                                                        <td>{{ $formula->product_name }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Kategori</strong></td>
                                                        <td>{{ $formula->sampleRequest->category->category_name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Tipe Request</strong></td>
                                                        <td>{{ $formula->sampleRequest->type_request ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Sumber Request</strong></td>
                                                        <td>
                                                            @if($formula->sampleRequest->request_source)
                                                                <span class="badge {{ $formula->sampleRequest->request_source === 'marketing' ? 'badge-warning' : 'badge-success' }}">
                                                                    {{ strtoupper($formula->sampleRequest->request_source) }}
                                                                </span>
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <h5><i class="fa fa-calendar"></i> Informasi Waktu & Status</h5>
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>Tanggal Request</strong></td>
                                                        <td>{{ $formula->sampleRequest->created_at ? $formula->sampleRequest->created_at->format('d/m/Y H:i') : '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Jadwal Launching</strong></td>
                                                        <td>{{ $formula->sampleRequest->launching_schedule ? $formula->sampleRequest->launching_schedule->format('d/m/Y') : '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Sales PIC</strong></td>
                                                        <td>{{ $formula->customer->salesPic->name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Status Request</strong></td>
                                                        <td>
                                                            <span class="badge {{ $formula->sampleRequest->status_badge ?? 'badge-secondary' }}">
                                                                {{ $formula->sampleRequest->status_label ?? $formula->sampleRequest->status ?? '-' }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Dibuat Oleh</strong></td>
                                                        <td>{{ $formula->sampleRequest->creator->name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Diupdate Oleh</strong></td>
                                                        <td>{{ $formula->sampleRequest->updater->name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Target Price</strong></td>
                                                        <td>
                                                            @if($formula->sampleRequest->target_price)
                                                                Rp {{ number_format($formula->sampleRequest->target_price, 0, ',', '.') }}
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- Product Details -->
                                        <div class="row" style="margin-top: 30px;">
                                            <div class="col-md-12">
                                                <h5><i class="fa fa-cube"></i> Detail Produk</h5>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>Tujuan Produk</strong></td>
                                                        <td>{{ $formula->sampleRequest->product_purpose ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Benchmark</strong></td>
                                                        <td>{{ $formula->sampleRequest->benchmark ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Saluran Distribusi</strong></td>
                                                        <td>{{ $formula->sampleRequest->distribution_channel ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Jenis Kulit</strong></td>
                                                        <td>{{ $formula->sampleRequest->skin_type ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Aplikasi Produk</strong></td>
                                                        <td>{{ $formula->sampleRequest->product_application ?? '-' }}</td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>Warna</strong></td>
                                                        <td>{{ $formula->sampleRequest->color ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Fragrance</strong></td>
                                                        <td>{{ $formula->sampleRequest->fragrance ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Formulasi</strong></td>
                                                        <td>{{ $formula->sampleRequest->formulation ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Netto</strong></td>
                                                        <td>
                                                            @if($formula->sampleRequest->netto_value)
                                                                {{ rtrim(rtrim(number_format($formula->sampleRequest->netto_value, 2, ',', '.'), '0'), ',') }}
                                                                {{ $formula->sampleRequest->nettoUom->uom_name ?? '' }}
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>App Mechanism</strong></td>
                                                        <td>{{ $formula->sampleRequest->appMech->attribute_name ?? '-' }}</td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- Claims & Instructions -->
                                        @if($formula->sampleRequest->claim || $formula->sampleRequest->how_to_use || $formula->sampleRequest->active_ingredients)
                                        <div class="row" style="margin-top: 30px;">
                                            <div class="col-md-12">
                                                <h5><i class="fa fa-tags"></i> Klaim & Instruksi</h5>
                                            </div>
                                            @if($formula->sampleRequest->claim)
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label><strong>Klaim Produk:</strong></label>
                                                    <div class="well well-sm">{{ $formula->sampleRequest->claim }}</div>
                                                </div>
                                            </div>
                                            @endif
                                            @if($formula->sampleRequest->how_to_use)
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label><strong>Cara Penggunaan:</strong></label>
                                                    <div class="well well-sm">{{ $formula->sampleRequest->how_to_use }}</div>
                                                </div>
                                            </div>
                                            @endif
                                            @if($formula->sampleRequest->active_ingredients)
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label><strong>Active Ingredients:</strong></label>
                                                    <div class="well well-sm">
                                                        @foreach($formula->sampleRequest->active_ingredients_array as $ingredient)
                                                            <span class="badge badge-info">{{ $ingredient }}</span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            @endif
                                        </div>
                                        @endif

                                        <!-- Packaging Information -->
                                        @if($formula->sampleRequest->primary_packaging_names || $formula->sampleRequest->secondary_packaging_names)
                                        <div class="row" style="margin-top: 30px;">
                                            <div class="col-md-12">
                                                <h5><i class="fa fa-box"></i> Informasi Kemasan</h5>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label><strong>Primary Packaging:</strong></label>
                                                    <div class="well well-sm">
                                                        @if($formula->sampleRequest->primary_packaging_names)
                                                            @foreach($formula->sampleRequest->primary_packaging_names as $packaging)
                                                                <span class="badge badge-primary">{{ $packaging }}</span>
                                                            @endforeach
                                                        @else
                                                            -
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label><strong>Secondary Packaging:</strong></label>
                                                    <div class="well well-sm">
                                                        @if($formula->sampleRequest->secondary_packaging_names)
                                                            @foreach($formula->sampleRequest->secondary_packaging_names as $packaging)
                                                                <span class="badge badge-secondary">{{ $packaging }}</span>
                                                            @endforeach
                                                        @else
                                                            -
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        @endif

                                        <!-- Notes -->
                                        @if($formula->sampleRequest->note_marketing || $formula->sampleRequest->note_rnd)
                                        <div class="row" style="margin-top: 30px;">
                                            <div class="col-md-12">
                                                <h5><i class="fa fa-sticky-note"></i> Catatan</h5>
                                            </div>
                                            @if($formula->sampleRequest->note_marketing)
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label><strong>Catatan Marketing:</strong></label>
                                                    <div class="well well-sm">{{ $formula->sampleRequest->note_marketing }}</div>
                                                </div>
                                            </div>
                                            @endif
                                            @if($formula->sampleRequest->note_rnd)
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label><strong>Catatan R&D:</strong></label>
                                                    <div class="well well-sm">{{ $formula->sampleRequest->note_rnd }}</div>
                                                </div>
                                            </div>
                                            @endif
                                        </div>
                                        @endif

                                        <!-- Color Reference File -->
                                        @if($formula->sampleRequest->color_reference_file)
                                        <div class="row" style="margin-top: 30px;">
                                            <div class="col-md-12">
                                                <h5><i class="fa fa-file-image-o"></i> File Referensi</h5>
                                                <div class="form-group">
                                                    <label><strong>Color Reference File:</strong></label>
                                                    <div class="well well-sm">
                                                        <a href="{{ asset('storage/' . $formula->sampleRequest->color_reference_file) }}" 
                                                           target="_blank" class="btn btn-sm btn-info">
                                                            <i class="fa fa-download"></i> Download File
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Formulasi Tab -->
                                <div role="tabpanel" class="tab-pane" id="formulasi">
                                    <div class="timeline-panel">
                                        <h4><i class="fa fa-flask text-primary"></i> Informasi Formulasi</h4>
                                        
                                        <!-- Basic Formula Information -->
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h5><i class="fa fa-info-circle"></i> Informasi Dasar</h5>
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>No. Formulasi</strong></td>
                                                        <td>{{ $formula->formula_no }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>No. Percobaan / No. Urut</strong></td>
                                                        <td>{{ $formula->trial_no }} | {{ $formula->sequence_no }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Sample Request</strong></td>
                                                        <td>{{ $formula->sampleRequest->no_request ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Customer</strong></td>
                                                        <td>{{ $formula->customer->full_name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Sales</strong></td>
                                                        <td>{{ $formula->customer->salesPic->name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Nama Produk</strong></td>
                                                        <td>{{ $formula->product_name }}</td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <h5><i class="fa fa-calendar"></i> Detail Formulasi</h5>
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>Tanggal Formulasi</strong></td>
                                                        <td>{{ $formula->trial_date ? $formula->trial_date->format('d/m/Y') : '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Netto</strong></td>
                                                        <td>{{ rtrim(rtrim(number_format($formula->netto, 3, ',', '.'), '0'), ',') }} {{ $formula->unit }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Total Persentase</strong></td>
                                                        <td>
                                                            <span class="{{ $formula->total_percentage == 100 ? 'text-success' : 'text-warning' }}">
                                                                <strong>{{ rtrim(rtrim(number_format($formula->total_percentage, 3, ',', '.'), '0'), ',') }}%</strong>
                                                            </span>
                                                            @if($formula->total_percentage != 100)
                                                                <small class="text-muted">(Belum 100%)</small>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Status</strong></td>
                                                        <td><span class="badge {{ $formula->status_color }}">{{ $formula->status_label }}</span></td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Total Bahan</strong></td>
                                                        <td>{{ $formula->details->count() }} Bahan</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Total Langkah</strong></td>
                                                        <td>{{ $formula->procedures->count() }} Langkah</td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- Team Information -->
                                        <div class="row" style="margin-top: 30px;">
                                            <div class="col-md-12">
                                                <h5><i class="fa fa-users"></i> Tim Formulasi</h5>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label><strong>Sales (Marketing):</strong></label>
                                                    <div class="well well-sm">{{ $formula->sales->nama ?? $formula->customer->salesPic->name ?? '-' }}</div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label><strong>Formulator:</strong></label>
                                                    <div class="well well-sm">{{ $formula->formulator->name ?? '-' }}</div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label><strong>Operator:</strong></label>
                                                    <div class="well well-sm">{{ $formula->operator->name ?? '-' }}</div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Formula Summary -->
                                        <div class="row" style="margin-top: 30px;">
                                            <div class="col-md-12">
                                                <h5><i class="fa fa-bar-chart"></i> Ringkasan Formula</h5>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>Total Berat</strong></td>
                                                        <td>{{ rtrim(rtrim(number_format($formula->details->sum('quantity_weighted'), 3, ',', '.'), '0'), ',') }} {{ $formula->unit }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Jumlah Fase</strong></td>
                                                        <td>{{ $formula->details->pluck('phase')->unique()->count() }} Fase</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Fase Terbanyak</strong></td>
                                                        <td>
                                                            @php
                                                                $phaseCount = $formula->details->groupBy('phase')->map->count()->sortDesc();
                                                                $topPhase = $phaseCount->keys()->first();
                                                            @endphp
                                                            {{ $topPhase ? "Fase {$topPhase} ({$phaseCount->first()} bahan)" : '-' }}
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>Bahan Tertinggi</strong></td>
                                                        <td>
                                                            @php
                                                                $highestIngredient = $formula->details->sortByDesc('percentage')->first();
                                                            @endphp
                                                            @if($highestIngredient)
                                                                {{ $highestIngredient->ingredientMaster->name ?? '-' }} 
                                                                ({{ rtrim(rtrim(number_format($highestIngredient->percentage, 2, ',', '.'), '0'), ',') }}%)
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Rata-rata %</strong></td>
                                                        <td>
                                                            @if($formula->details->count() > 0)
                                                                {{ rtrim(rtrim(number_format($formula->details->avg('percentage'), 2, ',', '.'), '0'), ',') }}%
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Status Kelengkapan</strong></td>
                                                        <td>
                                                            @if($formula->total_percentage == 100)
                                                                <span class="badge badge-success">Lengkap</span>
                                                            @elseif($formula->total_percentage > 100)
                                                                <span class="badge badge-danger">Berlebih</span>
                                                            @else
                                                                <span class="badge badge-warning">Belum Lengkap</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- Notes -->
                                        @if($formula->notes)
                                        <div class="row" style="margin-top: 30px;">
                                            <div class="col-md-12">
                                                <h5><i class="fa fa-comments"></i> Catatan Formula</h5>
                                                <div class="well">
                                                    {{ $formula->notes }}
                                                </div>
                                            </div>
                                        </div>
                                        @endif

                                        <!-- Audit Trail -->
                                        <div class="row" style="margin-top: 30px;">
                                            <div class="col-md-12">
                                                <h5><i class="fa fa-history"></i> Riwayat Formula</h5>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>Dibuat Oleh</strong></td>
                                                        <td>{{ $formula->creator->name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Tanggal Dibuat</strong></td>
                                                        <td>{{ $formula->created_at->format('d/m/Y H:i') }}</td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>Diupdate Oleh</strong></td>
                                                        <td>{{ $formula->updater->name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Tanggal Update</strong></td>
                                                        <td>{{ $formula->updated_at ? $formula->updated_at->format('d/m/Y H:i') : '-' }}</td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Spesifikasi Tab -->
                                <div role="tabpanel" class="tab-pane" id="spesifikasi">
                                    <div class="timeline-panel">
                                        <h4><i class="fa fa-list-alt text-primary"></i> Spesifikasi Bahan Baku</h4>
                                        @if($formula->details->count() > 0)
                                            <div class="table-responsive">
                                                <table class="table table-striped table-bordered">
                                                    <thead>
                                                        <tr>
                                                            <th>No</th>
                                                            <th>Fase</th>
                                                            <th>Bahan Baku</th>
                                                            <th>Fungsi</th>
                                                            <th>Supplier</th>
                                                            <th>Persentase (%)</th>
                                                            <th>Jumlah ({{ $formula->unit }})</th>
                                                            <th>Detail</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($formula->details->sortBy('phase') as $index => $detail)
                                                            <tr>
                                                                <td>{{ $index + 1 }}</td>
                                                                <td><span class="badge badge-info">{{ $detail->phase }}</span></td>
                                                                <td>{{ $detail->ingredientMaster->name ?? '-' }}</td>
                                                                <td>{{ $detail->function->function_name ?? '-' }}</td>
                                                                <td>{{ $detail->supplier->supplier_name ?? '-' }}</td>
                                                                <td class="text-right">{{ rtrim(rtrim(number_format($detail->percentage, 3, ',', '.'), '0'), ',') }}%</td>
                                                                <td class="text-right">{{ rtrim(rtrim(number_format($detail->quantity_weighted, 3, ',', '.'), '0'), ',') }}</td>
                                                                <td>
                                                                    <button type="button" class="btn btn-info btn-xs btn-ingredient-detail" 
                                                                            data-ingredient-id="{{ $detail->ingredient_master_id }}"
                                                                            data-ingredient-name="{{ $detail->ingredientMaster->name ?? '-' }}">
                                                                        <i class="fa fa-info-circle"></i> Detail
                                                                    </button>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                    <tfoot>
                                                        <tr class="bg-light">
                                                            <th colspan="5">Total</th>
                                                            <th class="text-right">{{ rtrim(rtrim(number_format($formula->total_percentage, 3, ',', '.'), '0'), ',') }}%</th>
                                                            <th class="text-right">{{ rtrim(rtrim(number_format($formula->details->sum('quantity_weighted'), 3, ',', '.'), '0'), ',') }} {{ $formula->unit }}</th>
                                                            <th></th>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        @else
                                            <div class="alert alert-warning">
                                                <i class="fa fa-exclamation-triangle"></i> Belum ada spesifikasi bahan yang ditambahkan.
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Prosedur Tab -->
                                <div role="tabpanel" class="tab-pane" id="prosedur">
                                    <div class="timeline-panel">
                                        <h4><i class="fa fa-cogs text-primary"></i> Prosedur Pembuatan</h4>
                                        @if($formula->procedures->count() > 0)
                                            <div class="table-responsive">
                                                <table class="table table-striped table-bordered">
                                                    <thead>
                                                        <tr>
                                                            <th width="10%">Langkah</th>
                                                            <th>Prosedur</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($formula->procedures->sortBy('step_no') as $procedure)
                                                            <tr>
                                                                <td class="text-center">
                                                                    <span class="badge badge-primary">{{ $procedure->step_no }}</span>
                                                                </td>
                                                                <td>{{ $procedure->procedure_text }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <div class="alert alert-warning">
                                                <i class="fa fa-exclamation-triangle"></i> Belum ada prosedur pembuatan yang ditambahkan.
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Verifikasi Tab -->
                                <div role="tabpanel" class="tab-pane" id="verifikasi">
                                    <div class="timeline-panel">
                                        <h4><i class="fa fa-check-circle text-primary"></i> Status Verifikasi</h4>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="alert alert-{{ $formula->status === 'release' ? 'success' : ($formula->status === 'checking' ? 'warning' : 'info') }}">
                                                    <h4>
                                                        <i class="fa fa-{{ $formula->status === 'release' ? 'check-circle' : ($formula->status === 'checking' ? 'clock-o' : 'edit') }}"></i>
                                                        Status: {{ $formula->status_label }}
                                                    </h4>
                                                    <p>
                                                        @if($formula->status === 'draft')
                                                            Formulasi masih dalam tahap draft dan dapat diedit.
                                                        @elseif($formula->status === 'checking')
                                                            Formulasi sedang dalam proses pengecekan dan verifikasi.
                                                        @elseif($formula->status === 'release')
                                                            Formulasi telah diverifikasi dan siap untuk produksi.
                                                        @elseif($formula->status === 'update')
                                                            Formulasi dalam status update dan memerlukan perubahan.
                                                        @endif
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h5>Riwayat Pembuatan</h5>
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>Dibuat Oleh</strong></td>
                                                        <td>{{ $formula->creator->name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Tanggal Dibuat</strong></td>
                                                        <td>{{ $formula->created_at->format('d/m/Y H:i') }}</td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <h5>Riwayat Update</h5>
                                                <table class="table table-bordered">
                                                    <tr>
                                                        <td width="40%"><strong>Diupdate Oleh</strong></td>
                                                        <td>{{ $formula->updater->name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Tanggal Update</strong></td>
                                                        <td>{{ $formula->updated_at ? $formula->updated_at->format('d/m/Y H:i') : '-' }}</td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Ingredient Detail Modal -->
<div class="modal fade" id="ingredientDetailModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-flask"></i> Detail Bahan Baku: <span id="modal-ingredient-name"></span></h4>
            </div>
            <div class="modal-body" id="ingredient-detail-content">
                <div class="text-center">
                    <i class="fa fa-spinner fa-spin fa-2x"></i>
                    <p>Memuat data...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.timeline-tabs {
    margin-top: 20px;
}

.timeline-nav {
    border: none;
    margin-bottom: 0;
    background: linear-gradient(135deg, #cacaca4a 0%, #edebefd4 100%);
    padding: 10px 20px 0 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    display: flex;
    justify-content: center;
    align-items: center;
}

.timeline-nav > li {
    margin-bottom: -1px;
    float: none;
    display: inline-block;
}
.timeline-nav > li > a {
    border: none;
    padding: 20px 25px;
    margin-right: 8px;
    background: rgba(255,255,255,0.1);
    color: rgba(255,255,255,0.8);
    text-align: center;
    min-width: 160px;
    position: relative;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
}

.timeline-nav > li > a:hover {
    background: rgba(255,255,255,0.2);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.timeline-nav > li.active > a,
.timeline-nav > li.active > a:hover,
.timeline-nav > li.active > a:focus {
    background: white;
    color: #333;
    border: none;
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    transform: translateY(-3px);
}

.timeline-nav > li > a .tab-title {
    display: block;
    font-weight: 700;
    font-size: 14px;
    margin-bottom: 3px;
    letter-spacing: 0.5px;
}

.timeline-nav > li > a .tab-subtitle {
    display: block;
    font-size: 11px;
    opacity: 0.9;
    font-weight: 500;
}

.timeline-nav > li.active > a .tab-subtitle {
    opacity: 0.7;
    color: #666;
}

.timeline-nav > li > a i {
    display: block;
    font-size: 24px;
    margin-bottom: 8px;
    transition: all 0.3s ease;
}

.timeline-nav > li > a:hover i {
    transform: scale(1.1);
}

.timeline-nav > li.active > a i {
    color: #007bff;
    transform: scale(1.15);
}

/* Progress indicator */
.timeline-nav > li > a::after {
    content: '';
    position: absolute;
    bottom: -1px;
    left: 50%;
    transform: translateX(-50%);
    width: 0;
    height: 3px;
    background: linear-gradient(90deg, #007bff, #0056b3);
    transition: width 0.3s ease;
}

.timeline-nav > li.active > a::after {
    width: 80%;
}

.timeline-content {
    background: white;
    border: none;
    min-height: 500px;
    overflow: hidden;
    position: relative;
}

/* Dotted line separator */
.timeline-content::before {
    content: '';
    position: absolute;
    top: 0;
    left: 20px;
    right: 20px;
    height: 2px;
    background: repeating-linear-gradient(
        to right,
        #ddd 0px,
        #ddd 8px,
        transparent 8px,
        transparent 16px
    );
    z-index: 1;
}

.timeline-panel {
    padding: 40px;
    animation: fadeInUp 0.5s ease;
    position: relative;
    z-index: 2;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.timeline-panel h4 {
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 3px solid #f8f9fa;
    font-weight: 600;
    color: #2c3e50;
    position: relative;
}

.timeline-panel h4::after {
    content: '';
    position: absolute;
    bottom: -3px;
    left: 0;
    width: 60px;
    height: 3px;
    background: linear-gradient(90deg, #007bff, #0056b3);
}

.timeline-panel h5 {
    color: #495057;
    font-weight: 600;
    margin-bottom: 15px;
    padding-bottom: 8px;
    border-bottom: 2px solid #e9ecef;
}

.timeline-panel h5 i {
    color: #007bff;
    margin-right: 8px;
}

.well {
    background-color: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    padding: 12px;
    margin-bottom: 0;
    box-shadow: inset 0 1px 3px rgba(0,0,0,0.05);
}

.badge {
    margin-right: 5px;
    margin-bottom: 5px;
}

.btn-ingredient-detail {
    transition: all 0.2s;
}

.btn-ingredient-detail:hover {
    transform: scale(1.05);
}

/* Enhanced table styling */
.table-bordered > thead > tr > th,
.table-bordered > tbody > tr > th,
.table-bordered > tfoot > tr > th,
.table-bordered > thead > tr > td,
.table-bordered > tbody > tr > td,
.table-bordered > tfoot > tr > td {
    border: 1px solid #dee2e6;
}

.table-bordered > thead > tr > th {
    background-color: #f8f9fa;
    font-weight: 600;
    color: #495057;
}

.table > tbody > tr > td {
    vertical-align: middle;
}

/* Badge colors */
.badge-primary { background-color: #007bff; }
.badge-secondary { background-color: #6c757d; }
.badge-success { background-color: #28a745; }
.badge-danger { background-color: #dc3545; }
.badge-warning { background-color: #ffc107; color: #212529; }
.badge-info { background-color: #17a2b8; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Handle ingredient detail button click
    $('.btn-ingredient-detail').on('click', function() {
        const ingredientId = $(this).data('ingredient-id');
        const ingredientName = $(this).data('ingredient-name');
        
        $('#modal-ingredient-name').text(ingredientName);
        $('#ingredient-detail-content').html(`
            <div class="text-center">
                <i class="fa fa-spinner fa-spin fa-2x"></i>
                <p>Memuat data...</p>
            </div>
        `);
        
        $('#ingredientDetailModal').modal('show');
        
        // Load ingredient details via AJAX
        $.ajax({
            url: '{{ route("monitoring-rnd.ingredient-detail", ":id") }}'.replace(':id', ingredientId),
            method: 'GET',
            success: function(response) {
                $('#ingredient-detail-content').html(response.html);
            },
            error: function(xhr) {
                $('#ingredient-detail-content').html(`
                    <div class="alert alert-danger">
                        <i class="fa fa-exclamation-triangle"></i>
                        Gagal memuat detail bahan baku. Silakan coba lagi.
                    </div>
                `);
            }
        });
    });
});
</script>
@endpush