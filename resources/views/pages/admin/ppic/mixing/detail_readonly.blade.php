@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $prod = $item->production;
    $check = $prod?->check;
    $poItem = $check?->poItem;
    $uomSymbol = $check?->uom?->symbol ?? 'gr';
    $spec = $check?->formula?->specification;
    $qcItems = $mixing && $mixing->qc ? $mixing->qc->items->keyBy('point_pengecekan') : collect();
    $mixingProcessStatus = [
        'draft'    => 'DRAFT',
        'proses'   => 'PROSES',
        'pending'  => 'PENDING',
        'check_qc' => 'SELESAI',
        'revisi'   => 'SELESAI',
        'diterima' => 'SELESAI',
        'ditolak'  => 'SELESAI',
    ];
    $mixingProcessClass = [
        'draft'    => 'label-default',
        'proses'   => 'label-warning',
        'pending'  => 'label-info',
        'check_qc' => 'label-success',
        'revisi'   => 'label-success',
        'diterima' => 'label-success',
        'ditolak'  => 'label-success',
    ];
    $qcStatus = [
        'check_qc' => ['label' => 'CHECK QC',  'class' => 'label-primary'],
        'revisi'   => ['label' => 'REVISI',    'class' => 'label-warning'],
        'diterima' => ['label' => 'DITERIMA',  'class' => 'label-success'],
        'ditolak'  => ['label' => 'DITOLAK',   'class' => 'label-danger'],
    ];
    $ms = $mixingProcessStatus[$mixing?->status ?? 'draft'] ?? 'DRAFT';
    $msc = $mixingProcessClass[$mixing?->status ?? 'draft'] ?? 'label-default';
    $showQc = in_array($mixing?->status, ['check_qc', 'revisi', 'diterima', 'ditolak']);
    $qs = $showQc ? ($qcStatus[$mixing->status] ?? null) : null;
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <a href="{{ route('ppic.mixing.index') }}" class="btn btn-default" style="margin-bottom:15px;">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
                <button onclick="window.print()" class="btn btn-success" style="margin-bottom:15px;">
                    <i class="fa fa-print"></i> Print
                </button>

                {{-- Info Produksi & Produk --}}
                <div class="panel panel-info">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produksi &amp; Produk</h4></div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">No. Batch</th><td><strong>{{ $item->batch_no }}</strong></td></tr>
                                    <tr><th>Produk</th><td>@if($poItem && $poItem->product){{ $poItem->product->brand->brand_name ?? '' }} {{ $poItem->product->name }}@else-@endif</td></tr>
                                    <tr><th>No. Formula</th><td>{{ $check?->formula?->formula_no ?? '-' }}</td></tr>
                                    <tr><th>Netto</th><td>{{ $fmt($prod?->netto ?? 0) }} {{ $uomSymbol }}</td></tr>
                                    <tr><th>Status Mixing</th><td><span class="label {{ $msc }}">{{ $ms }}</span> @if($showQc && $qs) <span class="label {{ $qs['class'] }}">QC: {{ $qs['label'] }}</span> @endif</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Total Produksi</th><td>{{ $fmt($prod?->total_production ?? 0) }} {{ $uomSymbol }}</td></tr>
                                    <tr><th>Qty Produksi</th><td>{{ $fmt($prod?->qty_production ?? 0) }} pcs</td></tr>
                                    <tr><th>Tanggal Mixing</th><td>{{ $mixing?->started_at ? date('d/m/Y H:i', strtotime($mixing->started_at)) : '-' }}</td></tr>
                                    <tr><th>Mesin</th><td>{{ $item->machine?->machine_name ?? $prod?->machine?->machine_name ?? '-' }}</td></tr>
                                    <tr><th>Operator Mixing</th><td>{{ $mixing?->operator?->name ?? '-' }}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Formulasi --}}
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title">Formulasi</h4></div>
                    <div class="panel-body">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>No</th><th>Fase</th><th>Nama Bahan</th><th>Persentase</th>
                                    <th>No. Batch BB</th><th>Qty Dibutuhkan</th><th>Qty Ditimbang</th><th>Status Mixing</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($formulaDetails as $i => $fd)
                                @php
                                    $isMixed = $fd->is_checked;
                                @endphp
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $fd->phase ?? '-' }}</td>
                                    <td>{{ $fd->nama_bahan }}</td>
                                    <td>{{ $fd->persentase ? $fmt($fd->persentase) . '%' : '-' }}</td>
                                    <td>{{ $fd->batch_no }}</td>
                                    <td>{{ $fmt($fd->qty_dibutuhkan) }}</td>
                                    <td>{{ $fmt($fd->qty_ditimbang) }}</td>
                                    <td>{!! $isMixed ? '<span class="label label-success">Sudah Diterima</span>' : '<span class="label label-default">Belum</span>' !!}</td>
                                </tr>
                                @empty
                                <tr><td colspan="8" class="text-center text-muted">Tidak ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Prosedur --}}
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title">Prosedur Pengolahan</h4></div>
                    <div class="panel-body">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr><th>No</th><th>Prosedur Pengolahan</th><th>Hasil</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                @forelse($procedures as $i => $proc)
                                <tr>
                                    <td>{{ $proc->step_no }}</td>
                                    <td>{{ $proc->description }}</td>
                                    <td style="font-size:11px;">
                                        T = {{ $mixing->temp ?? '-' }}<br>
                                        t = {{ $mixing->waktu ?? '-' }}<br>
                                        V = {{ $mixing->speed ?? '-' }}
                                    </td>
                                    <td>{!! $proc->is_done ? '<span class="label label-success">Selesai</span>' : '<span class="label label-default">Belum</span>' !!}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted">Tidak ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>

                        @if($mixing && $mixing->tambahanProsedur->isNotEmpty())
                        <h5>Prosedur Tambahan / Perbaikan</h5>
                        <table class="table table-bordered">
                            <thead>
                                <tr><th>No</th><th>Tipe</th><th>Prosedur</th></tr>
                            </thead>
                            <tbody>
                                @foreach($mixing->tambahanProsedur as $tp)
                                <tr>
                                    <td>{{ $tp->step_no }}</td>
                                    <td><span class="label {{ $tp->type === 'tambah' ? 'label-success' : 'label-warning' }}">{{ $tp->type === 'tambah' ? 'Tambah' : 'Perbaiki' }}</span></td>
                                    <td>{{ $tp->description }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @endif
                    </div>
                </div>

                {{-- Bahan Baku Tambahan --}}
                @if($mixing && $mixing->tambahanBahanBaku->isNotEmpty())
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title">Bahan Baku Tambahan</h4></div>
                    <div class="panel-body">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr><th>No</th><th>Nama Bahan</th><th>No. Batch</th><th>Persentase</th><th>Qty Ditambahkan</th></tr>
                            </thead>
                            <tbody>
                                @foreach($mixing->tambahanBahanBaku as $i => $tb)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $tb->ingredientMaster?->name ?? '-' }}</td>
                                    <td>{{ $tb->batch_no ?? '-' }}</td>
                                    <td>{{ $tb->percentage ? number_format($tb->percentage, 2) . '%' : '-' }}</td>
                                    <td>{{ $fmt($tb->qty_added) }} gr</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                {{-- Spesifikasi Produk --}}
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title">Spesifikasi Produk</h4></div>
                    <div class="panel-body">
                        @php
                            $points = [
                                ['name' => 'Bentuk', 'standar' => $spec->form_types ?? ''],
                                ['name' => 'Warna', 'standar' => $spec->color ?? ''],
                                ['name' => 'Homogenitas', 'standar' => $spec->homogeneity ?? ''],
                                ['name' => 'Viscositas', 'standar' => $spec->viscosity_standard_rotor ?? ($spec->revs_standard ?? '')],
                                ['name' => 'pH', 'standar' => $spec->ph_standard ?? ''],
                                ['name' => 'Berat Jenis', 'standar' => $spec->density_standard ?? ''],
                                ['name' => 'Rotor visco/rpm', 'standar' => $spec->revs_standard ?? ''],
                                ['name' => 'Torq/Angle', 'standar' => $spec->angle_standard ?? ''],
                                ['name' => 'Bau', 'standar' => $spec->odor ?? ''],
                            ];
                        @endphp
                        @if($spec)
                        <table class="table table-bordered">
                            <thead>
                                <tr><th>No</th><th>Point Pengecekan</th><th>Standar</th><th>Hasil</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                @foreach($points as $i => $p)
                                @php $qi = $qcItems->get($p['name']); @endphp
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $p['name'] }}</td>
                                    <td>{{ $p['standar'] ?: '-' }}</td>
                                    <td>{{ $qi?->hasil ?? '-' }}</td>
                                    <td>
                                        @if($qi && $qi->status === 'sesuai')
                                            <span class="label label-success">Sesuai</span>
                                        @elseif($qi && $qi->status === 'tidak_sesuai')
                                            <span class="label label-danger">Tidak Sesuai</span>
                                        @else
                                            <span class="label label-default">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-muted">Tidak ada spesifikasi.</p>
                        @endif
                    </div>
                </div>

                {{-- Catatan --}}
                @if($mixing && $mixing->catatan->isNotEmpty())
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title">Catatan Produksi</h4></div>
                    <div class="panel-body">
                        @foreach($mixing->catatan->sortByDesc('created_at') as $cat)
                        <div class="well well-sm" style="margin-bottom:10px;">
                            <small class="text-muted">{{ $cat->created_at->format('d/m/Y H:i') }} oleh {{ $cat->creator?->name ?? '-' }}</small>
                            <p style="margin-top:5px;margin-bottom:0;white-space:pre-wrap;">{{ $cat->note }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- QC History --}}
                @if($qcHistory && $qcHistory->isNotEmpty())
                <div class="panel panel-success">
                    <div class="panel-heading"><h4 class="panel-title">Riwayat Pengecekan QC ({{ $qcHistory->count() }}x)</h4></div>
                    <div class="panel-body" style="padding:0;">
                        @foreach($qcHistory as $round)
                        @if($round->status === 'draft') @continue @endif
                        <div class="panel panel-{{ $round->status === 'diterima' ? 'success' : ($round->status === 'revisi' ? 'warning' : 'danger') }}" style="margin-bottom:0;border-radius:0;border-top:none;border-left:none;border-right:none;">
                            <div class="panel-heading" role="tab" style="cursor:pointer;border-radius:0;" data-toggle="collapse" data-target="#qc-round-{{ $round->qc_round }}" aria-expanded="false">
                                <strong>Round #{{ $round->qc_round }}</strong> &mdash;
                                No. QC: {{ $round->qc_no }} &mdash;
                                Status: <span class="label label-{{ $round->status === 'diterima' ? 'success' : ($round->status === 'revisi' ? 'warning' : 'danger') }}">{{ strtoupper($round->status) }}</span>
                                &mdash; {{ $round->checked_at ? date('d/m/Y H:i', strtotime($round->checked_at)) : '-' }}
                                <span class="pull-right"><i class="fa fa-chevron-down"></i></span>
                            </div>
                            <div id="qc-round-{{ $round->qc_round }}" class="collapse">
                                <div class="panel-body">
                                    <table class="table table-bordered" style="margin-bottom:8px;">
                                        <tr><th style="width:160px;">Quantity Sampel</th><td>{{ $fmt($round->quantity_sample ?? 0) }} {{ $round->uom ?? '-' }}</td></tr>
                                        <tr><th>Kondisi</th><td>{{ $round->kondisi ?? '-' }}</td></tr>
                                        <tr><th>Aging</th><td>{{ $round->aging ?? '-' }}</td></tr>
                                        <tr><th>Treatment</th><td>{{ $round->treatment ?? '-' }}</td></tr>
                                        <tr><th>Note</th><td>{{ $round->note ?? '-' }}</td></tr>
                                        @if($round->catatan)
                                        <tr><th>Catatan QC</th><td>{{ $round->catatan }}</td></tr>
                                        @endif
                                        <tr><th>Diperiksa Oleh</th><td>{{ $round->checker?->name ?? '-' }} {{ $round->checked_at ? '(' . $round->checked_at->format('d/m/Y H:i') . ')' : '' }}</td></tr>
                                    </table>

                                    @if($round->items->isNotEmpty())
                                    <h5>Detail Pengecekan</h5>
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr><th>No</th><th>Point Pengecekan</th><th>Standar</th><th>Hasil</th><th>Status</th></tr>
                                        </thead>
                                        <tbody>
                                            @foreach($round->items as $i => $qi)
                                            <tr>
                                                <td>{{ $i + 1 }}</td>
                                                <td>{{ $qi->point_pengecekan }}</td>
                                                <td>{{ $qi->standar ?? '-' }}</td>
                                                <td>
                                                    {{ $qi->hasil ?? '-' }}
                                                    @if(method_exists($qi, 'viscoSamples') && $qi->viscoSamples->isNotEmpty())
                                                    <button type="button" class="btn btn-xs btn-default" onclick='alert(<?php echo json_encode($qi->viscoSamples->map(function($vs) { $fmt = function($v) { $v = (float)$v; if ($v == (int)$v) return number_format($v, 0, ",", "."); return rtrim(rtrim(number_format($v, 3, ",", "."), "0"), ","); }; return "Rotor: " . $fmt($vs->rotor) . ", Revs: " . $fmt($vs->revs) . ", Angle: " . $fmt($vs->angle) . "%, Visko: " . $fmt($vs->visko) . " mPa.s"; })->implode("\n")); ?>)'>
                                                        <i class="fa fa-eye"></i> Detail Visco
                                                    </button>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($qi->status === 'sesuai')
                                                        <span class="label label-success">Sesuai</span>
                                                    @elseif($qi->status === 'tidak_sesuai')
                                                        <span class="label label-danger">Tidak Sesuai</span>
                                                    @else
                                                        <span class="label label-default">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                @php $canEdit = auth()->user()->can('ppic.produksi.update'); @endphp
                @if($mixing && $mixing->status === 'diterima' && $canEdit && !$mixing->berat_ruahan_aktual)
                <div style="margin-top:20px; padding:15px; border:2px dashed #4caf50; border-radius:8px; text-align:center;">
                    <h4 style="color:#4caf50; margin-top:0;"><i class="fa fa-check-circle"></i> QC Diterima</h4>
                    <p style="margin-bottom:15px;">Ruahan dari proses mixing ini siap untuk dikirim ke gudang ruahan.</p>
                    <button type="button" class="btn btn-success btn-lg" data-toggle="modal" data-target="#modalKirimRuahan">
                        <i class="fa fa-arrow-right"></i> Kirim ke Gudang Ruahan
                    </button>
                </div>

                {{-- Modal Input Berat Ruahan --}}
                <div class="modal fade" id="modalKirimRuahan" tabindex="-1" role="dialog">
                    <div class="modal-dialog" role="document">
                        <form method="POST" action="{{ route('ppic.mixing.kirim-gudang-ruahan', $item->id) }}">
                            @csrf
                            <div class="modal-content">
                                <div class="modal-header">
                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                    <h4 class="modal-title">Kirim Ruahan ke Gudang</h4>
                                </div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label>Batch Number</label>
                                        <p class="form-control-static"><strong>{{ $item->batch_no }}</strong></p>
                                    </div>
                                    <div class="form-group">
                                        <label>Berat Ruahan Aktual (gr) <span style="color:red;">*</span></label>
                                        <div class="input-group">
                                            <input type="text" name="berat_ruahan_aktual" class="form-control" placeholder="Masukkan berat ruahan" required style="text-align:right;">
                                            <span class="input-group-addon">gr</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Kirim ke Gudang</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                @elseif($mixing && $mixing->status === 'diterima' && $mixing->berat_ruahan_aktual)
                <div style="margin-top:20px; padding:15px; border:2px solid #4caf50; border-radius:8px; text-align:center; background:#f1f8e9;">
                    <h4 style="color:#4caf50; margin-top:0;"><i class="fa fa-check-circle"></i> Ruahan Sudah Dikirim ke Gudang</h4>
                    <p>Berat: <strong>{{ number_format((float)$mixing->berat_ruahan_aktual, 2, ',', '.') }} gr</strong></p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
@media print {
    .panel-heading { background: #f5f5f5 !important; -webkit-print-color-adjust: exact; }
    .label { -webkit-print-color-adjust: exact; }
    .btn { display: none !important; }
}
</style>
@endpush
