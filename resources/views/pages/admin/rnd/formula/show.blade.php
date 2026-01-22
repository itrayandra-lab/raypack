@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Status Alert -->
        @if($formula->status === 'draft')
            <div class="alert alert-secondary alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-edit"></i> Status: Draft</h4>
                <p>Formulasi masih dalam tahap draft. Anda bisa mengedit dan menambahkan komposisi bahan.</p>
            </div>
        @elseif($formula->status === 'in_progress')
            <div class="alert alert-warning alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-clock-o"></i> Status: Sedang Dikerjakan</h4>
                <p>Formulasi sedang dalam proses pengerjaan. Pastikan semua komposisi sudah lengkap sebelum menyelesaikan.</p>
            </div>
        @elseif($formula->status === 'completed')
            <div class="alert alert-info alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-check-circle"></i> Status: Selesai</h4>
                <p>Formulasi telah selesai. Anda bisa membuat trial baru jika diperlukan.</p>
            </div>
        @elseif($formula->status === 'approved')
            <div class="alert alert-success alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-thumbs-up"></i> Status: Disetujui</h4>
                <p><strong>Formulasi telah disetujui!</strong> Formulasi ini siap untuk produksi.</p>
            </div>
        @elseif($formula->status === 'rejected')
            <div class="alert alert-danger alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-times-circle"></i> Status: Ditolak</h4>
                <p>Formulasi ditolak. Silakan buat trial baru dengan perbaikan yang diperlukan.</p>
            </div>
        @endif
        
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $formula->formula_no }}</h3>
            </div>
            <div class="panel-body">
                <!-- Action Buttons -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="pull-right">
                            @if(in_array($formula->status, ['draft', 'in_progress']))
                                <a href="{{ route('formulas.edit', $formula->id) }}" class="btn btn-warning btn-sm">
                                    <i class="fa fa-edit"></i> Edit Formulasi
                                </a>
                            @endif
                            <a href="{{ route('formulas.create-trial', $formula->id) }}" class="btn btn-primary btn-sm">
                                <i class="fa fa-plus"></i> Buat Trial Baru
                            </a>
                            <a href="{{ route('formulas.index') }}" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                        <div class="clearfix"></div>
                        <hr>
                    </div>
                </div>

                <!-- Formula Information -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Formulasi</h4>
                        <hr>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>No. Formulasi</strong></td>
                                <td>{{ $formula->formula_no }}</td>
                            </tr>
                            <tr>
                                <td><strong>Trial / Sequence</strong></td>
                                <td>Trial {{ $formula->trial_no }} | Seq {{ $formula->sequence_no }}</td>
                            </tr>
                            <tr>
                                <td><strong>Sample Request</strong></td>
                                <td>{{ $formula->sampleRequest->no_request ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Customer</strong></td>
                                <td>{{ $formula->customer->nama_customer ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Nama Produk</strong></td>
                                <td>{{ $formula->product_name }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>Tanggal Formulasi</strong></td>
                                <td>{{ $formula->trial_date->format('d/m/Y') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Netto</strong></td>
                                <td>{{ $formula->netto }} {{ $formula->unit }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Persentase</strong></td>
                                <td>
                                    <span class="{{ $formula->total_percentage == 100 ? 'text-success' : 'text-warning' }}">
                                        <strong>{{ $formula->total_percentage }}%</strong>
                                    </span>
                                    @if($formula->total_percentage != 100)
                                        <small class="text-muted">(Belum 100%)</small>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Status</strong></td>
                                <td>
                                    <span class="badge {{ $formula->status_color }}">{{ $formula->status_label }}</span>
                                </td>
                            </tr>
                        </table>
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
                            <label><strong>Sales (Marketing):</strong></label>
                            <p>{{ $formula->sales->name ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label><strong>Formulator:</strong></label>
                            <p>{{ $formula->formulator->name ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label><strong>Operator:</strong></label>
                            <p>{{ $formula->operator->name ?? '-' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Formula Composition -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-flask"></i> Komposisi Formula</h4>
                        <hr>
                    </div>
                </div>

                @if($formula->details->count() > 0)
                    @php
                        $phases = $formula->details->groupBy('phase');
                    @endphp
                    
                    @foreach($phases as $phase => $details)
                        <div class="row">
                            <div class="col-md-12">
                                <h5 class="text-info"><i class="fa fa-circle"></i> Fase {{ $phase }}</h5>
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>No</th>
                                                <th>Bahan Baku</th>
                                                <th>Fungsi</th>
                                                <th>Persentase (%)</th>
                                                <th>Jumlah Ditimbang ({{ $formula->unit }})</th>
                                                <th>Waktu Input</th>
                                                <th>Catatan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($details as $index => $detail)
                                                <tr>
                                                    <td>{{ $index + 1 }}</td>
                                                    <td>{{ $detail->ingredientMaster->name ?? '-' }}</td>
                                                    <td>{{ $detail->function->function_name ?? '-' }}</td>
                                                    <td class="text-right">{{ $detail->percentage }}</td>
                                                    <td class="text-right">{{ $detail->quantity_weighted }}</td>
                                                    <td>{{ $detail->logged_at->format('d/m/Y H:i:s') }}</td>
                                                    <td>{{ $detail->note_change ?? '-' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr class="bg-light">
                                                <th colspan="3">Subtotal Fase {{ $phase }}</th>
                                                <th class="text-right">{{ $details->sum('percentage') }}%</th>
                                                <th class="text-right">{{ $details->sum('quantity_weighted') }} {{ $formula->unit }}</th>
                                                <th colspan="2"></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                    
                    <!-- Total Summary -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h5><strong>Total Keseluruhan:</strong></h5>
                                        </div>
                                        <div class="col-md-3 text-right">
                                            <h5><strong>{{ $formula->total_percentage }}%</strong></h5>
                                        </div>
                                        <div class="col-md-3 text-right">
                                            <h5><strong>{{ $formula->details->sum('quantity_weighted') }} {{ $formula->unit }}</strong></h5>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="row">
                        <div class="col-md-12">
                            <div class="alert alert-warning">
                                <i class="fa fa-exclamation-triangle"></i> Belum ada komposisi bahan yang ditambahkan.
                                @if(in_array($formula->status, ['draft', 'in_progress']))
                                    <a href="{{ route('formulas.edit', $formula->id) }}" class="btn btn-warning btn-sm">
                                        <i class="fa fa-plus"></i> Tambah Komposisi
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Notes -->
                @if($formula->notes)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-comments"></i> Catatan</h4>
                        <hr>
                        <div class="alert alert-info">
                            {{ $formula->notes }}
                        </div>
                    </div>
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
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Formula show page loaded successfully
    console.log('Formula detail page loaded');
});
</script>
@endpush