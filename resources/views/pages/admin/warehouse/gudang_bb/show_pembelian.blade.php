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
                                            'InDelivery' => ['label' => 'Sedang Dikirim', 'color' => 'warning'],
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
                                <th width="15%" class="text-center">Tipe</th>
                                <th width="40%">Nama Item</th>
                                <th width="20%" class="text-center">Qty Dipesan</th>
                                <th width="20%" class="text-center">Qty Diterima</th>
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
                                    <strong>{{ rtrim(rtrim(number_format($item->quantity, 4, '.', ''), '0'), '.') }}</strong> {{ $item->uom?->symbol ?? '' }}
                                </td>
                                <td class="text-center">
                                    @php
                                        $percentage = $item->quantity > 0 ? round(($item->qty_received / $item->quantity) * 100) : 0;
                                        $badgeColor = $item->qty_received >= $item->quantity ? 'success' : ($item->qty_received > 0 ? 'warning' : 'default');
                                    @endphp
                                    <span class="badge badge-{{ $badgeColor }}" style="font-size:13px; padding:5px 10px">
                                        {{ rtrim(rtrim(number_format($item->qty_received, 4, '.', ''), '0'), '.') }} {{ $item->uom?->symbol ?? '' }}
                                    </span>
                                    @if($item->qty_received > 0 && $item->qty_received < $item->quantity)
                                    <br><small class="text-muted">({{ $percentage }}%)</small>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">Tidak ada item</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- List Stok yang Sudah Masuk --}}
                @if($stocks->isNotEmpty())
                <hr>
                <h4 class="text-success"><i class="fa fa-cubes"></i> Stok yang Sudah Masuk</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead style="background-color: #5cb85c; color: white;">
                            <tr>
                                <th width="5%" class="text-center">No</th>
                                <th width="15%">Batch Number</th>
                                <th width="25%">Nama Item</th>
                                <th width="10%" class="text-center">Qty Total</th>
                                <th width="10%" class="text-center">Qty Tersedia</th>
                                <th width="10%" class="text-center">Status QC</th>
                                <th width="10%" class="text-center">Tanggal Masuk</th>
                                <th width="10%" class="text-center">Expired</th>
                                <th width="5%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($stocks as $index => $stock)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>
                                    <strong class="text-primary">{{ $stock->batch_number }}</strong>
                                    @if($stock->coa && $stock->coa->file_path)
                                    <br>
                                    <a href="{{ asset('storage/' . $stock->coa->file_path) }}" target="_blank" class="btn btn-xs btn-success" title="Download COA" style="margin-top:3px">
                                        <i class="fa fa-download"></i> COA
                                    </a>
                                    @endif
                                    @if($stock->original_qty && $stock->converted_qty)
                                    <br>
                                    <small class="text-muted" style="font-size:10px">
                                        <i class="fa fa-exchange"></i> 
                                        {{ rtrim(rtrim(number_format($stock->original_qty, 3, '.', ','), '0'), '.') }} {{ $stock->originalUom?->symbol }}
                                        → 
                                        {{ rtrim(rtrim(number_format($stock->converted_qty, 3, '.', ','), '0'), '.') }} {{ $stock->convertedUom?->symbol }}
                                    </small>
                                    @endif
                                </td>
                                <td>{{ $stock->item?->ingredient_name ?? '-' }}</td>
                                <td class="text-center">
                                    <strong>{{ rtrim(rtrim(number_format($stock->qty_total_display, 3, '.', ','), '0'), '.') }}</strong> {{ $stock->uom?->symbol }}
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-{{ $stock->qty_available > 0 ? 'success' : 'default' }}">
                                        {{ rtrim(rtrim(number_format($stock->qty_available_display, 3, '.', ','), '0'), '.') }} {{ $stock->uom?->symbol }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @php
                                        $qcColors = [
                                            'Check QC' => 'warning',
                                            'Release' => 'success',
                                            'Tolak' => 'danger',
                                            'Karantina' => 'info',
                                        ];
                                        $qcColor = $qcColors[$stock->status_qc] ?? 'default';
                                    @endphp
                                    <span class="badge badge-{{ $qcColor }}">{{ $stock->status_qc }}</span>
                                </td>
                                <td class="text-center">{{ \Carbon\Carbon::parse($stock->date_in)->format('d/m/Y') }}</td>
                                <td class="text-center">
                                    @if($stock->expiry_date)
                                        {{ \Carbon\Carbon::parse($stock->expiry_date)->format('d/m/Y') }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('warehouse.gudang-bb.show', $stock->id) }}" class="btn btn-xs btn-info" title="Lihat Detail">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="alert alert-success" style="margin-top:10px">
                    <i class="fa fa-info-circle"></i> <strong>Total {{ $stocks->count() }} batch</strong> stok sudah masuk dari PO ini.
                </div>
                @endif

                {{-- Action Buttons --}}
                <div class="form-group" style="margin-top: 20px;">
                    <a href="{{ route('warehouse.gudang-bb.pembelian') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <a href="{{ route('procurement-orders.pdf', $po->id) }}" target="_blank" class="btn btn-danger">
                        <i class="fa fa-file-pdf-o"></i> Print PDF
                    </a>
                    @can('wh-ing.purchase.receive')
                    @if($hasIngredientPending && in_array($po->status, ['Sent', 'InDelivery', 'Partial', 'Return']))
                    <a href="{{ route('warehouse.penerimaan-po.create', ['po_id' => $po->id]) }}" class="btn btn-primary">
                        <i class="fa fa-inbox"></i> Terima Barang
                    </a>
                    @endif
                    @endcan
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
