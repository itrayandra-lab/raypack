@extends('layouts.admin.app')
@section('title', $page)
@section('content')
 @php
    $prod = $item->production;
    $check = $prod?->check;
    $poItem = $check?->poItem;
    $uom = $check?->uom?->symbol ?? 'gr';
    $fmt = function($v) {
        $v = (float) $v;
        if ($v == (int)$v) {
            return number_format($v, 0, ',', '.');
        }
        return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
    };
    $statusTexts = ['pending' => 'Pending', 'planned' => 'Direncanakan', 'in_progress' => 'Diproses', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
    $statusLabels = ['pending' => 'label-default', 'planned' => 'label-info', 'in_progress' => 'label-warning', 'completed' => 'label-success', 'rejected' => 'label-danger'];
@endphp
{{-- production --}}
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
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
                                        @if($poItem && $poItem->product)
                                            {{ $poItem->product->brand->brand_name ?? '' }} {{ $poItem->product->name }}
                                        @else
                                            -
                                        @endif
                                    </td></tr>
                                    <tr><th>No. Formula</th><td>{{ $check?->formula?->formula_no ?? '-' }}</td></tr>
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

                        @if($prod?->notes)
                            <hr>
                            <h5>Catatan</h5>
                            <p>{{ $prod->notes }}</p>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

@if($bahanBaku->isNotEmpty())
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-body">

                <div class="panel panel-success">
                    <div class="panel-heading">
                        <h4 class="panel-title"><i class="fa fa-list"></i> Bahan Baku</h4>
                    </div>
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th style="width:30px;">No</th>
                                        <th>Nama Bahan</th>
                                        <th>Supplier</th>
                                        <th>No. Batch BB</th>
                                        <th>Qty Dibutuhkan</th>
                                        <th>Qty Ditimbang</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bahanBaku as $i => $bb)
                                    <tr>
                                        <td class="text-center">{{ $i + 1 }}</td>
                                        <td>{{ $bb['nama_bahan'] }}</td>
                                        <td>{{ $bb['supplier'] }}</td>
                                        <td>{{ $bb['batch_no'] }}</td>
                                        <td>{{ $fmt($bb['qty']) }} {{ $bb['uom'] }}</td>
                                        <td>
                                            @if($bb['qty_actual'] !== null)
                                                {{ $fmt($bb['qty_actual']) }} {{ $bb['uom'] }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <hr>
                <a href="{{ route('ppic.produksi.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>

            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-body">
                <hr>
                <a href="{{ route('ppic.produksi.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
            </div>
        </div>
    </div>
</div>
@endif

@endsection