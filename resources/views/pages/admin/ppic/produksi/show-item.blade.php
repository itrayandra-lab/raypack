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

                {{-- Production Accordion --}}
                <div class="panel-group" id="accordion-production" role="tablist">
                    <div class="panel panel-info">
                        <div class="panel-heading" role="tab">
                            <h4 class="panel-title">
                                <a role="button" data-toggle="collapse" data-parent="#accordion-production" href="#collapse-production" aria-expanded="false">
                                    <i class="fa fa-chevron-right"></i> Info Produksi &amp; Produk
                                </a>
                            </h4>
                        </div>
                        <div id="collapse-production" class="panel-collapse collapse" role="tabpanel">
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-bordered">
                                            <tr><th style="width:160px;">No. Produksi</th><td>{{ $prod?->production_no ?? '-' }}</td></tr>
                                            <tr><th>No. PO</th><td>{{ $check?->purchaseOrder?->po_number ?? '-' }}</td></tr>
                                            <tr><th>Produk</th><td>
                                                @if($poItem && $poItem->product)
                                                    {{ $poItem->product->brand->brand_name ?? '' }} {{ $poItem->product->name }}
                                                @else
                                                    -
                                                @endif
                                            </td></tr>
                                            <tr><th>No. Formula</th><td>{{ $check?->formula?->formula_no ?? '-' }}</td></tr>
                                            <tr><th>Netto</th><td>{{ $fmt($prod?->netto ?? 0) }} {{ $uom }}</td></tr>
                                            <tr><th>Qty PO</th><td>{{ $fmt($prod?->qty_po ?? 0) }}</td></tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <table class="table table-bordered">
                                            <tr><th style="width:160px;">Qty Produksi</th><td>{{ $fmt($prod?->qty_production ?? 0) }}</td></tr>
                                            <tr><th>Total Produksi</th><td>{{ $fmt($prod?->total_production ?? 0) }} {{ $uom }}</td></tr>
                                            <tr><th>Total Lot</th><td>{{ $prod?->total_lot ?? 0 }}</td></tr>
                                            <tr><th>Tanggal Produksi</th><td>{{ $prod?->production_date ? date('d/m/Y', strtotime($prod->production_date)) : '-' }}</td></tr>
                                            <tr><th>Overhead</th><td>
                                                @if($check && $check->overhead_type !== 'None')
                                                    {{ $check->overhead_type === 'Persentase' ? $fmt($check->overhead_value) . ' %' : $fmt($check->overhead_value) . ' ' . $uom }}
                                                @else
                                                    -
                                                @endif
                                            </td></tr>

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
    </div>
</div>

{{-- batch --}}
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-body">

                {{-- Card Info Batch --}}
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-success">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-cube"></i> Info Batch</h4>
                            </div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-bordered">
                                            <tr><th style="width:160px;">No. Batch</th><td><strong>{{ $item->batch_no }}</strong></td></tr>
                                            <tr><th>Qty (kg)</th><td>{{ $fmt($item->qty) }} kg</td></tr>
                                            <tr><th>Qty ({{ $uom }})</th><td>{{ $fmt(in_array($uom, ['kg', 'L']) ? $item->qty : $item->qty * 1000) }} {{ $uom }}</td></tr>
                                            <tr><th>Tanggal Produksi</th><td>{{ $item->production_date ? date('d/m/Y', strtotime($item->production_date)) : '-' }}</td></tr>
                                            <tr><th>Expired Date</th><td>{{ $item->expired_date ? date('d/m/Y', strtotime($item->expired_date)) : '-' }}</td></tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <table class="table table-bordered">
                                            <tr><th style="width:160px;">Mesin</th><td>{{ $item->machine?->machine_name ?? $prod?->machine?->machine_name ?? '-' }}</td></tr>
                                            <tr><th>Status</th><td>
                                                <span class="label {{ $statusLabels[$item->status] ?? 'label-default' }}">
                                                    {{ $statusTexts[$item->status] ?? $item->status }}
                                                </span>
                                            </td></tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <hr>
                <a href="{{ route('ppic.produksi.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>

            </div>
        </div>
    </div>
</div>

@endsection