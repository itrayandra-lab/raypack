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
                                        <td width="30%"><strong>No. Surat Jalan</strong></td>
                                        <td width="5%">:</td>
                                        <td>{{ $delivery->sj_no }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Tanggal Pengiriman</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->formatted_delivery_date }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Customer</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->customer->nama_customer ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status</strong></td>
                                        <td>:</td>
                                        <td>
                                            <span class="badge {{ $delivery->status_color }}">
                                                {{ $delivery->status_label }}
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="30%"><strong>Pengirim (Staff)</strong></td>
                                        <td width="5%">:</td>
                                        <td>{{ $delivery->sender->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Divisi</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->sender->division->nama_divisi ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Nama Penerima</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->receiver_name }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Alamat Pengiriman</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->delivery_address }}</td>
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
                                        <th width="20%">Formula / Request</th>
                                        <th width="12%">Tanggal Formula</th>
                                        <th width="20%">Nama Produk</th>
                                        <th width="10%">Satuan</th>
                                        <th width="10%">Netto</th>
                                        <th width="8%">Qty</th>
                                        <th width="15%">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($delivery->items as $index => $item)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>
                                                <div>
                                                    <strong class="text-primary">{{ $item->formula->formula_no }}</strong>
                                                    @if($item->formula->sampleRequest)
                                                        <br><small class="text-muted">Request: {{ $item->formula->sampleRequest->request_no }}</small>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>{{ $item->formula->created_at->format('d/m/Y') }}</td>
                                            <td>{{ $item->formula->product_name }}</td>
                                            <td>
                                                @if($item->unit)
                                                    {{ $item->unit->symbol ? $item->unit->symbol . ' - ' : '' }}{{ $item->unit->name }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ number_format($item->netto_custom, 2) }}</td>
                                            <td>{{ $item->qty_send }}</td>
                                            <td>{{ $item->remark_item ?: '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">
                                                <i class="fa fa-info-circle"></i> Tidak ada item dalam surat jalan ini
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="form-group">
                    @if($delivery->status_delivery === 'draft')
                        <a href="{{ route('sample-deliveries.edit', $delivery->id) }}" class="btn btn-warning">
                            <i class="fa fa-edit"></i> Edit Surat Jalan
                        </a>
                    @endif
                    
                    @if(in_array($delivery->status_delivery, ['draft', 'sent']))
                        <a href="{{ route('sample-deliveries.print', $delivery->id) }}" class="btn btn-info" target="_blank">
                            <i class="fa fa-print"></i> Cetak SJS
                        </a>
                    @endif
                    
                    <a href="{{ route('sample-deliveries.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Show page - no status update functionality needed
// Status updates are handled in the index table
</script>
@endpush