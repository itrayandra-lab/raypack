@extends('layouts.admin.app')
@section('title', 'Penerimaan Gudang Produk Jadi')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Penerimaan Gudang Produk Jadi</h3>
            </div>
            <div class="panel-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                @if($items->isEmpty())
                    <div class="alert alert-info">Tidak ada barang yang menunggu penerimaan.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>Batch No</th>
                                    <th>Nama Produk</th>
                                    <th>Jumlah Dus</th>
                                    <th>Total Qty</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($items as $item)
                                @php
                                    $dikirimBoxes = $item->sekunderJob?->boxes ?? collect();
                                    $totalDus = $dikirimBoxes->count();
                                    $totalQty = $dikirimBoxes->sum('qty_dus');
                                    $produkLabel = optional(optional(optional($item->production)->product)->brand)->brand_name
                                        . ' ' . optional(optional($item->production)->product)->name
                                        . (optional($item->production)->netto ? ' ' . (floatval($item->production->netto) == intval($item->production->netto) ? number_format(floatval($item->production->netto), 0, ',', '.') : rtrim(rtrim(number_format(floatval($item->production->netto), 3, ',', '.'), '0'), ',')) . optional(optional($item->production)->uom)->symbol : '');
                                @endphp
                                <tr>
                                    <td>{{ $item->batch_no }}</td>
                                    <td>{{ $produkLabel }}</td>
                                    <td>{{ $totalDus }} dus</td>
                                    <td>{{ number_format($totalQty, 0, ',', '.') }} pcs</td>
                                    <td>
                                        <a href="{{ route('warehouse.gudang-pj.receiving.detail', $item) }}" class="btn btn-sm btn-info">
                                            <i class="fa fa-eye"></i> Detail
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection