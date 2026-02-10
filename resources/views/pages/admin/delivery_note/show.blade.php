@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-eye"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <!-- Header Information -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">Informasi Surat Jalan</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>No. Surat Jalan</strong></td>
                                        <td width="5%">:</td>
                                        <td>{{ $delivery->sj_no }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Tanggal Pengiriman</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->delivery_date->format('d F Y') }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status</strong></td>
                                        <td>:</td>
                                        <td>
                                            @php
                                                $statusLabels = [
                                                    'draft' => ['Draft', 'badge-secondary'],
                                                    'sent' => ['Terkirim', 'badge-info'],
                                                    'received' => ['Diterima', 'badge-success'],
                                                    'cancelled' => ['Dibatalkan', 'badge-danger']
                                                ];
                                                $statusInfo = $statusLabels[$delivery->status_delivery] ?? [$delivery->status_delivery, 'badge-secondary'];
                                            @endphp
                                            <span class="badge {{ $statusInfo[1] }}">{{ $statusInfo[0] }}</span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Customer</strong></td>
                                        <td width="5%">:</td>
                                        <td>{{ $delivery->customer->nama_customer ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Alamat Pengiriman</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->delivery_address }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Dibuat Pada</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->created_at->format('d F Y H:i') }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Items Section -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">Detail Item Sampel</h4>
                    </div>
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="20%">Formula</th>
                                        <th width="15%">Tanggal Formula</th>
                                        <th width="25%">Nama Produk</th>
                                        <th width="10%">Netto</th>
                                        <th width="10%">Satuan</th>
                                        <th width="5%">Qty</th>
                                        <th width="10%">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($delivery->items as $index => $item)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            <strong class="text-primary">{{ $item->formula->formula_no ?? '-' }}</strong>
                                        </td>
                                        <td>{{ $item->formula->created_at ? $item->formula->created_at->format('d/m/Y') : '-' }}</td>
                                        <td>{{ $item->formula->product_name ?? '-' }}</td>
                                        <td>{{ $item->netto_custom == floor($item->netto_custom) ? number_format($item->netto_custom, 0) : number_format($item->netto_custom, 2) }}</td>
                                        <td>
                                            {{ $item->unit->symbol ? $item->unit->symbol . ' - ' : '' }}{{ $item->unit->name ?? '-' }}
                                        </td>
                                        <td>{{ $item->qty_send }}</td>
                                        <td>{{ $item->remark_item ?: '-' }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">Tidak ada item</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Sender and Receiver Information -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">Informasi Pengirim & Penerima</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Pengirim (Staff)</strong></td>
                                        <td width="5%">:</td>
                                        <td>{{ $delivery->sender->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Divisi</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->sender->division->nama_divisi ?? '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Penerima</strong></td>
                                        <td width="5%">:</td>
                                        <td>{{ $delivery->receiver_name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Lokasi</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->customer->nama_customer ?? '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="form-group">
                    @if(in_array($delivery->status_delivery, ['draft', 'sent']))
                        <a href="{{ route('delivery-note.print', $delivery->id) }}" class="btn btn-success" target="_blank">
                            <i class="fa fa-print"></i> Cetak Surat Jalan
                        </a>
                    @endif
                    
                    @if($delivery->status_delivery === 'draft')
                        <a href="{{ route('delivery-note.edit', $delivery->id) }}" class="btn btn-warning">
                            <i class="fa fa-edit"></i> Edit
                        </a>
                    @endif
                    
                    <a href="{{ route('delivery-note.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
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
    padding: 5px 8px;
}

.panel-body .table {
    margin-bottom: 0;
}

.badge {
    font-size: 11px;
    padding: 4px 8px;
}
</style>
@endpush