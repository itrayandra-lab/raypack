@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <tr><th style="width:200px;">Batch Number</th><td>{{ $stock->batch_number }}</td></tr>
                    <tr><th>Warehouse</th><td>{{ $stock->warehouse?->wh_name ?? '-' }}</td></tr>
                    <tr><th>Tanggal Masuk</th><td>{{ $stock->date_in ? date('d/m/Y', strtotime($stock->date_in)) : '-' }}</td></tr>
                    <tr><th>Exp. Date</th><td>{{ $stock->expiry_date ? \Carbon\Carbon::parse($stock->expiry_date)->format('m/y') : '-' }}</td></tr>
                    <tr><th>Berat Total</th><td>{{ number_format((float)$stock->qty_total, 2, ',', '.') }} {{ $stock->uom?->symbol ?? 'gr' }}</td></tr>
                    <tr><th>Berat Tersedia</th><td>{{ number_format((float)$stock->qty_available, 2, ',', '.') }} {{ $stock->uom?->symbol ?? 'gr' }}</td></tr>
                    <tr><th>Berat Reserved</th><td>{{ number_format((float)$stock->qty_reserved, 2, ',', '.') }} {{ $stock->uom?->symbol ?? 'gr' }}</td></tr>
                    <tr><th>Status QC</th><td>{{ $stock->status_qc ?? '-' }}</td></tr>
                    <tr><th>Note</th><td>{{ $stock->note ?? '-' }}</td></tr>
                </table>
                <a href="{{ route('warehouse.bulk-stock.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
            </div>
        </div>
    </div>
</div>
@endsection
