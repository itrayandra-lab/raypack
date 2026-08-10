@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $prod = $item->production;
    $check = $prod?->check ?? $prod?->poItems->first()?->check;
    $poItem = $check?->poItem;
    $canEdit = auth()->user()->can('ppic.produksi.update');
    $uomSymbol = $check?->uom?->symbol ?? 'gr';
    $prodUom = in_array($uomSymbol, ['kg', 'L']) ? $uomSymbol : 'gr';
    $spec = $formula?->specification;
    $qcItems = $mixing && $mixing->qc ? $mixing->qc->items->keyBy('point_pengecekan') : collect();
    $mixingProcessStatus = [
        'draft'     => 'Draft',
        'proses'    => 'Diproses',
        'pending'   => 'Ditunda',
        'check_qc'  => 'Selesai',
        'revisi'    => 'Revisi',
        'diterima'  => 'Selesai',
        'ditolak'   => 'Ditolak',
    ];
    $mixingProcessClass = [
        'draft'     => 'label-default',
        'proses'    => 'label-warning',
        'pending'   => 'label-info',
        'check_qc'  => 'label-success',
        'revisi'    => 'label-warning',
        'diterima'  => 'label-success',
        'ditolak'   => 'label-danger',
    ];
    $qcStatus = [
        'check_qc'  => ['label' => 'Cek QC',  'class' => 'label-primary'],
        'diterima'  => ['label' => 'Diterima',  'class' => 'label-success'],
    ];
    $ms = $mixingProcessStatus[$mixing?->status ?? 'draft'] ?? 'Draft';
    $msc = $mixingProcessClass[$mixing?->status ?? 'draft'] ?? 'label-default';
    $showQc = in_array($mixing?->status, ['check_qc', 'diterima']);
    $qs = $showQc ? ($qcStatus[$mixing->status] ?? null) : null;
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="overflow:hidden;">
                <h3 class="panel-title" style="display:inline-block; line-height:30px;">{{ $page }}</h3>
                <div style="float:right; line-height:30px;">
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-success"><i class="fa fa-print"></i> Print</button>
                    @if($canEdit && $mixing && in_array($mixing->status, ['proses', 'pending', 'revisi', 'check_qc']))
                        <a href="{{ route('ppic.mixing.show', $item->id) }}" class="btn btn-sm btn-warning"><i class="fa fa-edit"></i> Edit Data Mixing</a>
                    @endif
                </div>
            </div>
            <div class="panel-body">

                {{-- Info Produksi & Produk --}}
                <div class="panel panel-info">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produksi &amp; Produk</h4></div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">No. Batch</th><td><strong>{{ $item->batch_no }}</strong></td></tr>
                                    <tr><th>Produk</th><td>@if($product){{ $product->brand->brand_name ?? '' }} {{ $product->name }}@else-@endif</td></tr>
                                    <tr><th>No. Formula</th><td>{{ $formula?->formula_no ?? '-' }}</td></tr>
                                    <tr><th>Netto</th><td>{{ $fmt($prod?->netto ?? 0) }} {{ $uomSymbol }}</td></tr>
                                    <tr><th>Status Mixing</th><td><span class="label {{ $msc }}">{{ $ms }}</span> @if($showQc && $qs) <span class="label {{ $qs['class'] }}">QC: {{ $qs['label'] }}</span> @endif</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Total Produksi</th><td>{{ $fmt($prod?->total_production ?? 0) }} {{ $prodUom }}</td></tr>
                                    <tr><th>Waktu Pengerjaan</th><td>
                                        @php
                                            $durasiSiklus = $mixing ? $mixing->durasiPerSiklus() : [];
                                            $fmtDurasi = function ($seconds) {
                                                $dm = (int) round($seconds / 60);
                                                $h = intdiv($dm, 60);
                                                $m = $dm % 60;
                                                return ($h > 0 ? $h . ' jam ' : '') . $m . ' menit';
                                            };
                                        @endphp
                                        @if(count($durasiSiklus) === 0)
                                            -
                                        @else
                                            {{ $fmtDurasi(array_sum($durasiSiklus)) }}
                                        @endif
                                    </td>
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
                                    <th>No. Batch BB</th><th>Qty Dibutuhkan ({{ $prodUom }})</th><th>Qty Ditimbang ({{ $prodUom }})</th><th>Status Mixing</th>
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
                                @php $ps = $proc->procedure_status ?? 'pending'; @endphp
                                <tr>
                                    <td>{{ $proc->step_no }}</td>
                                    <td>{{ $proc->description }}</td>
                                    <td>
                                        @if($proc->temp !== null || $proc->waktu !== null || $proc->speed !== null)
                                            <table class="table table-condensed" style="margin-bottom:0;">
                                                <tr>
                                                    <td class="text-muted" style="border:none;padding:1px 4px;width:100px;">Temperatur</td>
                                                    <td style="border:none;padding:1px 4px;text-align:right;font-weight:600;white-space:nowrap;">{{ $proc->temp !== null ? $fmt($proc->temp) : '-' }} °C</td>
                                                </tr>
                                                <tr>
                                                    <td class="text-muted" style="border:none;padding:1px 4px;">Waktu</td>
                                                    <td style="border:none;padding:1px 4px;text-align:right;font-weight:600;white-space:nowrap;">{{ $proc->waktu !== null ? $fmt($proc->waktu) : '-' }} menit</td>
                                                </tr>
                                                <tr>
                                                    <td class="text-muted" style="border:none;padding:1px 4px;">Kecepatan</td>
                                                    <td style="border:none;padding:1px 4px;text-align:right;font-weight:600;white-space:nowrap;">{{ $proc->speed !== null ? $fmt($proc->speed) : '-' }} rpm</td>
                                                </tr>
                                            </table>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td style="white-space:nowrap;">
                                        @if($ps === 'done' || $proc->is_done)
                                            <span class="label label-success">Selesai</span>
                                        @elseif($ps === 'in_progress')
                                            <span class="label label-warning">Diproses</span>
                                        @else
                                            <span class="label label-default">Belum</span>
                                        @endif
                                    </td>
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
                                <tr><th>No</th><th>Tipe</th><th>Prosedur</th><th>Hasil</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                @foreach($mixing->tambahanProsedur as $tp)
                                <tr>
                                    <td>{{ $tp->step_no }}</td>
                                    <td><span class="label {{ $tp->type === 'tambah' ? 'label-success' : 'label-warning' }}">{{ $tp->type === 'tambah' ? 'Tambah' : 'Perbaiki' }}</span></td>
                                    <td>{{ $tp->description }}</td>
                                    <td>
                                        @if($tp->temp !== null || $tp->waktu !== null || $tp->speed !== null)
                                            <table class="table table-condensed" style="margin-bottom:0;">
                                                <tr>
                                                    <td class="text-muted" style="border:none;padding:1px 4px;width:100px;">Temperatur</td>
                                                    <td style="border:none;padding:1px 4px;text-align:right;font-weight:600;white-space:nowrap;">{{ $tp->temp !== null ? $fmt($tp->temp) : '-' }} °C</td>
                                                </tr>
                                                <tr>
                                                    <td class="text-muted" style="border:none;padding:1px 4px;">Waktu</td>
                                                    <td style="border:none;padding:1px 4px;text-align:right;font-weight:600;white-space:nowrap;">{{ $tp->waktu !== null ? $fmt($tp->waktu) : '-' }} menit</td>
                                                </tr>
                                                <tr>
                                                    <td class="text-muted" style="border:none;padding:1px 4px;">Kecepatan</td>
                                                    <td style="border:none;padding:1px 4px;text-align:right;font-weight:600;white-space:nowrap;">{{ $tp->speed !== null ? $fmt($tp->speed) : '-' }} rpm</td>
                                                </tr>
                                            </table>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td style="white-space:nowrap;">
                                        @if($tp->temp !== null && $tp->waktu !== null && $tp->speed !== null)
                                            <span class="label label-success">Selesai</span>
                                        @else
                                            <span class="label label-default">Belum</span>
                                        @endif
                                    </td>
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

                {{-- Log Aktivitas Mixing --}}
                @if($mixing && $mixing->activities && $mixing->activities->count())
                <div class="panel panel-default">
                    <div class="panel-heading" role="tab" style="cursor:pointer;" data-toggle="collapse" data-target="#logAktivitasBody" aria-expanded="true">
                        <h4 class="panel-title"><i class="fa fa-history"></i> Log Aktivitas Mixing <span class="pull-right"><i class="fa fa-chevron-down"></i></span></h4>
                    </div>
                    <div id="logAktivitasBody" class="panel-collapse collapse in">
                        <div class="panel-body" style="max-height:300px;overflow-y:auto;padding:0;">
                        <table class="table table-bordered table-striped" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th style="width:30px;">#</th>
                                    <th>Aktivitas</th>
                                    <th>Catatan</th>
                                    <th style="width:150px;">Waktu</th>
                                    <th>Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($mixing->activities->sortBy('started_at') as $i => $act)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>
                                        @if($act->activity === 'START')
                                            <span class="label label-primary">Mulai</span>
                                        @elseif($act->activity === 'PENDING')
                                            <span class="label label-warning">Ditunda</span>
                                        @elseif($act->activity === 'RESUME')
                                            <span class="label label-info">Lanjut</span>
                                        @elseif($act->activity === 'FINISH')
                                            <span class="label label-success">Selesai</span>
                                        @else
                                            <span class="label label-default">{{ $act->activity }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $act->note ?? '-' }}</td>
                                    <td>{{ $act->started_at ? date('d/m/Y H:i', strtotime($act->started_at)) : '-' }}</td>
                                    <td>{{ $act->creator?->name ?? '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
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

                {{-- Log Aktivitas Mixing --}}
                @if($mixing && $mixing->activities && $mixing->activities->count())
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-history"></i> Log Aktivitas Mixing</h4></div>
                    <div class="panel-body" style="max-height:300px;overflow-y:auto;padding:0;">
                        <table class="table table-bordered table-striped" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th style="width:30px;">#</th>
                                    <th>Aktivitas</th>
                                    <th>Catatan</th>
                                    <th style="width:150px;">Waktu</th>
                                    <th>Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($mixing->activities->sortBy('started_at') as $i => $act)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>
                                        @if($act->activity === 'START')
                                            <span class="label label-primary">Mulai</span>
                                        @elseif($act->activity === 'PENDING')
                                            <span class="label label-warning">Ditunda</span>
                                        @elseif($act->activity === 'RESUME')
                                            <span class="label label-info">Lanjut</span>
                                        @elseif($act->activity === 'FINISH')
                                            <span class="label label-success">Selesai</span>
                                        @else
                                            <span class="label label-default">{{ $act->activity }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $act->note ?? '-' }}</td>
                                    <td>{{ $act->started_at ? date('d/m/Y H:i', strtotime($act->started_at)) : '-' }}</td>
                                    <td>{{ $act->creator?->name ?? '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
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
