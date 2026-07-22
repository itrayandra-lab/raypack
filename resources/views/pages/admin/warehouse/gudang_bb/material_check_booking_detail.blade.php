@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-download"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="row" style="margin-bottom:12px;">
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless" style="margin-bottom:0;">
                            <tr>
                                <th style="width:30%;border:none;padding:3px 8px;">Nama Produk</th>
                                <td style="border:none;padding:3px 8px;">: {{ $check->poItem?->product?->brand?->brand_name ? $check->poItem->product->brand->brand_name . ' ' : '' }}{{ $check->poItem?->product?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th style="border:none;padding:3px 8px;">No. PO</th>
                                <td style="border:none;padding:3px 8px;">: {{ $check->purchaseOrder?->po_number ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th style="border:none;padding:3px 8px;">Dibooking Oleh</th>
                                <td style="border:none;padding:3px 8px;">: {{ $check->creator?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th style="border:none;padding:3px 8px;">Tanggal Booking</th>
                                <td style="border:none;padding:3px 8px;">: {{ $check->created_at ? $check->created_at->format('d/m/Y H:i') : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th style="width:5%;">No</th>
                                <th style="width:20%;">Nama Bahan</th>
                                <th style="width:12%;">Supplier</th>
                                <th style="width:15%;">No. Batch</th>
                                <th style="width:10%;">Qty Booking</th>
                                <th style="width:10%;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($details as $i => $d)
                            @php
                                $im = $d->ingredientMaster;
                                $sup = $d->supplier ?? ($im && $im->technicalIngredients->first() ? $im->technicalIngredients->first()->supplier : null);
                                $supName = $sup ? $sup->full_name : '-';
                            @endphp
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>{{ $im->name ?? '-' }}</td>
                                <td>{{ $supName }}</td>
                                <td>{{ $d->stockReserve?->stock?->batch_number ?? '-' }}</td>
                                <td class="text-right">{{ $d->stockReserve ? rtrim(rtrim(number_format($d->stockReserve->qty_number, 2), '0'), '.') : '-' }}</td>
                                <td class="text-center">
                                    @if(!$d->stock_reserve_id)
                                        <span class="label label-default">Belum Booking</span>
                                    @elseif($d->stockReserve?->status === 'Consumed')
                                        <span class="label label-success">Selesai</span>
                                    @elseif($d->stockReserve?->status === 'Pending')
                                        <span class="label label-warning">Pending</span>
                                    @else
                                        <span class="label label-default">{{ $d->stockReserve?->status ?? '-' }}</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center">Tidak ada data booking</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div style="margin-top:12px;">
                    <a href="{{ route('warehouse.gudang-bb.booking-releases') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
