@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    // Excel mengubah "6-8" menjadi tanggal "6-Agt"; kembalikan ke rentang angka.
    $fixPhDate = function ($value) {
        $months = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
            'agu' => 8, 'agt' => 8, 'ags' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12];
        if ($value !== null && preg_match('/^\s*(\d+)\s*-\s*([a-z]{3})\.?\s*$/i', $value, $m) && isset($months[strtolower($m[2])])) {
            return $m[1] . '-' . $months[strtolower($m[2])];
        }

        return $value ?? '-';
    };
    $showStandar = function ($it) use ($fixPhDate) {
        if (! $it) {
            return '-';
        }
        if (in_array(strtolower(trim((string) $it->check_point)), ['viscositas', 'viskositas'], true)) {
            $v = trim(preg_replace('/\s*mPa\.?\s*s\s*$/i', '', (string) $it->standard));

            return $v === '' ? '-' : $v . ' mPa.s';
        }

        return $fixPhDate($it->standard);
    };
    // Hasil Viscositas tersimpan sebagai angka saja (data lama mungkin masih ber-"mPa.s"); satuan mPa.s hanya tampilan.
    $roundViscoHasil = function ($hasil) {
        if ($hasil !== null && preg_match('/^\s*([\d.,]+)\s*(?:mPa\.s)?\s*$/i', $hasil, $m)) {
            $n = (float) str_replace(',', '.', str_replace('.', '', $m[1]));

            return number_format(round($n), 0, ',', '.') . ' mPa.s';
        }

        return $hasil ?? '-';
    };
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading"><h3 class="panel-title">{{ $page }} - {{ $ruahan->qc_no }}</h3></div>
            <div class="panel-body">
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
                @endif
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered" style="width:100%;">
                            <tr><th style="width:130px;">No. QC</th><td><strong>{{ $ruahan->qc_no }}</strong> <span class="label label-info">Cek #{{ $ruahan->qc_round }}</span></td></tr>
                            <tr><th>No. Batch</th><td><strong>{{ $ruahan->batch_no }}</strong></td></tr>
                            <tr><th>Produk</th><td>{{ $ruahan->product_name }}</td></tr>
                            <tr><th>Tanggal</th><td>{{ ($ruahan->tanggal ?? $ruahan->created_at)?->format('d/m/Y') ?? '-' }}</td></tr>
                            <tr><th>QTY Sampel</th><td>{{ $ruahan->quantity_sample !== null ? $fmt($ruahan->quantity_sample) : '-' }} {{ $ruahan->uom ?? '' }}</td></tr>
                            <tr><th>No. Formulasi</th><td>{{ $formulaNo }}</td></tr>
                            <tr><th>Checker</th><td>{{ $ruahan->checker?->name ?? '-' }} | {{ $ruahan->checked_at ? $ruahan->checked_at->format('d/m/Y H:i') : $ruahan->created_at->format('d/m/Y H:i') }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered" style="width:100%;">
                            <tr><th style="width:130px;">Kondisi</th><td>{{ $ruahan->kondisi ?? '-' }}</td></tr>
                            <tr><th>Aging</th><td>{{ $ruahan->aging ?? '-' }}</td></tr>
                            <tr><th>Treatment</th><td>{{ $ruahan->treatment ?? '-' }}</td></tr>
                            <tr><th>Bentuk Sediaan</th><td>{{ $ruahan->dosage_form ?: '-' }}</td></tr>
                            <tr><th>Status</th><td><span class="label label-{{ $ruahan->status === 'diterima' ? 'success' : ($ruahan->status === 'ditolak' ? 'danger' : ($ruahan->status === 'revisi' ? 'warning' : 'default')) }}">{{ strtoupper($ruahan->status) }}</span></td></tr>
                            <tr><th>Note</th><td>{{ $ruahan->note ?? '-' }}</td></tr>
                            <tr><th>Catatan</th><td>{{ $ruahan->catatan ?? '-' }}</td></tr>
                        </table>
                    </div>
                </div>

                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-flask"></i> Hasil Pengecekan Terkini (Cek #{{ $ruahan->qc_round }})</h4></div>
                    <div class="panel-body">
                        <table class="table table-bordered table-striped">
                            <thead><tr><th style="width:30px;">No</th><th>Point</th><th>Standar</th><th>Hasil</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach($points as $i => $name)
                                @php $it = $ruahan->items->firstWhere('check_point', $name); @endphp
                                <tr>
                                    <td class="text-center">{{ $i + 1 }}</td>
                                    <td>{{ $name }}</td>
                                    <td>{{ $showStandar($it) }}</td>
                                    <td>
                                        <strong>{{ $it?->check_point === 'Viscositas' ? $roundViscoHasil($it->result) : ($it?->result ?? '-') }}</strong>
                                        @if($name === 'Viscositas' && $it && $it->viscoSamples->isNotEmpty())
                                        <div style="margin-top:6px;font-size:11px;">
                                            @foreach($it->viscoSamples as $j => $vs)
                                            <span class="label label-info">#{{ $j + 1 }}: {{ $vs->visko !== null ? $fmt($vs->visko) : '-' }} mPa.s</span>
                                            @endforeach
                                        </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if(($it?->status ?? '') === 'sesuai') <span class="label label-success">Sesuai</span>
                                        @elseif(($it?->status ?? '') === 'tidak_sesuai') <span class="label label-danger">Tidak Sesuai</span>
                                        @else <span class="label label-default">-</span> @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <a href="{{ route('ppic.ruahan-qc.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                @canany(['qc.ruahan.view', 'qc.ruahan.process', 'qc.ruahan.export'])
                <a href="{{ route('ppic.ruahan-qc.pdf', $ruahan->id) }}" class="btn btn-danger" target="_blank" rel="noopener"><i class="fa fa-file-pdf-o"></i> Print PDF</a>
                @endcanany
                @can('ppic.produksi.update')
                <a href="{{ route('ppic.ruahan-qc.edit', $ruahan->id) }}" class="btn btn-primary"><i class="fa fa-edit"></i> Edit</a>
                <a href="{{ route('ppic.ruahan-qc.recheck', $ruahan->id) }}" class="btn btn-warning"><i class="fa fa-refresh"></i> Cek Ulang</a>
                @if(($qcHistory ?? collect())->isNotEmpty())
                <form action="{{ route('ppic.ruahan-qc.round-destroy', $ruahan->id) }}" method="POST" style="display:inline;"
                      onsubmit="return confirm('Hapus Round {{ $ruahan->qc_round }}? Data akan kembali ke Round {{ $qcHistory->max('qc_round') }}. Tindakan ini tidak dapat dibatalkan.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger"><i class="fa fa-trash"></i> Hapus Round {{ $ruahan->qc_round }}</button>
                </form>
                @endif
                @endcan
            </div>
        </div>
    </div>
</div>

@if(($qcHistory ?? collect())->isNotEmpty())
<hr>
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-history"></i> Riwayat Pengecekan ({{ $qcHistory->count() }}x)</h4></div>
            <div class="panel-body">
                <div class="panel-group" id="ruahan-history-accordion" role="tablist" aria-multiselectable="true">
                @foreach($qcHistory as $rec)
                <div class="panel panel-{{ $rec->status === 'diterima' ? 'success' : ($rec->status === 'ditolak' ? 'danger' : 'warning') }}">
                    <div class="panel-heading" role="tab" style="cursor:pointer;border-radius:0;" data-toggle="collapse" data-parent="#ruahan-history-accordion" data-target="#ruahan-round-{{ $rec->qc_round }}" aria-expanded="false">
                        <h4 class="panel-title">
                            <i class="fa fa-chevron-circle-down"></i>
                            <strong>Cek #{{ $rec->qc_round }}</strong> &mdash;
                            <span class="label {{ $rec->status === 'diterima' ? 'label-success' : ($rec->status === 'ditolak' ? 'label-danger' : 'label-warning') }}">{{ strtoupper($rec->status) }}</span>
                            &mdash; {{ $rec->checker?->name ?? '-' }} | {{ $rec->checked_at ? $rec->checked_at->format('d/m/Y H:i') : $rec->created_at->format('d/m/Y H:i') }}
                        </h4>
                    </div>
                    <div id="ruahan-round-{{ $rec->qc_round }}" class="panel-collapse collapse" role="tabpanel">
                        <div class="panel-body">
                            <div class="row" style="margin-bottom:10px;">
                                <div class="col-md-6">
                                    <table class="table table-bordered table-condensed" style="margin-bottom:0;">
                                        <tr><th style="width:130px;">No. QC</th><td><strong>{{ $rec->qc_no }}</strong></td></tr>
                                        <tr><th>Tanggal</th><td>{{ ($rec->tanggal ?? $rec->created_at)?->format('d/m/Y') ?? '-' }}</td></tr>
                                        <tr><th>QTY Sampel</th><td>{{ $rec->quantity_sample !== null ? $fmt($rec->quantity_sample) : '-' }} {{ $rec->uom ?? '' }}</td></tr>
                                        <tr><th>Kondisi</th><td>{{ $rec->kondisi ?? '-' }}</td></tr>
                                        <tr><th>Aging</th><td>{{ $rec->aging ?? '-' }}</td></tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-bordered table-condensed" style="margin-bottom:0;">
                                        <tr><th style="width:130px;">Treatment</th><td>{{ $rec->treatment ?? '-' }}</td></tr>
                                        <tr><th>Status</th><td><span class="label {{ $rec->status === 'diterima' ? 'label-success' : ($rec->status === 'ditolak' ? 'label-danger' : 'label-warning') }}">{{ strtoupper($rec->status) }}</span></td></tr>
                                        <tr><th>Note</th><td>{{ $rec->note ?? '-' }}</td></tr>
                                        <tr><th>Catatan</th><td>{{ $rec->catatan ?? '-' }}</td></tr>
                                    </table>
                                </div>
                            </div>
                            <table class="table table-bordered table-striped table-condensed" style="margin-bottom:0;">
                                <thead><tr><th style="width:30px;">No</th><th>Poin</th><th>Standar</th><th>Hasil</th><th>Status</th></tr></thead>
                                <tbody>
                                    @foreach($points as $i => $name)
                                    @php $it = $rec->items->firstWhere('check_point', $name); @endphp
                                    <tr>
                                        <td class="text-center">{{ $i + 1 }}</td>
                                        <td>{{ $name }}</td>
                                        <td>{{ $showStandar($it) }}</td>
                                        <td>
                                            <strong>{{ $it?->check_point === 'Viscositas' ? $roundViscoHasil($it->result) : ($it?->result ?? '-') }}</strong>
                                            @if($name === 'Viscositas')
                                            @php $histVisco = $viscoByRound[$rec->qc_round] ?? collect(); @endphp
                                            @if($histVisco->isNotEmpty())
                                            <div style="margin-top:6px;font-size:11px;">
                                                @foreach($histVisco as $j => $vs)
                                                <span class="label label-info">#{{ $j + 1 }}: {{ $vs->visko !== null ? $fmt($vs->visko) : '-' }} mPa.s</span>
                                                @endforeach
                                            </div>
                                            @endif
                                            @endif
                                        </td>
                                        <td>
                                            @if(($it?->status ?? '') === 'sesuai') <span class="label label-success">Sesuai</span>
                                            @elseif(($it?->status ?? '') === 'tidak_sesuai') <span class="label label-danger">Tidak Sesuai</span>
                                            @else <span class="label label-default">-</span> @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection
