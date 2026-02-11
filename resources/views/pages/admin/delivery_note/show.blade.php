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
                                                    'revision' => ['Revisi', 'badge-warning'],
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
                                        <th width="{{ $delivery->status_delivery === 'revision' ? '5' : '10' }}%">Keterangan</th>
                                        @if($delivery->status_delivery === 'revision')
                                        <th width="10%">Action</th>
                                        @endif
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
                                        @if($delivery->status_delivery === 'revision')
                                        <td>
                                            @can('create trial')
                                                @if($delivery->is_approved)
                                                    <span class="badge badge-success"><i class="fa fa-check"></i> Approved</span>
                                                @else
                                                    <a href="{{ route('formulas.create-trial', $item->formula_id) }}" 
                                                       class="btn btn-warning btn-xs approve-trial-btn" 
                                                       data-delivery-id="{{ $delivery->id }}"
                                                       title="Buat Trial Baru">
                                                        <i class="fa fa-flask"></i> Trial Baru
                                                    </a>
                                                @endif
                                            @else
                                            <span class="text-muted">-</span>
                                            @endcan
                                        </td>
                                        @endif
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="{{ $delivery->status_delivery === 'revision' ? '9' : '8' }}" class="text-center text-muted">Tidak ada item</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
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
                        @if($delivery->feedback_notes)
                        <div class="alert alert-{{ $delivery->status_delivery === 'received' ? 'success' : ($delivery->status_delivery === 'revision' ? 'warning' : 'danger') }}">
                            <strong><i class="fa fa-info-circle"></i> Catatan:</strong>
                            <p style="margin-top: 10px; margin-bottom: 0;">{{ $delivery->feedback_notes }}</p>
                        </div>
                        @endif
                        
                        <div class="text-muted" style="font-size: 12px;">
                            @if($delivery->feedback_date)
                            <i class="fa fa-clock-o"></i> Tanggal Feedback: {{ $delivery->feedback_date->format('d F Y H:i') }}
                            @endif
                            @if($delivery->feedbackBy)
                                <br><i class="fa fa-user"></i> Oleh: {{ $delivery->feedbackBy->name }}
                            @endif
                        </div>
                    </div>
                </div>
                @endif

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

@push('scripts')
<script>
$(document).ready(function() {
    $('.approve-trial-btn').on('click', function(e) {
        e.preventDefault();
        const url = $(this).attr('href');
        const deliveryId = $(this).data('delivery-id');
        
        Swal.fire({
            title: 'Konfirmasi',
            text: 'Apakah Anda yakin ingin membuat trial baru? Surat jalan akan ditandai sebagai sedang direvisi.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#f0ad4e',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Buat Trial',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                // Update is_approved to true
                $.ajax({
                    url: "{{ route('delivery-note.index') }}/" + deliveryId + "/approve",
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        // Redirect to create trial page
                        window.location.href = url;
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Gagal menyetujui delivery note'
                        });
                    }
                });
            }
        });
    });
});
</script>
@endpush