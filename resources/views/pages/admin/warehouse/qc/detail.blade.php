@extends('layouts.admin.app')
@section('title', 'Detail Quality Control')

@section('content')
@php
    $uom = $stock->convertedUom?->symbol ?? $stock->uom?->symbol ?? '-';
    $qty = rtrim(rtrim(number_format($stock->qty_total, 3, '.', ','), '0'), '.');
    $badge = ['Check QC' => 'warning', 'Karantina' => 'info', 'Release' => 'success', 'Tolak' => 'danger'][$stock->status_qc] ?? 'default';
    if ($stock->item_type === 'PackagingType') {
        $itemName = $stock->packagingType ? \App\Models\PackagingType::formatDisplayName($stock->packagingType) : '-';
    } elseif ($stock->item_type === 'FinishGoodItem') {
        $p = $stock->item;
        $itemName = $p ? trim((optional($p->brand)->brand_name ? $p->brand->brand_name . ' ' : '') . $p->name) : $stock->produk_label;
    } else {
        $itemName = $stock->produk_label;
    }
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Detail Quality Control - {{ $stock->batch_number }}</h3>
            </div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <tr><th style="width:200px">No. QC</th><td>{{ $inspection?->qc_no ?? '-' }}</td>
                        <th style="width:200px">Tanggal</th><td>{{ $inspection?->tanggal?->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr><th>Batch</th><td>{{ $stock->batch_number }}</td>
                        <th>Status QC</th><td><span class="label label-{{ $badge }}">{{ $stock->status_qc }}</span></td></tr>
                    <tr><th>Nama Item</th><td>{{ $itemName }}</td>
                        <th>Supplier</th><td>{{ $stock->supplier ? trim(($stock->supplier->prefix ? $stock->supplier->prefix . ' ' : '') . $stock->supplier->supplier_name) : '-' }}</td></tr>
                    <tr><th>Qty Total</th><td>{{ $qty }} {{ $uom }}</td>
                        <th>Tgl Masuk / Expired</th><td>{{ $stock->date_in?->format('d/m/Y') ?? '-' }} / {{ $stock->expiry_date ? \Carbon\Carbon::parse($stock->expiry_date)->format('d/m/Y') : '-' }}</td></tr>
                    <tr><th>Diperiksa oleh</th><td>{{ $inspection?->checker?->name ?? '-' }}</td>
                        <th>Waktu Pemeriksaan</th><td>{{ $inspection?->checked_at?->format('d/m/Y H:i') ?? '-' }}</td></tr>
                </table>

                @if($inspection)
                    <h4><i class="fa fa-clipboard"></i> Lembar Pemeriksaan</h4>
                    <table class="table table-bordered">
                        <thead><tr><th style="width:50px" class="text-center">No.</th><th style="width:22%">Tes</th><th>Spesifikasi</th><th>Hasil</th><th style="width:160px">Status</th></tr></thead>
                        <tbody>
                        @foreach($testRows as $i => $row)
                            @if(!empty($row['section']) && ($i === 0 || $testRows[$i - 1]['section'] !== $row['section']))
                                <tr><td colspan="5" class="text-center" style="background:#ffff00;font-weight:bold;">{{ $row['section'] }}</td></tr>
                            @endif
                            <tr><td class="text-center">{{ $row['no'] ?? ($i + 1) }}</td><td>{{ $row['tes'] }}</td><td>{{ \App\Support\QcUnit::display($row['tes'], $row['spesifikasi']) ?: '-' }}</td><td>{{ \App\Support\QcUnit::display($row['tes'], $row['hasil']) ?: '-' }}</td><td>@if(($row['status'] ?? '') === 'sesuai')<span class="label label-success">Sesuai</span>@elseif(($row['status'] ?? '') === 'tidak_sesuai')<span class="label label-danger">Tidak Sesuai</span>@else - @endif</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                    <p><strong>Kesimpulan:</strong><br>{!! nl2br(e($inspection->kesimpulan ?: '-')) !!}</p>
                @else
                    <div class="alert alert-info">Lembar pemeriksaan belum diisi.</div>
                @endif

                @if($stock->coa)
                    <p><a href="{{ asset('storage/' . $stock->coa->file_path) }}" target="_blank"><i class="fa fa-file-o"></i> Lihat COA</a></p>
                @endif

                <hr>
                <div class="text-right">
                    <a href="{{ url()->previous() }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                    @if($inspection)
                        <a href="{{ route('warehouse.qc.pdf', $stock) }}" target="_blank" rel="noopener" class="btn btn-default"><i class="fa fa-file-pdf-o"></i> Export PDF</a>
                    @endif
                    @can('qc.process')
                        <a href="{{ route('warehouse.qc.proses', $stock) }}" class="btn btn-warning"><i class="fa fa-pencil"></i> Edit</a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
