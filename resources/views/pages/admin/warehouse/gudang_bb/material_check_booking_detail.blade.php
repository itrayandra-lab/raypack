@extends('layouts.admin.app')
@section('title', $page)
@php
    $poItemsList = $production?->poItems ?? collect();
    $isMerged = $poItemsList->count() > 1;
@endphp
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
                                <td style="border:none;padding:3px 8px;">:
                                    @if($isMerged)
                                        @foreach($poItemsList as $poi)
                                            <strong>{{ $poi->purchaseOrder?->po_number ?? '-' }}</strong><br>
                                        @endforeach
                                        <span class="label label-info" style="font-size:9px;"><i class="fa fa-link"></i> Merge {{ $poItemsList->count() }} PO</span>
                                    @else
                                        <strong>{{ $check->purchaseOrder?->po_number ?? '-' }}</strong>
                                    @endif
                                </td>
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
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless" style="margin-bottom:0;">
                            <tr>
                                <th style="width:30%;border:none;padding:3px 8px;">No. Produksi</th>
                                <td style="border:none;padding:3px 8px;">: <strong>{{ $production?->production_no ?? '-' }}</strong></td>
                            </tr>
                            <tr>
                                <th style="border:none;padding:3px 8px;">Total Produksi</th>
                                <td style="border:none;padding:3px 8px;">: <strong>{{ $production?->total_production ? number_format($production->total_production, 0, ',', '.') . ' gr' : '-' }}</strong>
                                    @if($isMerged)
                                        <small class="text-muted">(Gabungan {{ $poItemsList->count() }} PO)</small>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th style="border:none;padding:3px 8px;">Check Ini</th>
                                <td style="border:none;padding:3px 8px;">: {{ number_format($check->total_produksi, 0, ',', '.') }} gr
                                    @if($check->overhead_type === 'Persentase')
                                        <small class="text-muted">(Overhead {{ number_format($check->overhead_value, 0, ',', '.') }}%)</small>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th style="border:none;padding:3px 8px;">Overhead</th>
                                <td style="border:none;padding:3px 8px;">:
                                    @if($check->overhead_type === 'Persentase')
                                        {{ number_format($check->overhead_value, 0, ',', '.') }}%
                                    @elseif($check->overhead_type === 'Nominal')
                                        {{ number_format($check->overhead_value, 0, ',', '.') }} gr
                                    @else
                                        -
                                    @endif
                                    @if($isMerged)
                                        <span class="label label-info" style="font-size:9px;"><i class="fa fa-link"></i> {{ $poItemsList->count() }} PO digabung</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped" id="bookingTable">
                        <thead>
                            <tr>
                                <th style="width:4%;"><i class="fa fa-hashtag"></i> No</th>
                                <th style="width:18%;"><i class="fa fa-flask"></i> Nama Bahan</th>
                                <th style="width:10%;"><i class="fa fa-calculator"></i> Kebutuhan</th>
                                <th class="col-stok" style="width:10%;"><i class="fa fa-warehouse"></i> Sisa Stok</th>
                                <th style="width:15%;"><i class="fa fa-cubes"></i> No. Batch</th>
                                <th style="width:10%;"><i class="fa fa-bookmark"></i> Qty Booking</th>
                                <th style="width:10%;"><i class="fa fa-info-circle"></i> Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $rowNum = 0; $hasAnyUnbooked = $details->contains(fn($d) => ($d->reserves ?? collect())->isEmpty()); @endphp
                            @forelse($details as $i => $d)
                            @php
                                $im = $d->ingredientMaster;
                                $sup = $d->supplier ?? ($im && $im->technicalIngredients->first() ? $im->technicalIngredients->first()->supplier : null);
                                $supName = $sup ? $sup->full_name : '-';
                                $reserves = $d->reserves ?? collect();
                                $rCount = $reserves->count();
                            @endphp
                            @if($reserves->isEmpty())
                                @php $rowNum++; @endphp
                                <tr>
                                    <td>{{ $rowNum }}</td>
                                    <td><strong>{{ $im->name ?? '-' }}</strong><br><small class="text-muted"><i class="fa fa-building"></i> {{ $supName }}</small></td>
                                    <td>{{ fmt_qty($d->qty_kebutuhan) }} gr</td>
                                    <td class="col-stok">
                                        @if($d->is_unlimited)
                                            <span class="text-primary">Unlimited</span>
                                        @elseif($d->stok_tersedia > 0)
                                            <span class="text-success">{{ fmt_qty($d->stok_tersedia) }} gr</span>
                                        @else
                                            <span class="text-danger">0 gr</span>
                                        @endif
                                    </td>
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
                                    <td rowspan="{{ $rCount }}">{{ fmt_qty($d->qty_kebutuhan) }} gr</td>
                                    <td rowspan="{{ $rCount }}" class="col-stok">-</td>
                                    @endif
                                    <td>{{ $r->stock->batch_number ?? '-' }}</td>
                                    <td>{{ fmt_qty($r->qty_number) }} gr</td>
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
                                <td colspan="7" class="text-center">Tidak ada data booking</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if(!$hasAnyUnbooked)
                <script>document.querySelectorAll('#bookingTable .col-stok').forEach(el => el.style.display = 'none');</script>
                @endif

                <div style="margin-top:12px;">
                    @if($isMerged)
                    <div class="alert alert-info" style="margin-bottom:8px;padding:8px 12px;font-size:12px;">
                        <i class="fa fa-info-circle"></i>
                        <strong>Merge {{ $poItemsList->count() }} PO:</strong>
                        Kebutuhan dihitung berdasarkan total produksi check ini ({{ number_format($check->total_produksi, 0, ',', '.') }} gr),
                        bukan gabungan production ({{ number_format($production?->total_production ?? 0, 0, ',', '.') }} gr).
                        Overhead {{ number_format($check->overhead_value, 0, ',', '.') }}% sudah termasuk.
                    </div>
                    @endif
                    <a href="{{ route('warehouse.gudang-bb.booking-releases') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
