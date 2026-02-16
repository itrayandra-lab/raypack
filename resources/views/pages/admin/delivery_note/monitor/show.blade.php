@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-desktop"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <!-- Alert Info -->
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Monitoring:</strong> Halaman ini menampilkan detail lengkap surat jalan sampel untuk keperluan monitoring dan tracking pengiriman.
                </div>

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
                                                    'revision' => ['Revisi', 'badge-warning'],
                                                    'cancelled' => ['Dibatalkan', 'badge-danger']
                                                ];
                                                $statusInfo = $statusLabels[$delivery->status_delivery] ?? [$delivery->status_delivery, 'badge-secondary'];
                                            @endphp
                                            <span class="badge {{ $statusInfo[1] }}">{{ $statusInfo[0] }}</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Dibuat Pada</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->created_at->format('d F Y H:i') }}</td>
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
                                        <td><strong>Pengirim</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->sender->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Divisi Pengirim</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->sender->division->division_name ?? '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Feedback Section (if status has feedback) -->
                @if(in_array($delivery->status_delivery, ['received', 'revision', 'cancelled']) && ($delivery->feedback_notes || $delivery->feedback_date))
                <div class="panel panel-{{ $delivery->status_delivery === 'received' ? 'success' : ($delivery->status_delivery === 'revision' ? 'warning' : 'danger') }}">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <i class="fa fa-{{ $delivery->status_delivery === 'received' ? 'check-circle' : ($delivery->status_delivery === 'revision' ? 'exclamation-triangle' : 'times-circle') }}"></i> 
                            {{ $delivery->status_delivery === 'received' ? 'Keterangan Penerimaan' : ($delivery->status_delivery === 'revision' ? 'Keterangan Revisi' : 'Keterangan Pembatalan') }}
                        </h4>
                    </div>
                    <div class="panel-body">
                    </div>
                </div>
                @endif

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
                                        <th width="18%">Formula</th>
                                        <th width="12%">Tanggal Formula</th>
                                        <th width="20%">Nama Produk</th>
                                        <th width="15%">Request Asal</th>
                                        <th width="8%">Netto</th>
                                        <th width="10%">Satuan</th>
                                        <th width="5%">Qty</th>
                                        <th width="7%">Keterangan</th>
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
                                        <td>
                                            @if($item->formula && $item->formula->sampleRequest)
                                                <small class="text-info">{{ $item->formula->sampleRequest->no_request }}</small>
                                            @else
                                                <small class="text-muted">-</small>
                                            @endif
                                        </td>
                                        <td>{{ $item->netto_custom == floor($item->netto_custom) ? number_format($item->netto_custom, 0) : number_format($item->netto_custom, 2) }}</td>
                                        <td>
                                            {{ $item->unit->symbol ? $item->unit->symbol . ' - ' : '' }}{{ $item->unit->name ?? '-' }}
                                        </td>
                                        <td>{{ $item->qty_send }}</td>
                                        <td>{{ $item->remark_item ?: '-' }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">Tidak ada item</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- BPOM Information Section -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">Informasi BPOM Terkait</h4>
                    </div>
                    <div class="panel-body">
                        @php
                            $bpomProducts = collect();
                            foreach($delivery->items as $item) {
                                if($item->formula) {
                                    $bpomProduct = \App\Models\BpomProduct::with(['bpom.brand', 'nettos.uom', 'packagingTypes'])
                                        ->where('formula_id', $item->formula->id)
                                        ->first();
                                    if($bpomProduct) {
                                        $bpomProducts->push($bpomProduct);
                                    }
                                }
                            }
                            $bpomProducts = $bpomProducts->unique('id');
                        @endphp

                        @if($bpomProducts->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th width="5%">No</th>
                                            <th width="12%">Kode BPOM</th>
                                            <th width="15%">Formula</th>
                                            <th width="15%">Nama Merek</th>
                                            <th width="18%">Nama Produk</th>
                                            <th width="10%">Bentuk</th>
                                            <th width="15%">Netto</th>
                                            <th width="10%">Kemasan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($bpomProducts as $index => $bpomProduct)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>
                                                <strong class="text-success">{{ $bpomProduct->bpom->code ?? '-' }}</strong>
                                            </td>
                                            <td>
                                                <strong class="text-primary">{{ $bpomProduct->formula->formula_no ?? '-' }}</strong>
                                            </td>
                                            <td>{{ $bpomProduct->bpom->brand->brand_name ?? '-' }}</td>
                                            <td>{{ $bpomProduct->product_name ?? '-' }}</td>
                                            <td>{{ $bpomProduct->product_form ?? '-' }}</td>
                                            <td>
                                                @if($bpomProduct->nettos && $bpomProduct->nettos->count() > 0)
                                                    @foreach($bpomProduct->nettos as $netto)
                                                        <span class="badge badge-info">{{ $netto->formatted_netto }}</span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($bpomProduct->packagingTypes && $bpomProduct->packagingTypes->count() > 0)
                                                    {{ $bpomProduct->packagingTypes->pluck('name')->implode(', ') }}
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-warning">
                                <i class="fa fa-exclamation-triangle"></i>
                                <strong>Informasi:</strong> Belum ada data BPOM untuk formula yang dikirim dalam surat jalan ini.
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Receiver Information -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">Informasi Penerima</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Nama Penerima</strong></td>
                                        <td width="5%">:</td>
                                        <td>{{ $delivery->receiver_name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Lokasi Penerima</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->customer->nama_customer ?? '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Total Item</strong></td>
                                        <td width="5%">:</td>
                                        <td>{{ $delivery->items->count() }} Item</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Last Update</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->updated_at->format('d F Y H:i') }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="form-group">
                    <a href="{{ route('delivery-note.print', $delivery->id) }}" class="btn btn-success" target="_blank">
                        <i class="fa fa-print"></i> Cetak Surat Jalan
                    </a>
                    
                    <a href="{{ route('delivery-note.monitor.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali ke Monitoring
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

.text-info {
    color: #5bc0de !important;
}

.badge-info {
    background-color: #5bc0de;
    margin-right: 5px;
    margin-bottom: 3px;
    display: inline-block;
}
</style>
@endpush