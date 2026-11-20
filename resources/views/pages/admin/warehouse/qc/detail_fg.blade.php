@extends('layouts.admin.app')
@section('title', 'Detail QC Produk Jadi')

@section('content')
@php
    $label = $inspection
        ? (['diterima' => 'Release', 'ditolak' => 'Tolak', 'pending' => 'Karantina'][$inspection->status] ?? 'Check QC')
        : 'Draft';
    $badge = ['Draft' => 'default', 'Check QC' => 'warning', 'Karantina' => 'info', 'Release' => 'success', 'Tolak' => 'danger'][$label];
@endphp
<div class="row"><div class="col-md-12">
<div class="panel panel-primary">
    <div class="panel-heading"><h3 class="panel-title">Detail QC Produk Jadi - {{ $item->batch_no }}</h3></div>
    <div class="panel-body">
        <table class="table table-bordered">
            <tr><th style="width:200px">No. QC</th><td>{{ $inspection?->qc_no ?? '-' }}</td>
                <th style="width:200px">Tanggal</th><td>{{ $inspection?->tanggal_c?->format("d/m/Y") ?? "-" }}</td></tr>
            <tr><th>No. Batch</th><td>{{ $item->batch_no }}</td>
                <th>Status QC</th><td><span class="label label-{{ $badge }}">{{ $label }}</span></td></tr>
            <tr><th>Nama Produk / Netto</th><td>{{ $item->nama_produk }} {{ $item->netto_text }}</td>
                <th>No. Produksi</th><td>{{ $item->production_no ?? "-" }}</td></tr>
            <tr><th>Qty Produksi</th><td>{{ $item->qty_text }}</td>
                <th>Tgl Produksi / Expired</th><td>{{ $item->production_fmt }} / {{ $item->expired_fmt }}</td></tr>
            <tr><th>Diperiksa oleh</th><td>{{ $inspection?->checker_name ?? "-" }}</td>
                <th>Waktu Pemeriksaan</th><td>{{ $inspection?->checked_c?->format("d/m/Y H:i") ?? "-" }}</td></tr>
        </table>

        @if($inspection)
            <h4><i class="fa fa-clipboard"></i> Lembar Pemeriksaan</h4>
            <table class="table table-bordered">
                <thead><tr><th style="width:50px" class="text-center">No.</th><th style="width:22%">Tes</th><th>Spesifikasi</th><th>Hasil</th><th style="width:160px">Status</th></tr></thead>
                <tbody>
                @foreach($testRows as $i => $row)
                    <tr><td class="text-center">{{ $i + 1 }}</td><td>{{ $row['tes'] }}</td><td>{{ $row['spesifikasi'] ?: '-' }}</td><td>{{ $row['hasil'] ?: '-' }}</td>
                        <td>
                            @if($row['status'] === 'sesuai')<span class="label label-success">Sesuai</span>
                            @elseif($row['status'] === 'tidak_sesuai')<span class="label label-danger">Tidak Sesuai</span>
                            @else - @endif
                        </td></tr>
                @endforeach
                </tbody>
            </table>
            <p><strong>Kesimpulan:</strong><br>{!! nl2br(e($inspection->kesimpulan ?: '-')) !!}</p>
        @else
            <div class="alert alert-info">Lembar pemeriksaan belum diisi.</div>
        @endif

        <hr>
        <div class="text-right">
            <a href="{{ route('warehouse.qc.produk-jadi') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
            @if($inspection)
                <a href="{{ route('warehouse.qc.pj.pdf', [$item->id, $item->po_item_id]) }}" target="_blank" rel="noopener" class="btn btn-default"><i class="fa fa-file-pdf-o"></i> Export PDF</a>
            @endif
            @can('qc.process')
                <a href="{{ route('warehouse.qc.pj.proses', [$item->id, $item->po_item_id]) }}" class="btn btn-warning"><i class="fa fa-pencil"></i> {{ $inspection ? 'Edit' : 'Proses QC' }}</a>
            @endcan
        </div>
    </div>
</div>
</div></div>
@endsection
