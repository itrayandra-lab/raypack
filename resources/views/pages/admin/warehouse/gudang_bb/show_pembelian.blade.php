@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-file-text-o"></i> Detail Pesanan Pembelian
                </h3>
            </div>
            <div class="panel-body">
                {{-- Informasi PO --}}
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td width="35%"><strong>No. PO</strong></td>
                                <td width="5%">:</td>
                                <td><strong class="text-primary">{{ $po->po_number }}</strong></td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal PO</strong></td>
                                <td>:</td>
                                <td>{{ \Carbon\Carbon::parse($po->po_date)->format('d/m/Y') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Supplier</strong></td>
                                <td>:</td>
                                <td>{{ $po->supplier?->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Status</strong></td>
                                <td>:</td>
                                <td>
                                    @php
                                        $statusMap = [
                                            'Draft' => ['label' => 'Draft', 'color' => 'default'],
                                            'Sent' => ['label' => 'Dalam Pengiriman', 'color' => 'info'],
                                            'Partial' => ['label' => 'Diterima Sebagian', 'color' => 'primary'],
                                            'Received' => ['label' => 'Diterima', 'color' => 'success'],
                                            'Return' => ['label' => 'Retur', 'color' => 'warning'],
                                            'Cancelled' => ['label' => 'Dibatalkan', 'color' => 'danger'],
                                        ];
                                        $status = $statusMap[$po->status] ?? ['label' => $po->status, 'color' => 'default'];
                                    @endphp
                                    <span class="badge badge-{{ $status['color'] }}">{{ $status['label'] }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td width="35%"><strong>Dibuat Oleh</strong></td>
                                <td width="5%">:</td>
                                <td>{{ $po->createdBy?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal Dibuat</strong></td>
                                <td>:</td>
                                <td>{{ $po->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            @if($po->updated_at != $po->created_at)
                            <tr>
                                <td><strong>Terakhir Update</strong></td>
                                <td>:</td>
                                <td>{{ $po->updated_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            @endif
                            @if($po->notes)
                            <tr>
                                <td><strong>Catatan</strong></td>
                                <td>:</td>
                                <td>{{ $po->notes }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </div>

                <hr>

                {{-- Daftar Item --}}
                <h4 class="text-primary">Daftar Bahan Baku</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="bg-primary" style="background-color: #337ab7; color: white;">
                            <tr>
                                <th width="5%" class="text-center">No</th>
                                <th width="10%" class="text-center">Tipe</th>
                                <th width="30%">Nama Item</th>
                                <th width="13%" class="text-center">Qty Dipesan</th>
                                <th width="13%" class="text-center">Qty Diterima</th>
                                <th width="14%" class="text-right">Harga Satuan</th>
                                <th width="15%" class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($po->items as $index => $item)
                            @php
                                $isForThisWarehouse = $item->item_type === 'INGREDIENT';
                                $typeMap = [
                                    'INGREDIENT' => ['Bahan Baku', 'primary'],
                                    'PACKAGING'  => ['Kemasan', 'info'],
                                    'OTHER'      => ['Lainnya', 'default'],
                                ];
                                $type = $typeMap[$item->item_type] ?? [$item->item_type, 'default'];
                            @endphp
                            <tr style="{{ !$isForThisWarehouse ? 'opacity:0.55; background:#f9f9f9;' : '' }}">
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="text-center">
                                    <span class="badge badge-{{ $type[1] }}">{{ $type[0] }}</span>
                                    @if(!$isForThisWarehouse)
                                        <br><span class="label label-default" style="font-size:9px; margin-top:3px; display:inline-block;">
                                            <i class="fa fa-info-circle"></i> Bukan gudang ini
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $itemName = $item->item_name;
                                        if ($item->item_type === 'INGREDIENT' && $item->ingredientMaster) {
                                            $itemName = $item->ingredientMaster->name;
                                        } elseif ($item->item_type === 'PACKAGING' && $item->packagingType) {
                                            $itemName = $item->packagingType->package_name;
                                        }
                                    @endphp
                                    <strong>{{ $itemName }}</strong>
                                    @if($item->note)
                                    <br><small class="text-muted"><i class="fa fa-sticky-note-o"></i> {{ $item->note }}</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    {{ rtrim(rtrim(number_format($item->quantity, 4, '.', ''), '0'), '.') }} {{ $item->uom?->symbol ?? '' }}
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-{{ $item->qty_received >= $item->quantity ? 'success' : ($item->qty_received > 0 ? 'warning' : 'default') }}">
                                        {{ rtrim(rtrim(number_format($item->qty_received, 4, '.', ''), '0'), '.') }} {{ $item->uom?->symbol ?? '' }}
                                    </span>
                                </td>
                                <td class="text-right">Rp {{ number_format($item->idr_result, 0, ',', '.') }}</td>
                                <td class="text-right">
                                    <strong>Rp {{ number_format($item->total_price, 0, ',', '.') }}</strong>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Tidak ada item</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-light">
                                <td colspan="6" class="text-right"><strong>TOTAL</strong></td>
                                <td class="text-right">
                                    <strong class="text-primary" style="font-size: 16px;">
                                        Rp {{ number_format($po->grand_total, 0, ',', '.') }}
                                    </strong>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Action Buttons --}}
                <div class="form-group" style="margin-top: 20px;">
                    <a href="{{ route('warehouse.gudang-bb.pembelian') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    @if($hasIngredientPending && in_array($po->status, ['Sent', 'Partial', 'Return']))
                    <a href="{{ route('warehouse.penerimaan-po.create', ['po_id' => $po->id]) }}" class="btn btn-primary">
                        <i class="fa fa-inbox"></i> Terima Barang
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.table-borderless td {
    border: none !important;
    padding: 5px 8px !important;
}
</style>
@endpush
