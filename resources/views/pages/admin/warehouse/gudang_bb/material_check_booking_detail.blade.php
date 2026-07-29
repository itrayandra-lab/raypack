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
                                <th style="width:4%;"><i class="fa fa-hashtag"></i> No</th>
                                <th style="width:18%;"><i class="fa fa-flask"></i> Nama Bahan</th>
                                <th style="width:10%;display:none;"><i class="fa fa-warehouse"></i> Stok Total Saat Ini</th>
                                <th style="width:10%;"><i class="fa fa-warehouse"></i> Stok Tersedia Saat Ini</th>
                                <th style="width:10%;"><i class="fa fa-calculator"></i> Kebutuhan</th>
                                <th style="width:8%;"><i class="fa fa-exclamation-triangle"></i> Kekurangan</th>
                                <th style="width:10%;"><i class="fa fa-bookmark"></i> Qty Booking</th>
                                <th style="width:15%;"><i class="fa fa-cubes"></i> No. Batch</th>
                                <th style="width:10%;"><i class="fa fa-info-circle"></i> Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $rowNum = 0; @endphp
                            @forelse($details as $i => $d)
                            @php
                                $im = $d->ingredientMaster;
                                $sup = $d->supplier ?? ($im && $im->technicalIngredients->first() ? $im->technicalIngredients->first()->supplier : null);
                                $supName = $sup ? $sup->full_name : '-';
                                $reserves = $d->reserves ?? collect();
                                $rCount = $reserves->count();
                                $cukup = $d->stok_tersedia >= $d->qty_kebutuhan || $d->is_unlimited;
                            @endphp
                            @if($reserves->isEmpty())
                                @php $rowNum++; @endphp
                                <tr>
                                    <td>{{ $rowNum }}</td>
                                    <td><strong>{{ $im->name ?? '-' }}</strong><br><small class="text-muted"><i class="fa fa-building"></i> {{ $supName }}</small></td>
                                    <td style="display:none;">@if($d->is_unlimited)<span class="text-primary">Unlimited</span>@else{{ rtrim(rtrim(number_format($d->stok_total, 2), '0'), '.') }} gr @endif</td>
                                    <td>@if($d->is_unlimited)<span class="text-primary">Unlimited</span>@else<span class="{{ $cukup ? 'text-success' : 'text-danger' }}">{{ rtrim(rtrim(number_format($d->stok_tersedia, 2), '0'), '.') }} gr</span>@endif</td>
                                    <td>{{ rtrim(rtrim(number_format($d->qty_kebutuhan, 2), '0'), '.') }} gr</td>
                                    <td>@if($d->is_unlimited)-@elseif($d->kekurangan > 0)<span class="text-danger">{{ rtrim(rtrim(number_format($d->kekurangan, 2), '0'), '.') }} gr</span>@else<span class="text-success">0 gr</span>@endif</td>
                                    <td>-</td>
                                    <td>-</td>
                                    <td><span class="label label-default"><i class="fa fa-clock-o"></i> Belum Dibooking</span></td>
                                </tr>
                            @else
                                @foreach($reserves as $r)
                                <tr>
                                    @if($loop->first)
                                    @php $rowNum++; @endphp
                                    <td rowspan="{{ $rCount }}">{{ $rowNum }}</td>
                                    <td rowspan="{{ $rCount }}"><strong>{{ $im->name ?? '-' }}</strong><br><small class="text-muted"><i class="fa fa-building"></i> {{ $supName }}</small></td>
                                    <td rowspan="{{ $rCount }}" style="display:none;">@if($d->is_unlimited)<span class="text-primary">Unlimited</span>@else{{ rtrim(rtrim(number_format($d->stok_total, 2), '0'), '.') }} gr @endif</td>
                                    <td rowspan="{{ $rCount }}">@if($d->is_unlimited)<span class="text-primary">Unlimited</span>@else<span class="{{ $cukup ? 'text-success' : 'text-danger' }}">{{ rtrim(rtrim(number_format($d->stok_tersedia, 2), '0'), '.') }} gr</span>@endif</td>
                                    <td rowspan="{{ $rCount }}">{{ rtrim(rtrim(number_format($d->qty_kebutuhan, 2), '0'), '.') }} gr</td>
                                    <td rowspan="{{ $rCount }}">@if($d->is_unlimited)-@elseif($d->kekurangan > 0)<span class="text-danger">{{ rtrim(rtrim(number_format($d->kekurangan, 2), '0'), '.') }} gr</span>@else<span class="text-success">0 gr</span>@endif</td>
                                    @endif
                                    <td>{{ rtrim(rtrim(number_format($r->qty_number, 2), '0'), '.') }} gr</td>
                                    <td>{{ $r->stock->batch_number ?? '-' }}</td>
                                    <td>
                                        @if($r->status === 'Consumed')
                                            <span class="label label-success"><i class="fa fa-check-circle"></i> Sudah Diturunkan</span>
                                        @elseif($r->status === 'Pending')
                                            <span class="label label-warning"><i class="fa fa-hourglass-half"></i> Menunggu Penurunan</span>
                                        @else
                                            <span class="label label-default">{{ $r->status ?? '-' }}</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            @endif
                            @empty
                            <tr>
                                <td colspan="8" class="text-center">Tidak ada data booking</td>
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
