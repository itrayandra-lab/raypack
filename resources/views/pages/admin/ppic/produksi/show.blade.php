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
                    $item = $check ? $check->poItem : null;
                    $prodUom = in_array($uomSymbol, ['kg', 'L']) ? $uomSymbol : 'gr';
                    $fmt = function($v) {
                        $v = (float) $v;
                        if ($v == (int)$v) {
                            return number_format($v, 0, ',', '.');
                        }
                        return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
                    };
                @endphp

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr><th style="width:140px;">No. Produksi</th><td>{{ $production->production_no }}</td></tr>
                            <tr><th>Produk</th><td>
                                @if($production->poItems->isNotEmpty())
                                    @php $first = $production->poItems->first()->check; @endphp
                                    @if($first && $first->poItem && $first->poItem->product)
                                        {{ $first->poItem->product->brand->brand_name ?? '' }} {{ $first->poItem->product->name }}
                                    @elseif($first && $first->formula)
                                        {{ $first->formula->product_name ?? '-' }}
                                    @else
                                        -
                                    @endif
                                @elseif($item && $item->product)
                                    {{ $item->product->brand->brand_name ?? '' }} {{ $item->product->name }}
                                @else
                                    -
                                @endif
                            </td></tr>
                            <tr><th>No. Formula</th><td>
                                @if($production->poItems->isNotEmpty())
                                    {{ $production->poItems->first()->check->formula->formula_no ?? '-' }}
                                @elseif($check && $check->formula)
                                    {{ $check->formula->formula_no }}
                                @else
                                    -
                                @endif
                            </td></tr>
                            <tr><th>Netto</th><td>{{ $fmt($production->netto) }} {{ $uomSymbol }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr><th>Qty Produksi</th><td>{{ $fmt($production->qty_production) }}</td></tr>
                            <tr><th>Total Produksi</th><td>{{ $fmt($production->total_production) }} {{ $prodUom }}</td></tr>
                            @php $firstPoItem = $production->poItems->first(); $firstCheck = $firstPoItem?->check ?? $check; @endphp
                            @if($firstCheck && $firstCheck->overhead_type !== 'None')
                                <tr><th>Overhead</th><td>{{ $firstCheck->overhead_type }} — {{ $fmt($firstCheck->overhead_value) }}</td></tr>
                            @endif
                            <tr><th>Mesin</th><td>{{ $production->machine->machine_name ?? '-' }}</td></tr>
                        </table>
                    </div>
                </div>

                @if($production->poItems->isNotEmpty())
                    <hr>
                    <h4>Daftar PO</h4>
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>No. PO</th>
                                <th>Customer</th>
                                <th>Brand</th>
                                <th>Qty</th>
                                <th>Satuan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($production->poItems as $poi)
                                <tr>
                                    <td>
                                        @php $p = $poi->purchaseOrder ?? $poi->check?->purchaseOrder; @endphp
                                        @if($p)
                                            <a href="{{ route('purchase-orders-in.show', $p->id) }}">{{ $p->po_number }}</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>{{ $poi->purchaseOrder?->customer?->nama_customer ?? $poi->check?->purchaseOrder?->customer?->nama_customer ?? '-' }}</td>
                                    <td>{{ $poi->purchaseOrder?->brand?->brand_name ?? $poi->check?->purchaseOrder?->brand?->brand_name ?? '-' }}</td>
                                    <td>{{ $fmt($poi->qty) }}</td>
                                    <td>{{ $poi->check?->uom?->symbol ?? $uomSymbol }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @elseif($check && $check->purchaseOrder)
                    <hr>
                    <h4>PO</h4>
                    <p>No. PO: <a href="{{ route('purchase-orders-in.show', $check->purchaseOrder->id) }}">{{ $check->purchaseOrder->po_number }}</a></p>
                @endif

                <hr>
                <h4>Batch / Item Produksi</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>No Batch</th>
                                <th>Qty (kg)</th>
                                <th>Qty ({{ $prodUom }})</th>
                                <th>Mesin</th>
                                <th>Tanggal Produksi</th>
                                <th>Expired Date</th>
                                <th>Status</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($production->items as $idx => $pi)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $pi->batch_no }}</td>
                                    <td>{{ $fmt($pi->qty) }}</td>
                                    <td>{{ $fmt(in_array($uomSymbol, ['kg', 'L']) ? $pi->qty : $pi->qty * 1000) }}</td>
                                    <td>{{ $pi->machine->machine_name ?? '-' }}</td>
                                    <td>{{ $pi->production_date ? date('d/m/Y', strtotime($pi->production_date)) : '-' }}</td>
                                    <td>{{ $pi->expired_date ? date('d/m/Y', strtotime($pi->expired_date)) : '-' }}</td>
                                    <td>
                                        @php
                                            $itemLabels = ['pending' => 'label-default', 'planned' => 'label-info', 'in_progress' => 'label-warning', 'completed' => 'label-success', 'rejected' => 'label-danger'];
                                            $itemTexts = ['pending' => 'Pending', 'planned' => 'Direncanakan', 'in_progress' => 'Diproses', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
                                        @endphp
                                        <span class="label {{ $itemLabels[$pi->status] ?? 'label-default' }}">{{ $itemTexts[$pi->status] ?? $pi->status }}</span>
                                    </td>
                                    <td>{{ $pi->notes ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center">Tidak ada item produksi</td></tr>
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
