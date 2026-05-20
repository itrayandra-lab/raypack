@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @php
                    $check = $production->check;
                    $item = $check->poItem;
                    $uom = $check->uom->symbol ?? '';
                    $fmt = function($v) {
                        $v = (float) $v;
                        return $v == (int)$v ? (int)$v : rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.');
                    };
                @endphp

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr><th style="width:140px;">No. Produksi</th><td>{{ $production->production_no }}</td></tr>
                            <tr><th>No. PO</th><td>{{ $check->purchaseOrder->po_number ?? '-' }}</td></tr>
                            <tr><th>Produk</th><td>
                                @if($item && $item->product)
                                    {{ $item->product->brand->brand_name ?? '' }} {{ $item->product->name }}
                                @else
                                    -
                                @endif
                            </td></tr>
                            <tr><th>No. Formula</th><td>{{ $check->formula->formula_no ?? '-' }}</td></tr>
                            <tr><th>Netto</th><td>{{ $fmt($production->netto) }} {{ $uom }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr><th style="width:140px;">Tanggal Produksi</th><td>{{ $production->production_date ? date('d/m/Y', strtotime($production->production_date)) : '-' }}</td></tr>
                            <tr><th>Qty PO</th><td>{{ $production->qty_po }}</td></tr>
                            <tr><th>Qty Produksi</th><td>{{ $fmt($production->qty_production) }}</td></tr>
                            <tr><th>Total Produksi</th><td>{{ $fmt($production->total_production) }} {{ $uom }}</td></tr>
@if($check->overhead_type !== 'None')
    <tr><th>Overhead</th><td>{{ $check->overhead_type }} — {{ $fmt($check->overhead_value) }}</td></tr>
@endif
                            <tr><th>Mesin</th><td>{{ $production->machine->machine_name ?? '-' }}</td></tr>
                            <tr><th>Status</th><td>
                                @php
                                    $labels = ['planned' => 'label-info', 'in_progress' => 'label-warning', 'completed' => 'label-success', 'cancelled' => 'label-danger'];
                                    $texts = ['planned' => 'Planned', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
                                @endphp
                                <span class="label {{ $labels[$production->status] ?? 'label-default' }}">
                                    {{ $texts[$production->status] ?? $production->status }}
                                </span>
                            </td></tr>
                        </table>
                    </div>
                </div>

                <hr>
                <h4>Batch / Item Produksi</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>No Batch</th>
                                <th>Qty (kg)</th>
                                <th>Qty ({{ $uom }})</th>
                                <th>Mesin</th>
                                <th>Tanggal Produksi</th>
                                <th>Expired Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($production->items as $idx => $pi)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $pi->batch_no }}</td>
                                    <td>{{ $fmt($pi->qty) }}</td>
                                    <td>{{ $fmt($pi->qty / $kgFactor) }}</td>
                                    <td>{{ $pi->machine->machine_name ?? '-' }}</td>
                                    <td>{{ $pi->production_date ? date('d/m/Y', strtotime($pi->production_date)) : '-' }}</td>
                                    <td>{{ $pi->expired_date ? date('d/m/Y', strtotime($pi->expired_date)) : '-' }}</td>
                                    <td>
                                        @php
                                            $itemLabels = ['pending' => 'label-default', 'in_progress' => 'label-warning', 'completed' => 'label-success', 'rejected' => 'label-danger'];
                                        @endphp
                                        <span class="label {{ $itemLabels[$pi->status] ?? 'label-default' }}">{{ ucfirst($pi->status) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center">Tidak ada item produksi</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($production->notes)
                    <hr>
                    <h4>Catatan</h4>
                    <p>{{ $production->notes }}</p>
                @endif

                <hr>
                <a href="{{ route('ppic.produksi.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>

            </div>
        </div>
    </div>
</div>
@endsection
