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
                                        <i class="fa fa-tasks"></i>
                                        <span class="tab-title">Progress</span>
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
                                                            @can('view formulas percentage')
                                                            <span class="{{ $formula->total_percentage == 100 ? 'text-success' : 'text-warning' }}">
                                                                <strong>{{ rtrim(rtrim(number_format($formula->total_percentage, 3, ',', '.'), '0'), ',') }}%</strong>
                                                            </span>
                                                            @if($formula->total_percentage != 100)
                                                                <small class="text-muted">(Belum 100%)</small>
                                                            @endif
                                                            @else
                                                                -
                                                            @endcan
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
                                                                @can('view formulas percentage')
                                                                ({{ rtrim(rtrim(number_format($highestIngredient->percentage, 2, ',', '.'), '0'), ',') }}%)
                                                                @endcan
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Rata-rata %</strong></td>
                                                        <td>
                                                            @can('view formulas percentage')
                                                            @if($formula->details->count() > 0)
                                                                {{ rtrim(rtrim(number_format($formula->details->avg('percentage'), 2, ',', '.'), '0'), ',') }}%
                                                            @else
                                                                -
                                                            @endif
                                                            @else
                                                                -
                                                            @endcan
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
                                        <h4><i class="fa fa-list-alt text-primary"></i> Breakdown INCINAME</h4>
                                        @if($formula->details->count() > 0)
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h5 class="text-primary" style="margin-top: 20px;">Daftar Bahan Baku & Inciname</h5>
                                                <div class="table-responsive">
                                                    <table class="table table-bordered table-sm table-hover">
                                                        <thead class="bg-primary" style="background-color: #337ab7; color: white;">
                                                            <tr>
                                                                <th width="5%">No</th>
                                                                <th width="8%">Fase</th>
                                                                <th width="40%">Bahan Baku</th>
                                                                <th width="15%">Fungsi</th>
                                                                @can('view formulas percentage')
                                                                <th width="10%">%</th>
                                                                @endcan
                                                                <th width="10%">Inci</th>
                                                                @can('view breakdown inciname percentages')
                                                                <th width="12%">Detail</th>
                                                                @endcan
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @php
                                                                $sortedDetails = $formula->details->sortBy('phase')->values();
                                                            @endphp
                                                            @forelse($sortedDetails as $index => $detail)
                                                                @php
                                                                    $ingredient = $detail->ingredientMaster;
                                                                    $inciMaps = $ingredient ? $ingredient->inciMaps : collect();
                                                                    $hasInciname = $inciMaps && $inciMaps->count() > 0;
                                                                @endphp
                                                                <tr class="{{ !$hasInciname ? 'danger' : '' }}">
                                                                    <td class="text-center">{{ $index + 1 }}</td>
                                                                    <td class="text-center"><span class="badge badge-info">{{ $detail->phase }}</span></td>
                                                                    <td>
                                                                        <small><strong>{{ $ingredient->name ?? '-' }}</strong></small><br>
                                                                        <small class="text-muted"><i class="fa fa-building-o"></i> {{ $detail->supplier->supplier_name ?? '-' }}</small>
                                                                    </td>
                                                                    <td><small>{{ $detail->function->function_name ?? '-' }}</small></td>
                                                                    @can('view formulas percentage')
                                                                    <td class="text-right">{{ rtrim(rtrim(number_format($detail->percentage, 3, ',', '.'), '0'), ',') }}%</td>
                                                                    @endcan
                                                                    <td class="text-center">
                                                                        @if($hasInciname)
                                                                            <a href="#" 
                                                                               class="inci-info-btn" 
                                                                               data-toggle="popover" 
                                                                               data-trigger="hover" 
                                                                               data-placement="left"
                                                                               data-html="true"
                                                                               data-content='
                                                                               <div>
                                                                                   <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 10px 15px;">
                                                                                       <i class="fa fa-flask"></i> <strong style="font-size: 13px;">INCI Name Information</strong>
                                                                                   </div>
                                                                                   @foreach($inciMaps as $inciIdx => $inciMap)
                                                                                   <div style="background: #f8f9fa; padding: 12px 15px; margin-bottom: 8px; border-left: 3px solid #667eea;">
                                                                                       <div style="margin-bottom: 8px;">
                                                                                           <strong style="color: #667eea; font-size: 14px; display: block;">{{ $inciMap->inci_name }}</strong>
                                                                                       </div>
                                                                                       <table style="width: 100%; font-size: 12px; color: #495057;">
                                                                                           <tr>
                                                                                               <td style="width: 90px; padding: 2px 0; vertical-align: top;">
                                                                                                   <i class="fa fa-percent" style="width: 18px; color: #6c757d;"></i>
                                                                                                   <span style="color: #6c757d;">Breakdown:</span>
                                                                                               </td>
                                                                                               <td style="padding: 2px 0; vertical-align: top;">
                                                                                                   <strong>{{ $inciMap->percentage_breakdown }}%</strong>
                                                                                               </td>
                                                                                           </tr>
                                                                                           <tr>
                                                                                               <td style="width: 90px; padding: 2px 0; vertical-align: top;">
                                                                                                   <i class="fa fa-cog" style="width: 18px; color: #6c757d;"></i>
                                                                                                   <span style="color: #6c757d;">Function:</span>
                                                                                               </td>
                                                                                               <td style="padding: 2px 0; vertical-align: top;">
                                                                                                   <strong>{{ $inciMap->ingredientFunction->function_name ?? '-' }}</strong>
                                                                                               </td>
                                                                                           </tr>
                                                                                       </table>
                                                                                   </div>
                                                                                   @endforeach
                                                                               </div>
                                                                               '
                                                                               style="cursor: pointer;">
                                                                                <i class="fa fa-check-circle text-success" style="font-size: 16px;"></i>
                                                                            </a>
                                                                        @else
                                                                            <i class="fa fa-times-circle text-danger" style="font-size: 16px;"></i>
                                                                        @endif
                                                                    </td>
                                                                    @can('view breakdown inciname percentages')
                                                                    <td class="text-center">
                                                                        <button type="button" class="btn btn-info btn-xs btn-ingredient-detail" 
                                                                                data-ingredient-id="{{ $detail->ingredient_master_id }}"
                                                                                data-ingredient-name="{{ $ingredient->name ?? '-' }}">
                                                                            <i class="fa fa-info-circle"></i>
                                                                        </button>
                                                                    </td>
                                                                    @endcan
                                                                </tr>
                                                            @empty
                                                                <tr>
                                                                    <td colspan="{{ collect([auth()->user()->can('view formulas percentage') ?: 0, auth()->user()->can('view breakdown inciname percentages') ?: 0])->sum() + 5 }}" class="text-center text-muted">Tidak ada data bahan baku</td>
                                                                </tr>
                                                            @endforelse
                                                        </tbody>
                                                        <tfoot>
                                                            <tr class="bg-light">
                                                                @php $hasPct = auth()->user()->can('view formulas percentage'); $hasDetail = auth()->user()->can('view breakdown inciname percentages'); @endphp
                                                                @if($hasPct)
                                                                <td colspan="4" class="text-right"><strong>TOTAL</strong></td>
                                                                <td class="text-right"><strong>{{ rtrim(rtrim(number_format($formula->total_percentage, 3, ',', '.'), '0'), ',') }}%</strong></td>
                                                                @if($hasDetail)
                                                                <td colspan="2"></td>
                                                                @else
                                                                <td></td>
                                                                @endif
                                                                @else
                                                                <td colspan="4" class="text-right"><strong>TOTAL</strong></td>
                                                                @if($hasDetail)
                                                                <td colspan="2"></td>
                                                                @endif
                                                                @endif
                                                            </tr>
                                                        </tfoot>
                                                    </table>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:20px;margin-bottom:8px;">
                                                    <h5 class="text-primary" style="margin:0;">Breakdown INCINAME</h5>
                                                    <select id="select-view-mode-inciname" class="form-control input-sm" style="width:170px;font-size:12px;">
                                                        <option value="rnd">Research &amp; Development</option>
                                                        <option value="registrasi">Registrasi</option>
                                                    </select>
                                                </div>
                                                <div class="table-responsive">
                                                    <table class="table table-bordered table-sm table-hover">
                                                        <thead class="bg-primary" style="background-color: #337ab7; color: white;">
                                                            <tr>
                                                                <th width="8%">No</th>
                                                                <th width="30%">Bahan Baku</th>
                                                                <th width="30%">Inciname</th>
                                                                @can('view breakdown inciname percentages')
                                                                <th width="15%">Fungsi</th>
                                                                <th width="12%">Konversi</th>
                                                                @endcan
                                                            </tr>
                                                        </thead>
                                                        <tbody id="breakdown-body">
                                                            @php $no = 1; @endphp
                                                            @foreach($sortedDetails as $detail)
                                                                @php
                                                                    $ingredient = $detail->ingredientMaster;
                                                                    $inciMaps = $ingredient ? $ingredient->inciMaps : collect();
                                                                    $hasInciname = $inciMaps && $inciMaps->count() > 0;
                                                                @endphp
                                                                @if($hasInciname)
                                                                    @foreach($inciMaps as $inciIdx => $inciMap)
                                                                        @php
                                                                            $conversion = ($detail->percentage / 100) * $inciMap->percentage_breakdown;
                                                                        @endphp
                                                                        <tr data-ingredient-percentage="{{ $detail->percentage }}"
                                                                            data-inci-name="{{ strtolower(trim($inciMap->inci_name)) }}"
                                                                            data-ingredient-name="{{ strtolower(trim($ingredient->name)) }}"
                                                                            data-conversion="{{ $conversion }}">
                                                                            <td class="text-center">{{ $no++ }}</td>
                                                                            @if($inciIdx == 0)
                                            <td rowspan="{{ $inciMaps->count() }}" style="vertical-align: middle;">
                                                <small>{{ $ingredient->name }}</small>
                                                @can('view breakdown inciname percentages')
                                                <a href="#" 
                                                   class="calculation-info-btn" 
                                                   data-toggle="popover" 
                                                   data-trigger="hover" 
                                                   data-placement="right"
                                                   data-html="true"
                                                   data-content='
                                                   <div style="min-width: 280px;">
                                                       <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 10px 15px;">
                                                           <i class="fa fa-calculator"></i> <strong style="font-size: 13px;">Perhitungan Konversi</strong>
                                                       </div>
                                                       <div style="background: #f8f9fa; padding: 12px; border-radius: 4px; margin-bottom: 10px;">
                                                           <div style="margin-bottom: 8px;">
                                                               <strong style="color: #667eea;">Bahan Baku:</strong><br>
                                                               <span style="font-size: 13px;">{{ $ingredient->name }}</span>
                                                           </div>
                                                           <div style="margin-bottom: 8px;">
                                                               <strong style="color: #667eea;">% Bahan dalam Formula:</strong><br>
                                                               <span style="font-size: 14px; font-weight: bold;">{{ rtrim(rtrim(number_format($detail->percentage, 3, '.', ''), '0'), '.') }}%</span>
                                                           </div>
                                                       </div>
                                                       <div style="font-size: 12px; color: #495057; padding: 5px;">
                                                           <strong style="display: block; margin-bottom: 8px; color: #333;">Rumus untuk setiap INCI:</strong>
                                                           @foreach($inciMaps as $inciItem)
                                                           @php
                                                               $conv = ($detail->percentage / 100) * $inciItem->percentage_breakdown;
                                                                $convFormatted = rtrim(rtrim(number_format($conv, 12, '.', ''), '0'), '.');
                                                               $percentBahan = rtrim(rtrim(number_format($detail->percentage, 3, '.', ''), '0'), '.');
                                                                $percentInci = rtrim(rtrim(number_format($inciItem->percentage_breakdown, 12, '.', ''), '0'), '.');
                                                           @endphp
                                                           <div style="background: white; padding: 10px; margin-bottom: 8px; border-left: 3px solid #667eea; border-radius: 3px;">
                                                               <div style="font-weight: bold; color: #667eea; margin-bottom: 5px;">{{ $inciItem->inci_name }}</div>
                                                               <div style="font-family: monospace; background: #f0f0f0; padding: 8px; border-radius: 3px; margin-bottom: 5px;">
                                                                   ({{ $percentBahan }}% ÷ 100) × {{ $percentInci }}%
                                                               </div>
                                                               <div style="text-align: right; font-weight: bold; color: #28a745;">
                                                                   = {{ $convFormatted }}%
                                                               </div>
                                                           </div>
                                                           @endforeach
                                                       </div>
                                                   </div>
                                                   '
                                                   style="cursor: pointer; margin-left: 5px;">
                                                    <i class="fa fa-info-circle text-info" style="font-size: 14px;"></i>
                                                </a>
                                                @endcan
                                                                            </td>
                                                                            @endif
                                                                            <td><small>{{ $inciMap->inci_name }}</small></td>
                                                                            @can('view breakdown inciname percentages')
                                                                            <td><small>{{ $inciMap->ingredientFunction->function_name ?? '-' }}</small></td>
                                                                            <td class="text-right conversion-cell" style="vertical-align: middle; background-color: #e8f5e9;">
                                                                                <small><strong class="text-success conversion-value">
                                                                                    @php
                                                                                         echo rtrim(rtrim(number_format($conversion, 12, '.', ''), '0'), '.');
                                                                                    @endphp%
                                                                                </strong></small>
                                                                            </td>
                                                                            @endcan
                                                                        </tr>
                                                                    @endforeach
                                                                @endif
                                                            @endforeach
                                                        </tbody>
                                                        @can('view breakdown inciname percentages')
                                                        <tfoot>
                                                            <tr class="bg-light">
                                                                <td colspan="4" class="text-right"><strong>TOTAL KONVERSI</strong></td>
                                                                <td class="text-right">
                                                                    <strong id="total-conversion-inciname" class="text-success">
                                                                        @php
                                                                            $totalConversion = 0;
                                                                            foreach($sortedDetails as $detail) {
                                                                                $ingredient = $detail->ingredientMaster;
                                                                                $inciMaps = $ingredient ? $ingredient->inciMaps : collect();
                                                                                if ($inciMaps && $inciMaps->count() > 0) {
                                                                                    foreach($inciMaps as $inciMap) {
                                                                                        $conversion = ($detail->percentage / 100) * $inciMap->percentage_breakdown;
                                                                                        $totalConversion += $conversion;
                                                                                    }
                                                                                }
                                                                            }
                                                                             echo rtrim(rtrim(number_format($totalConversion, 12, '.', ''), '0'), '.');
                                                                        @endphp%
                                                                    </strong>
                                                                </td>
                                                            </tr>
                                                        </tfoot>
                                                        @endcan
                                                    </table>
                                                </div>
                                            </div>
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
                                                                <td>{{ $procedure->description }}</td>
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
                                        <h4><i class="fa fa-road text-primary"></i> Progress R&D</h4>

                                        @php
                                            $sr = $formula->sampleRequest;
                                            $allFormulas = collect([$formula]);
                                            $srBadgeMap = [
                                                'new'     => 'sr-new',
                                                'pending' => 'sr-pending',
                                                'release' => 'sr-release',
                                                'reject'  => 'sr-reject',
                                                'cancel'  => 'sr-cancel',
                                                'hold'    => 'sr-hold',
                                            ];
                                            $fBadgeMap = [
                                                'draft'    => 'f-draft',
                                                'checking' => 'f-checking',
                                                'release'  => 'f-release',
                                                'update'   => 'f-update',
                                            ];
                                            $specBadgeMap = [
                                                'PENDING'  => 'sp-pending',
                                                'PROCESS'  => 'sp-process',
                                                'REVISION' => 'sp-revision',
                                                'FINISH'   => 'sp-finish',
                                                'CANCEL'   => 'sp-cancel',
                                                'CANCELED' => 'sp-cancel',
                                            ];
                                        @endphp

                                        <!-- Step 1: Sample Request -->
                                        <div class="progress-step">
                                            <div class="progress-step-header">
                                                <div class="progress-step-icon {{ $sr ? ($sr->status === 'release' ? 'done' : ($sr->status === 'pending' ? 'active' : 'pending')) : 'pending' }}">
                                                    <i class="fa fa-file-text-o"></i>
                                                </div>
                                                <div class="progress-step-title">
                                                    <strong>Sample Request</strong>
                                                    @if($sr)
                                                        <span class="pstatus {{ $srBadgeMap[$sr->status] ?? 'sr-cancel' }} ml-2">{{ $sr->status_label }}</span>
                                                    @else
                                                        <span class="pstatus sr-cancel ml-2">Tidak Ada</span>
                                                    @endif
                                                </div>
                                                <div class="progress-step-date">
                                                    {{ $sr ? $sr->created_at->format('d/m/Y H:i') : '-' }}
                                                </div>
                                            </div>
                                            @if($sr)
                                            <div class="progress-step-body">
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <small class="text-muted">No. Request</small>
                                                        <div><strong>{{ $sr->no_request }}</strong></div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <small class="text-muted">Nama Produk</small>
                                                        <div><strong>{{ $sr->product_name }}</strong></div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <small class="text-muted">Brand</small>
                                                        <div>{{ $sr->brand->brand_name ?? '-' }}</div>
                                                    </div>
                                                </div>
                                                @if($sr->note_rnd)
                                                <div class="progress-note mt-2">
                                                    <i class="fa fa-comment-o text-info"></i>
                                                    <strong>Catatan R&D:</strong> {{ $sr->note_rnd }}
                                                </div>
                                                @endif
                                                @if($sr->note_marketing)
                                                <div class="progress-note mt-1">
                                                    <i class="fa fa-comment-o text-warning"></i>
                                                    <strong>Catatan Marketing:</strong> {{ $sr->note_marketing }}
                                                </div>
                                                @endif
                                            </div>
                                            @endif
                                        </div>

                                        <div class="progress-connector"></div>

                                        <!-- Step 2: Formula(s) -->
                                        @foreach($allFormulas as $f)
                                        @php
                                            $isCurrent    = $f->id === $formula->id;
                                            $spec         = $f->specification;
                                            $pctDone      = $f->total_percentage >= 100;
                                            $hasSpec      = $spec !== null;
                                            $hasProcedure = $f->procedures->count() > 0;
                                            $specStatusKey = $hasSpec ? strtoupper($spec->status) : null;
                                            $phases = $f->details->groupBy('phase')->map(fn($g) => $g->count());
                                        @endphp

                                        <div class="progress-step {{ $isCurrent ? 'current' : '' }}">
                                            <div class="progress-step-header">
                                                <div class="progress-step-icon {{ $f->status === 'release' ? 'done' : ($f->status === 'checking' ? 'active' : 'pending') }}">
                                                    <i class="fa fa-flask"></i>
                                                </div>
                                                <div class="progress-step-title">
                                                    <strong>Formulasi &mdash; {{ $f->formula_no }}</strong>
                                                    <span class="pstatus {{ $fBadgeMap[$f->status] ?? 'f-draft' }} ml-1">{{ $f->status_label }}</span>
                                                </div>
                                                <div class="progress-step-date">
                                                    {{ $f->trial_date ? $f->trial_date->format('d/m/Y') : $f->created_at->format('d/m/Y') }}
                                                </div>
                                            </div>

                                            <div class="progress-step-body">
                                                <div class="rnd-subcards">

                                                    {{-- Sub-card 1: Formulasi --}}
                                                    <div class="rnd-subcard">
                                                        <div class="rnd-subcard-title">
                                                            <i class="fa fa-flask"></i> Formulasi
                                                        </div>
                                                        <div class="rnd-subcard-body">
                                                            <div class="rnd-info-row">
                                                                <span class="rnd-label">Total %</span>
                                                                <span class="{{ $pctDone ? 'text-success' : 'text-warning' }}" style="font-weight:700;">
                                                                    {{ rtrim(rtrim(number_format($f->total_percentage, 2), '0'), '.') }}%
                                                                </span>
                                                            </div>
                                                            <div class="rnd-info-row">
                                                                <span class="rnd-label">Fase</span>
                                                                <span>
                                                                    @forelse($phases as $phase => $count)
                                                                        <span class="pstatus f-checking" style="font-size:10px;margin-right:3px;">{{ $phase }}: {{ $count }} bahan</span>
                                                                    @empty
                                                                        <span class="text-muted">-</span>
                                                                    @endforelse
                                                                </span>
                                                            </div>
                                                            @if($f->notes)
                                                            <div class="rnd-note">
                                                                <i class="fa fa-comment-o"></i> {{ $f->notes }}
                                                            </div>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    {{-- Sub-card 2: Spesifikasi Formulasi --}}
                                                    <div class="rnd-subcard">
                                                        <div class="rnd-subcard-title">
                                                            <i class="fa fa-list-alt"></i> Spesifikasi Formulasi
                                                            @if($hasSpec)
                                                                <span class="pstatus {{ $specBadgeMap[$specStatusKey] ?? 'sp-pending' }}" style="float:right;font-size:10px;">{{ $spec->status_label }}</span>
                                                            @else
                                                                <span class="pstatus sr-cancel" style="float:right;font-size:10px;">Belum Dibuat</span>
                                                            @endif
                                                        </div>
                                                        <div class="rnd-subcard-body">
                                                            @if($hasSpec)
                                                                <div class="rnd-info-row">
                                                                    <span class="rnd-label">Tgl Dev</span>
                                                                    <span>{{ $spec->dev_rnd_date ? $spec->dev_rnd_date->format('d/m/Y') : '-' }}</span>
                                                                </div>
                                                                @if($spec->note)
                                                                <div class="rnd-note">
                                                                    <i class="fa fa-comment-o"></i> {{ $spec->note }}
                                                                </div>
                                                                @elseif($specStatusKey === 'PENDING')
                                                                <div class="rnd-note" style="border-left-color:#f39c12;color:#856404;background:#fff8e1;">
                                                                    <i class="fa fa-exclamation-circle" style="color:#f39c12;"></i>
                                                                    Spesifikasi masih pending, R&D belum memberikan keterangan alasan pending.
                                                                </div>
                                                                @endif
                                                            @else
                                                                <div class="text-muted" style="font-size:12px;">Belum dibuat.</div>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    {{-- Sub-card 3: Prosedur Pembuatan --}}
                                                    <div class="rnd-subcard">
                                                        <div class="rnd-subcard-title">
                                                            <i class="fa fa-cogs"></i> Prosedur Pembuatan
                                                            @if($hasProcedure)
                                                                <span class="pstatus sp-finish" style="float:right;font-size:10px;">{{ $f->procedures->count() }} Step</span>
                                                            @else
                                                                <span class="pstatus sr-cancel" style="float:right;font-size:10px;">Belum Ada</span>
                                                            @endif
                                                        </div>
                                                        <div class="rnd-subcard-body">
                                                            @if($hasProcedure)
                                                                @foreach($f->procedures->take(3) as $proc)
                                                                <div class="rnd-proc-row">
                                                                    <span class="rnd-proc-step">{{ $proc->phase }}</span>
                                                                    <span class="rnd-proc-desc">{{ Str::limit($proc->description, 80) }}</span>
                                                                </div>
                                                                @endforeach
                                                                @if($f->procedures->count() > 3)
                                                                <div style="font-size:11px;color:#888;margin-top:4px;">+ {{ $f->procedures->count() - 3 }} step lainnya...</div>
                                                                @endif
                                                            @else
                                                                <div class="text-muted" style="font-size:12px;">Belum dibuat.</div>
                                                            @endif
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>
                                        @if(!$loop->last)<div class="progress-connector"></div>@endif
                                        @endforeach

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

/* Inciname popover */
.popover {
    max-width: 350px !important;
    width: 350px !important;
    border: none;
    box-shadow: 0 5px 25px rgba(0,0,0,0.2);
}
.popover-content {
    padding: 0;
    width: 350px;
}
.inci-info-btn {
    text-decoration: none;
    transition: all 0.3s;
}
.inci-info-btn:hover {
    transform: scale(1.2);
}
.badge-secondary { background-color: #6c757d; }
.badge-success { background-color: #28a745; }
.badge-danger { background-color: #dc3545; }
.badge-warning { background-color: #ffc107; color: #212529; }
.badge-info { background-color: #17a2b8; }

/* Progress Timeline */
.progress-step {
    position: relative;
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 0;
    overflow: hidden;
    margin-bottom: 0;
}
.progress-step.current {
    border-color: #007bff;
    box-shadow: 0 0 0 2px rgba(0,123,255,0.15);
}
.progress-step-header {
    display: flex;
    align-items: center;
    padding: 12px 16px;
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    gap: 12px;
}
.progress-step.current .progress-step-header {
    background: #e8f0fe;
}
.progress-step-icon {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
    color: #fff;
}
.progress-step-icon.done { background: #28a745; }
.progress-step-icon.active { background: #ffc107; color: #333; }
.progress-step-icon.pending { background: #adb5bd; }
.progress-step-title {
    flex: 1;
    font-size: 14px;
}
.progress-step-date {
    font-size: 11px;
    color: #888;
    white-space: nowrap;
}
.progress-step-body {
    padding: 14px 16px;
    font-size: 13px;
}
.progress-connector {
    width: 2px;
    height: 24px;
    background: #dee2e6;
    margin: 0 auto;
    position: relative;
}
.progress-connector::before {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    border-left: 6px solid transparent;
    border-right: 6px solid transparent;
    border-top: 7px solid #dee2e6;
    margin-left: -1px;
}
.progress-note {
    background: #f8f9fa;
    border-left: 3px solid #dee2e6;
    padding: 6px 10px;
    border-radius: 0 4px 4px 0;
    font-size: 12px;
    color: #555;
}
.ml-1 { margin-left: 4px; }
.ml-2 { margin-left: 8px; }
.mt-1 { margin-top: 6px; }
.mt-2 { margin-top: 10px; }
.font-weight-bold { font-weight: 700; }

/* Spec substep smaller */
.spec-substep { margin-left: 32px; border-style: dashed; }
.progress-connector.short { height: 14px; }

/* RnD Sub-cards inside formula step */
.rnd-subcards {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.rnd-subcard {
    flex: 1;
    min-width: 180px;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    overflow: hidden;
    background: #fff;
}
.rnd-subcard-title {
    background: #f4f6f8;
    padding: 6px 10px;
    font-size: 12px;
    font-weight: 700;
    color: #444;
    border-bottom: 1px solid #e0e0e0;
}
.rnd-subcard-body {
    padding: 8px 10px;
    font-size: 12px;
}
.rnd-info-row {
    display: flex;
    gap: 6px;
    margin-bottom: 4px;
    align-items: flex-start;
}
.rnd-label {
    color: #888;
    min-width: 55px;
    flex-shrink: 0;
}
.rnd-note {
    margin-top: 6px;
    background: #f8f9fa;
    border-left: 3px solid #adb5bd;
    padding: 4px 8px;
    font-size: 11px;
    color: #555;
    border-radius: 0 3px 3px 0;
}
.rnd-proc-row {
    display: flex;
    gap: 6px;
    margin-bottom: 3px;
    font-size: 11px;
    align-items: flex-start;
}
.rnd-proc-step {
    background: #e8f0fe;
    color: #1a56db;
    border-radius: 3px;
    padding: 1px 5px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
    flex-shrink: 0;
}
.rnd-proc-desc {
    color: #444;
    line-height: 1.4;
}

/* Custom status pills */
.pstatus {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.3px;
    color: #fff;
}
/* Sample Request statuses */
.sr-new      { background: #3498db; }
.sr-pending  { background: #f39c12; }
.sr-release  { background: #27ae60; }
.sr-reject   { background: #e74c3c; }
.sr-cancel   { background: #95a5a6; }
.sr-hold     { background: #8e44ad; }
/* Formula statuses */
.f-draft     { background: #7f8c8d; }
.f-checking  { background: #e67e22; }
.f-release   { background: #27ae60; }
.f-update    { background: #2980b9; }
/* Spec statuses */
.sp-pending  { background: #17a2b8; }
.sp-process  { background: #fd7e14; color:#fff; }
.sp-revision { background: #e67e22; }
.sp-finish   { background: #27ae60; }
.sp-cancel   { background: #95a5a6; }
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

    // ── Spesifikasi tab: INCINAME breakdown ─────────────────────────────
    var spesifikasiTab = $('#spesifikasi');

    spesifikasiTab.find('[data-toggle="popover"]').popover({
        html: true,
        container: 'body',
        trigger: 'hover',
        template: '<div class="popover" role="tooltip"><div class="arrow"></div><div class="popover-content"></div></div>'
    });

    var inciColors = [
        '#fff3cd','#d4edda','#d1ecf1','#f8d7da','#e2d9f3',
        '#fde8d8','#d6eaf8','#d5f5e3','#fef9e7','#f9ebea'
    ];

    var breakdownBody = spesifikasiTab.find('#breakdown-body');

    function highlightDuplicates($tbody) {
        var inciCount = {};
        $tbody.find('tr').each(function() {
            var name = $(this).data('inci-name');
            if (name) inciCount[name] = (inciCount[name] || 0) + 1;
        });

        var colorMap = {};
        var colorIdx = 0;
        $.each(inciCount, function(name, count) {
            if (count > 1) {
                colorMap[name] = inciColors[colorIdx % inciColors.length];
                colorIdx++;
            }
        });

        $tbody.find('tr').each(function() {
            var name = $(this).data('inci-name');
            $(this).find('td').css('background-color', '');
            if (name && colorMap[name]) {
                $(this).find('td').each(function() {
                    if (!$(this).hasClass('conversion-cell')) {
                        $(this).css('background-color', colorMap[name]);
                    }
                });
                $(this).find('td').eq(2).css({ 'background-color': colorMap[name], 'font-weight': 'bold' });
            }
        });
    }

    (function flattenTable() {
        var $tbody = breakdownBody;
        var currentBahanHtml = '';

        $tbody.find('tr').each(function() {
            var $tr = $(this);
            var $bahanTd = $tr.find('td[rowspan]');
            if ($bahanTd.length) {
                currentBahanHtml = $bahanTd.removeAttr('rowspan')[0].outerHTML;
            } else {
                var $noTd = $tr.find('td:first');
                $noTd.after($(currentBahanHtml));
            }
        });
    })();

    var ingredientBorderColors = [
        '#3498db','#e74c3c','#2ecc71','#9b59b6','#f39c12',
        '#1abc9c','#e67e22','#34495e','#c0392b','#16a085'
    ];

    function highlightSameIngredient($tbody) {
        $tbody.find('tr td:nth-child(2)').css('border-left', '');

        var ingCount = {};
        $tbody.find('tr').each(function() {
            var name = $(this).data('ingredient-name');
            if (name) ingCount[name] = (ingCount[name] || 0) + 1;
        });

        var ingColorMap = {};
        var idx = 0;
        $.each(ingCount, function(name, count) {
            if (count > 1) {
                ingColorMap[name] = ingredientBorderColors[idx % ingredientBorderColors.length];
                idx++;
            }
        });

        $tbody.find('tr').each(function() {
            var name = $(this).data('ingredient-name');
            $(this).find('td').css('border-left', '');
            $(this).find('td:nth-child(2)').css('border-left', '');

            if (name && ingColorMap[name]) {
                var color = ingColorMap[name];
                $(this).find('td').first().css('border-left', '4px solid ' + color);
                $(this).find('td:nth-child(2)').css({
                    'border-left': '4px solid ' + color,
                    'background-color': 'rgba(' + hexToRgb(color) + ',0.07)'
                });
            }
        });
    }

    function hexToRgb(hex) {
        var r = parseInt(hex.slice(1,3),16);
        var g = parseInt(hex.slice(3,5),16);
        var b = parseInt(hex.slice(5,7),16);
        return r+','+g+','+b;
    }

    highlightDuplicates(breakdownBody);
    highlightSameIngredient(breakdownBody);

    var originalOrder = breakdownBody.find('tr').get().map(function(row, i) {
        return { row: row, index: i };
    });

    function applyOrder(rows) {
        breakdownBody.empty();
        var no = 1;
        $.each(rows, function(i, row) {
            $(row).find('td:first').text(no++);
            breakdownBody.append(row);
        });
        highlightDuplicates(breakdownBody);
        highlightSameIngredient(breakdownBody);
    }

    spesifikasiTab.find('#select-view-mode-inciname').on('change', function() {
        var mode = $(this).val();
        if (mode === 'rnd') {
            applyOrder(originalOrder.map(function(o) { return o.row; }));
        } else {
            var rows = breakdownBody.find('tr').get();
            rows.sort(function(a, b) {
                var valA = parseFloat($(a).data('conversion')) || 0;
                var valB = parseFloat($(b).data('conversion')) || 0;
                if (valB !== valA) return valB - valA;
                var nameA = ($(a).data('inci-name') || '').toString();
                var nameB = ($(b).data('inci-name') || '').toString();
                return nameA.localeCompare(nameB);
            });
            applyOrder(rows);
        }
    });
});
</script>
@endpush