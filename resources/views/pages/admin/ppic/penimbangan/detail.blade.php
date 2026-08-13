@extends('layouts.admin.app')
@section('title', $page)
@section('content')
 @php
    $prod = $item->production;
    $check = $prod?->check ?? $prod?->poItems->first()?->check;
    $poItem = $check?->poItem;
    $uom = $check?->uom?->symbol ?? $prod?->uom?->symbol ?? 'gr';
    $penimbangan = $item->penimbangan;
    $operatorName = $penimbangan?->operator?->name
        ?? $penimbangan?->items->pluck('operator.name')->filter()->unique()->implode(', ')
        ?? null;
    $statusLabels = [
        'draft'    => ['label' => 'Draft',    'class' => 'label-default'],
        'diproses' => ['label' => 'Diproses', 'class' => 'label-warning'],
        'pending'  => ['label' => 'Ditunda',  'class' => 'label-info'],
        'selesai'  => ['label' => 'Selesai',  'class' => 'label-primary'],
    ];
    $st = $statusLabels[$penimbangan?->status ?? 'draft'] ?? $statusLabels['draft'];
    $qcLabels = [
        'revisi'    => ['label' => 'Revisi',    'class' => 'label-danger'],
        'karantina' => ['label' => 'Karantina', 'class' => 'label-warning'],
        'release'   => ['label' => 'Release',   'class' => 'label-success'],
        'reject'    => ['label' => 'Reject',    'class' => 'label-danger'],
    ];
    $qc = $penimbangan?->status_qc;
    $stQc = $qc ? ($qcLabels[$qc] ?? ['label' => ucfirst($qc), 'class' => 'label-default']) : ['label' => 'Menunggu QC', 'class' => 'label-info'];
    $durasiMenit = (int) ($penimbangan?->durasi_menit ?? 0);
 @endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <div class="panel panel-info">
                    <div class="panel-heading">
                        <h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produksi &amp; Produk</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">No. Batch</th><td><strong>{{ $item->batch_no }}</strong></td></tr>
                                    <tr><th>Produk</th><td>
                                        @php
                                            $productName = null;
                                            if ($poItem && $poItem->product) {
                                                $productName = ($poItem->product->brand->brand_name ?? '') . ' ' . $poItem->product->name;
                                            } elseif ($prod && $prod->product) {
                                                $productName = ($prod->product->brand->brand_name ?? '') . ' ' . $prod->product->name;
                                            }
                                        @endphp
                                        {{ $productName ?? '-' }}
                                    </td></tr>
                                    <tr><th>No. Formula</th><td>{{ $check?->formula?->formula_no ?? $prod?->formula?->formula_no ?? '-' }}</td></tr>
                                    <tr><th>Netto</th><td>{{ $fmt($prod?->netto ?? 0) }} {{ $uom }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Total Produksi</th><td>{{ $fmt($prod?->total_production ?? 0) }} {{ $uom }}</td></tr>
                                    <tr><th>Qty Produksi</th><td>{{ $fmt($prod?->qty_production ?? 0) }} pcs</td></tr>
                                    <tr><th>Tanggal Produksi</th><td>{{ $item->production_date ? date('d/m/Y', strtotime($item->production_date)) : '-' }}</td></tr>
                                    <tr><th>Mesin</th><td>{{ $item->machine?->machine_name ?? $prod?->machine?->machine_name ?? '-' }}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title"><i class="fa fa-balance-scale"></i> Info Penimbangan</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Status Proses</th><td><span class="label {{ $st['class'] }}">{{ $st['label'] }}</span></td></tr>
                                    <tr><th>Status QC</th><td><span class="label {{ $stQc['class'] }}">{{ $stQc['label'] }}</span></td></tr>
                                    <tr><th>Operator</th><td>{{ $operatorName ?? '-' }}</td></tr>
                                    <tr><th>Waktu Mulai</th><td>{{ $penimbangan?->started_at ? date('d/m/Y H:i', strtotime($penimbangan->started_at)) : '-' }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Waktu Selesai</th><td>{{ $penimbangan?->completed_at ? date('d/m/Y H:i', strtotime($penimbangan->completed_at)) : '-' }}</td></tr>
                                    <tr><th>Durasi Efektif</th><td>
                                        @if($durasiMenit > 0)
                                            @php
                                                $d = intdiv($durasiMenit, 1440);
                                                $sisa = $durasiMenit % 1440;
                                                $h = intdiv($sisa, 60);
                                                $m = $sisa % 60;
                                            @endphp
                                            @if($d > 0){{ $d }} hari @endif{{ $h }} jam {{ $m }} menit
                                        @else
                                            -
                                        @endif
                                    </td></tr>
                                    <tr><th>Jumlah Bahan</th><td>{{ $daftarTimbang->count() }} bahan</td></tr>
                                    <tr><th>Catatan</th><td>{{ $penimbangan?->notes ?? '-' }}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>Nama Bahan</th>
                                <th>No. Batch BB</th>
                                <th>Qty Dibutuhkan</th>
                                <th>Qty Ditimbang</th>
                                <th>Selisih</th>
                                <th>Operator</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $no = 0; @endphp
                            @forelse($daftarTimbang as $i => $group)
                                @php $batchCount = count($group->batches); @endphp
                                @foreach($group->batches as $bi => $batch)
                                @php $no++; @endphp
                                <tr>
                                    @if($bi === 0)
                                    <td class="text-center" rowspan="{{ $batchCount }}">{{ $i + 1 }}</td>
                                    <td rowspan="{{ $batchCount }}">
                                        <strong>{{ $group->nama_bahan }}</strong><br>
                                        <small class="text-muted"><i class="fa fa-building"></i> {{ $group->supplier_display }}</small>
                                    </td>
                                    @endif
                                    <td>{{ $batch->batch_no === '-' ? '-' : $batch->batch_no }}</td>
                                    <td class="text-right">{{ $fmt($batch->qty_required) }} {{ $uom }}</td>
                                    <td class="text-right">{{ $fmt($batch->qty_actual) }} {{ $uom }}</td>
                                    <td class="text-right">{{ $fmt(\App\Helpers\QuantityFormatter::roundToTwoDecimals($batch->qty_actual) - \App\Helpers\QuantityFormatter::roundToTwoDecimals($batch->qty_required)) }} {{ $uom }}</td>
                                    <td>{{ $batch->operator_name ?? '-' }}</td>
                                    <td>
                                        @if($batch->status === 'SudahDitimbang')
                                            <span class="label label-success">Sudah Ditimbang</span>
                                        @else
                                            <span class="label label-default">Belum Ditimbang</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Belum ada data penimbangan.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($penimbangan && $penimbangan->activities->isNotEmpty())
                <div class="panel panel-default" style="margin-top:20px;">
                    <div class="panel-heading">
                        <h4 class="panel-title"><i class="fa fa-history"></i> Riwayat Proses</h4>
                    </div>
                    <div class="panel-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width:30px;">No</th>
                                    <th>Waktu</th>
                                    <th>Aktivitas</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($penimbangan->activities as $i => $act)
                                <tr>
                                    <td class="text-center">{{ $i + 1 }}</td>
                                    <td>{{ $act->started_at ? date('d/m/Y H:i', strtotime($act->started_at)) : '-' }}</td>
                                    <td><span class="label label-default">{{ $act->activity }}</span></td>
                                    <td>{{ $act->note ?? '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                <div class="form-group" style="margin-top:20px;">
                    @if(in_array($penimbangan?->status ?? '', ['draft', 'diproses', 'pending']) || in_array($penimbangan?->status_qc ?? '', ['revisi', 'karantina']))
                        <a href="{{ route('ppic.produksi.penimbangan.proses', $item->id) }}" class="btn btn-primary"><i class="fa fa-forward"></i> Proses Penimbangan</a>
                    @endif
                    <a href="{{ route('ppic.penimbangan.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
