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
                                        <td>{{ $delivery->customer->full_name ?? '-' }}</td>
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
                            <table class="table table-bordered table-hover">
                                <thead class="bg-light">
                                    <tr>
                                        <th width="3%">No</th>
                                        <th width="15%">Formula</th>
                                        <th width="25%">Produk</th>
                                        <th width="10%">Netto</th>
                                        <th width="7%">Qty</th>
                                        <th width="12%">Status</th>
                                        <th width="20%">Feedback</th>
                                        <th width="18%">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($delivery->items as $index => $item)
                                    <tr>
                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td><strong class="text-primary">{{ $item->formula->formula_no ?? '-' }}</strong></td>
                                        <td>{{ $item->formula->product_name ?? '-' }}</td>
                                        <td>{{ $item->netto_custom == floor($item->netto_custom) ? number_format($item->netto_custom, 0) : number_format($item->netto_custom, 2) }} {{ $item->unit->symbol ?? '' }}</td>
                                        <td class="text-center">{{ $item->qty_send }}</td>
                                        <td>
                                            <span class="badge {{ $item->status_color }}">{{ $item->status_label }}</span>
                                            @if($item->feedback_date)
                                                <br><small class="text-muted">{{ $item->feedback_date->format('d/m H:i') }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            @if($item->feedback_notes)
                                                <small>{{ Str::limit($item->feedback_notes, 60) }}</small>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($item->remark_item)
                                                <small>{{ $item->remark_item }}</small>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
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
                                    <tr>
                                        <td><strong>No. Telepon</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->sender->phone ?? '-' }}</td>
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
                                        <td>{{ $delivery->customer->full_name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>No. Telepon</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->customer->phone ?? '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="form-group">
                    @if($delivery->status_delivery === 'draft')
                        <a href="{{ route('delivery-note.edit', $delivery->id) }}" class="btn btn-warning">
                            <i class="fa fa-edit"></i> Edit
                        </a>
                    @endif
                    
                    @if(in_array($delivery->status_delivery, ['draft', 'sent']))
                        <a href="{{ route('delivery-note.print', $delivery->id) }}" class="btn btn-success" target="_blank">
                            <i class="fa fa-print"></i> Cetak Surat Jalan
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

<!-- Modal Aktivitas Trial -->
<div class="modal fade" id="activityModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-history"></i> Aktivitas Trial: <span id="modal-formula"></span></h4>
            </div>
            <div class="modal-body">
                <div id="activity-content">
                    <!-- Activity items will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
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

.bg-light {
    background-color: #f5f5f5;
}

.activity-feed {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.activity-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 10px;
    background-color: #f9f9f9;
    border-left: 3px solid #3498db;
    border-radius: 4px;
}

.activity-item i {
    margin-top: 3px;
    font-size: 16px;
}

.activity-item .activity-details {
    flex: 1;
}

.activity-item .activity-details strong {
    display: block;
    color: #2c3e50;
    margin-bottom: 4px;
}

.activity-item .activity-details .text-muted {
    display: block;
    font-size: 12px;
    line-height: 1.5;
}

.activity-item.latest-trial {
    background-color: #e8f5e9;
    border-left-color: #27ae60;
}

.activity-item.latest-trial i {
    color: #27ae60 !important;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('.btn-activity').on('click', function() {
        const formula = $(this).data('formula');
        const trialsData = $(this).data('trials');
        
        $('#modal-formula').text(formula);
        
        let activityHtml = '';
        
        if (trialsData && trialsData.length > 0) {
            activityHtml = '<div class="activity-feed">';
            
            trialsData.forEach(function(trial, index) {
                const creatorName = trial.creator ? trial.creator.name : '-';
                const createdDate = new Date(trial.created_at);
                const formattedDate = createdDate.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
                
                const isLatest = index === 0;
                const latestBadge = isLatest ? '<span class="badge badge-success" style="margin-left: 8px;">Terbaru</span>' : '';
                
                activityHtml += `
                    <div class="activity-item ${isLatest ? 'latest-trial' : ''}">
                        <i class="fa fa-flask text-primary"></i>
                        <div class="activity-details">
                            <strong>${trial.formula_no} ${latestBadge}</strong>
                            <span class="text-muted">Dibuat oleh: ${creatorName}</span>
                            <span class="text-muted">Tanggal: ${formattedDate}</span>
                        </div>
                    </div>
                `;
            });
            
            activityHtml += '</div>';
        } else {
            activityHtml = '<div class="alert alert-info"><i class="fa fa-info-circle"></i> Belum ada trial untuk formula ini.</div>';
        }
        
        $('#activity-content').html(activityHtml);
        $('#activityModal').modal('show');
    });
});
</script>
@endpush