@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row"><div class="col-md-12">
<div class="panel panel-primary">
    <div class="panel-heading"><h3 class="panel-title">Detail Batch Ruahan - {{ $batch->batch_no }}</h3></div>
    <div class="panel-body">
        <div class="alert alert-info"><i class="fa fa-info-circle"></i> Batch ini belum dicek QC (status <span class="label label-default">DRAFT</span>). Klik <strong>Proses QC</strong> untuk mulai pengecekan.</div>
        <table class="table table-bordered">
            <tr><th style="width:200px">No. Batch</th><td>{{ $batch->batch_no }}</td>
                <th style="width:200px">No. Produksi</th><td>{{ $batch->production_no ?? '-' }}</td></tr>
            <tr><th>Nama Merk</th><td>{{ $batch->brand_name ?? '-' }}</td>
                <th>Nama Produk</th><td>{{ $batch->product_name ?? '-' }}</td></tr>
            <tr><th>No. Formula</th><td>{{ $batch->formula_no ?? '-' }}</td>
                <th>No. BPOM</th><td>{{ $batch->no_bpom ?? '-' }}</td></tr>
            <tr><th>Tgl Produksi</th><td>{{ $batch->production_date ? \Carbon\Carbon::parse($batch->production_date)->format('d/m/Y') : '-' }}</td>
                <th>Expired</th><td>{{ $batch->expired_date ? \Carbon\Carbon::parse($batch->expired_date)->format('m/y') : '-' }}</td></tr>
        </table>
        <hr>
        <div class="text-right">
            <a href="{{ route('ppic.ruahan-qc.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
            @canany(['qc.ruahan.process', 'qc.ruahan.create'])
                <a href="{{ route('ppic.ruahan-qc.create', ['batch_no' => $batch->batch_no]) }}" class="btn btn-warning"><i class="fa fa-flask"></i> Proses QC</a>
            @endcanany
        </div>
    </div>
</div>
</div></div>
@endsection
