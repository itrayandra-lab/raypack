@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $prod = $item->production;
    $mixing = $item->mixing;
    $uomSymbol = $prod?->uom?->symbol ?? 'gr';

    $fillingStatusLabels = [
        'draft'    => ['label' => 'DRAFT',    'class' => 'label-default'],
        'proses'   => ['label' => 'PROSES',   'class' => 'label-warning'],
        'pending'  => ['label' => 'PENDING',  'class' => 'label-info'],
        'check_qc' => ['label' => 'CHECK QC', 'class' => 'label-primary'],
        'revisi'   => ['label' => 'REVISI',   'class' => 'label-warning'],
        'selesai'  => ['label' => 'SELESAI',  'class' => 'label-success'],
    ];

    $ruahanTerpakai = $filling ? ($filling->berat_ruahan ?? 0) - ($filling->sisa_ruahan ?? 0) : 0;
    $kemasanTerpakai = $filling ? ($filling->kemasan_masuk ?? 0) - ($filling->sisa_kemasan ?? 0) : 0;
    $totalHandoverQty = $filling ? $filling->handovers->sum('qty') : 0;
    $totalHandoverBox = $filling && $filling->metode_transfer === 'box' ? $filling->handovers->count() : 0;
    $totalDiterima = $filling ? $filling->handovers->where('status', 'diterima')->sum('qty') : 0;
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $pageTitle }}</h3>
            </div>
            <div class="panel-body">

                <a href="{{ route('ppic.filling.index') }}" class="btn btn-default" style="margin-bottom:15px;">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
                <button onclick="window.print()" class="btn btn-success" style="margin-bottom:15px;">
                    <i class="fa fa-print"></i> Print
                </button>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif

                {{-- Info Produksi & Produk --}}
                <div class="panel panel-info">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produksi &amp; Produk</h4></div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">No. Batch</th><td><strong>{{ $item->batch_no ?? '-' }}</strong></td></tr>
                                    <tr><th>Produk</th><td>{{ $prod?->product?->brand?->brand_name ?? '' }} {{ $prod?->product?->name ?? '-' }}</td></tr>
                                    <tr><th>No. Formula</th><td>{{ $prod?->formula?->formula_no ?? '-' }}</td></tr>
                                    <tr><th>Netto Label</th><td>{{ $fmt($prod?->netto ?? 0) }} {{ $uomSymbol }}</td></tr>
                                    <tr><th>No. Produksi</th><td>{{ $prod?->production_no ?? '-' }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Total Produksi</th><td>{{ $fmt($prod?->total_production ?? 0) }} {{ $uomSymbol }}</td></tr>
                                    <tr><th>Qty Produksi</th><td>{{ $fmt($prod?->qty_production ?? 0) }} pcs</td></tr>
                                    <tr><th>Tanggal Produksi</th><td>{{ $prod?->created_at ? date('d/m/Y', strtotime($prod->created_at)) : '' }}</td></tr>
                                    <tr><th>Mesin</th><td>{{ $prod?->machine?->machine_name ?? '' }}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Laporan Proses Filling --}}
                <div class="panel panel-warning">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-tint"></i> Laporan Proses Filling</h4></div>
                    <div class="panel-body">
                        @php $fsl = $fillingStatusLabels[$filling?->status ?? 'draft'] ?? $fillingStatusLabels['draft']; @endphp

                        {{-- A. Setup Filling --}}
                        <h5 style="border-bottom:2px solid #f0ad4e;padding-bottom:5px;">A. Setup Filling</h5>
                        <div class="row">
                            <div class="col-md-4">
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">Status</th><td><span class="label {{ $fsl['class'] }}">{{ $fsl['label'] }}</span></td></tr>
                                    <tr><th>Operator</th><td>{{ $filling?->operators_text ?? '' }}</td></tr>
                                    <tr><th>Mesin Filling</th><td>{{ $filling?->mesin_filling ?? '-' }}</td></tr>
                                    <tr><th>Metode Transfer</th><td>{{ strtoupper($filling?->metode_transfer ?? '-') }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-4">
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">Netto Label</th><td>{{ $filling ? $fmt($filling->netto_label ?? 0) . ' ' . $uomSymbol : '' }}</td></tr>
                                    <tr><th>Netto Target Filling</th><td>{{ $filling && $filling->netto_target ? $fmt($filling->netto_target) . ' ' . ($filling->metode_ukur ?? 'ml') : '' }}</td></tr>
                                    <tr><th>Toleransi</th><td>{{ $filling && $filling->toleransi ? '&plusmn; ' . $fmt($filling->toleransi) . ' ' . ($filling->metode_ukur ?? 'ml') : '' }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-4">
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">Waktu Mulai</th><td>{{ $filling?->started_at ? date('d/m/Y H:i', strtotime($filling->started_at)) : '' }}</td></tr>
                                    <tr><th>Waktu Selesai</th><td>{{ $filling?->completed_at ? date('d/m/Y H:i', strtotime($filling->completed_at)) : '' }}</td></tr>
                                    <tr><th>Durasi Efektif</th>
                                        <td>
                                            @if($effectiveSeconds > 0)
                                                @php $h = floor($effectiveSeconds / 3600); $m = floor(($effectiveSeconds % 3600) / 60); @endphp
                                                {{ $h }} jam {{ $m }} menit
                                                @if($pendingCount > 0) <small class="text-muted">({{ $pendingCount }}x pending)</small> @endif
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        {{-- B. Informasi Ruahan & Kemasan --}}
                        <h5 style="border-bottom:2px solid #f0ad4e;padding-bottom:5px;margin-top:20px;">B. Informasi Ruahan &amp; Kemasan</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Batch Ruahan</th><td>{{ $filling?->batch_ruahan ?? '' }}</td></tr>
                                    <tr><th>Berat Ruahan Diterima</th><td>{{ $filling && $filling->berat_ruahan ? $fmt($filling->berat_ruahan) . ' ' . $uomSymbol : '' }}</td></tr>
                                    <tr><th>Ruahan Terpakai</th><td>{{ $fmt($ruahanTerpakai) }} {{ $uomSymbol }}</td></tr>
                                    <tr><th>Sisa Ruahan</th><td>{{ $filling && $filling->sisa_ruahan ? $fmt($filling->sisa_ruahan) . ' ' . $uomSymbol : '' }}</td></tr>
                                    <tr><th>Losses</th><td>{{ $filling && $filling->losses ? $fmt($filling->losses) . ' ' . $uomSymbol : '' }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Kemasan Masuk</th><td>{{ $filling && $filling->kemasan_masuk ? number_format($filling->kemasan_masuk, 0, ',', '.') . ' pcs' : '0 pcs' }}</td></tr>
                                    <tr><th>Kemasan Terpakai</th><td>{{ $kemasanTerpakai }} pcs</td></tr>
                                    <tr><th>Sisa Kemasan</th><td>{{ $filling?->sisa_kemasan ?? '0' }} pcs</td></tr>
                                </table>
                            </div>
                        </div>

                        {{-- C. Output Produksi --}}
                        <h5 style="border-bottom:2px solid #f0ad4e;padding-bottom:5px;margin-top:20px;">C. Output Produksi</h5>
                        <div class="row">
                            <div class="col-md-4">
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">Hasil Filling</th><td><strong>{{ $filling?->filling_output_qty ? number_format($filling->filling_output_qty, 0, ',', '.') : '0' }} pcs</strong></td></tr>
                                </table>
                            </div>
                            <div class="col-md-4">
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">Reject Filling</th><td><strong>{{ $filling && $filling->rejects->count() ? number_format($filling->rejects->sum('qty'), 0, ',', '.') : '0' }} pcs</strong></td></tr>
                                </table>
                            </div>
                            <div class="col-md-4">
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">Total Losses</th><td><strong>{{ $filling && $filling->losses !== null ? $fmt($filling->losses) . ' gr' : '0 gr' }}</strong></td></tr>
                                </table>
                            </div>
                        </div>

                        {{-- D. Penyerahan ke Sekunder --}}
                        <h5 style="border-bottom:2px solid #f0ad4e;padding-bottom:5px;margin-top:20px;">D. Penyerahan ke Sekunder</h5>
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    @if($filling && $filling->metode_transfer === 'box')
                                    <th>No Box</th>
                                    @else
                                    <th>Jam</th>
                                    @endif
                                    <th>Qty</th>
                                    <th>Status</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($filling && $filling->handovers->count())
                                    @foreach($filling->handovers as $ho)
                                    <tr>
                                        @if($filling->metode_transfer === 'box')
                                        <td>{{ $ho->box_no ?? '-' }}</td>
                                        @else
                                        <td>{{ $ho->jam_kirim ? $ho->jam_kirim->format('H:i') : '-' }}</td>
                                        @endif
                                        <td>{{ number_format($ho->qty, 0, ',', '.') }} pcs</td>
                                        <td>
                                            @if($ho->status === 'menunggu_sekunder')
                                                <span class="label label-warning">Menunggu Sekunder</span>
                                            @else
                                                <span class="label label-success">Diterima</span>
                                            @endif
                                        </td>
                                        <td>{{ $ho->catatan ?? '-' }}</td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr><td colspan="4" class="text-center text-muted">Belum ada penyerahan</td></tr>
                                @endif
                            </tbody>
                        </table>
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Total Diserahkan</th><td>{{ number_format($totalHandoverQty, 0, ',', '.') }} pcs</td></tr>
                                    @if($filling && $filling->metode_transfer === 'box')
                                    <tr><th>Jumlah Box</th><td>{{ $totalHandoverBox }} box</td></tr>
                                    @endif
                                    <tr><th>Diterima Sekunder</th><td>{{ number_format($totalDiterima, 0, ',', '.') }} pcs</td></tr>
                                </table>
                            </div>
                        </div>

                        {{-- E. Kemasan Reject --}}
                        <h5 style="border-bottom:2px solid #f0ad4e;padding-bottom:5px;margin-top:20px;">E. Kemasan Reject</h5>
                        @if($filling && $filling->rejects && $filling->rejects->count())
                        <table class="table table-bordered table-striped">
                            <thead><tr><th>No</th><th>Nama Kemasan</th><th>Jumlah</th><th>Keterangan</th></tr></thead>
                            <tbody>
                                @foreach($filling->rejects as $i => $reject)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $reject->kemasan_name }}</td>
                                    <td>{{ $reject->qty }} pcs</td>
                                    <td>{{ $reject->notes ?? '' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-muted" style="margin-top:5px;"><em>Belum ada data reject.</em></p>
                        @endif

                        {{-- F. Sampling Netto Aktual --}}
                        <h5 style="border-bottom:2px solid #f0ad4e;padding-bottom:5px;margin-top:20px;">F. Sampling Netto Aktual</h5>
                        @if($filling && $filling->samples && $filling->samples->count())
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered table-striped">
                                    <thead><tr><th>Sample</th><th>Netto Aktual ({{ $filling->metode_ukur ?? 'ml' }})</th></tr></thead>
                                    <tbody>
                                        @foreach($filling->samples as $sample)
                                        <tr><td class="text-center">{{ $sample->sample_no }}</td><td class="text-center">{{ $fmt($sample->netto_aktual) }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Jumlah Sampel</th><td>{{ $filling->samples->count() }}</td></tr>
                                    <tr><th>Rata-rata (Average Fill)</th><td><strong>{{ $avgFill ? $fmt($avgFill) . ' ' . ($filling->metode_ukur ?? 'ml') : '-' }}</strong></td></tr>
                                    <tr><th>Nilai Minimum</th><td>{{ $minFill ? $fmt($minFill) . ' ' . ($filling->metode_ukur ?? 'ml') : '-' }}</td></tr>
                                    <tr><th>Nilai Maksimum</th><td>{{ $maxFill ? $fmt($maxFill) . ' ' . ($filling->metode_ukur ?? 'ml') : '-' }}</td></tr>
                                    @if($filling->netto_target && $filling->toleransi)
                                    @php
                                        $toleransiLower = (float)$filling->netto_target - (float)$filling->toleransi;
                                        $toleransiUpper = (float)$filling->netto_target + (float)$filling->toleransi;
                                        $avgPass = $avgFill && $avgFill >= $toleransiLower && $avgFill <= $toleransiUpper;
                                    @endphp
                                    <tr>
                                        <th>Target Filling</th>
                                        <td>{{ $fmt($filling->netto_target) }} {{ $filling->metode_ukur ?? 'ml' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Toleransi</th>
                                        <td>{{ $fmt($toleransiLower) }} - {{ $fmt($toleransiUpper) }} {{ $filling->metode_ukur ?? 'ml' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Status</th>
                                        <td>
                                            @if($avgPass)
                                            <span class="label label-success">OK</span>
                                            @else
                                            <span class="label label-danger">NG</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                        @else
                        <p class="text-muted" style="margin-top:5px;"><em>Belum ada data sampling netto.</em></p>
                        @endif

                        {{-- G. Verifikasi QC --}}
                        <h5 style="border-bottom:2px solid #f0ad4e;padding-bottom:5px;margin-top:20px;">G. Verifikasi QC</h5>
                        @if($filling?->qc)
                        <div class="alert alert-{{ $filling->qc->status === 'sesuai' ? 'success' : 'danger' }}">
                            <strong>Hasil Verifikasi:</strong>
                            @if($filling->qc->status === 'sesuai') <span class="label label-success">SESUAI</span>
                            @else <span class="label label-danger">TIDAK SESUAI</span>
                            @endif
                            @if($filling->qc->catatan) <br><em>{{ $filling->qc->catatan }}</em> @endif
                            <br><small>oleh {{ $filling->qc->checker?->name ?? '' }} pada {{ $filling->qc->checked_at ? date('d/m/Y H:i', strtotime($filling->qc->checked_at)) : '' }}</small>
                        </div>
                        @else
                        <p class="text-muted" style="margin-top:5px;"><em>Belum ada verifikasi QC.</em></p>
                        @endif

                        {{-- H. Catatan --}}
                        <h5 style="border-bottom:2px solid #f0ad4e;padding-bottom:5px;margin-top:20px;">H. Catatan</h5>
                        @if($filling?->catatan)
                        <div class="well well-sm">{{ $filling->catatan }}</div>
                        @else
                        <p class="text-muted" style="margin-top:5px;"><em>Tidak ada catatan.</em></p>
                        @endif

                        {{-- Action Buttons --}}
                        @if($filling && $filling->status === 'check_qc')
                        <a href="{{ route('ppic.filling.qc-show', $item->id) }}" class="btn btn-primary" style="margin-top:10px;"><i class="fa fa-check"></i> Verifikasi QC</a>
                        @endif
                        @if(!$filling || ($filling->status !== 'selesai' && $filling->status !== 'check_qc'))
                        <a href="{{ route('ppic.filling.show', $item->id) }}" class="btn btn-warning" style="margin-top:10px;"><i class="fa fa-pencil"></i> Lanjutkan Proses</a>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
