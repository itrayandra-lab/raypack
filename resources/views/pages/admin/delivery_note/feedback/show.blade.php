@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-comments"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <!-- Alert Info -->
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Halaman ini digunakan untuk memberikan feedback terhadap sampel yang telah dikirim kepada customer. 
                    Marketing dapat melihat detail pengiriman dan memberikan feedback berdasarkan respon customer.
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
                                        <td><strong>Pengirim</strong></td>
                                        <td>:</td>
                                        <td>{{ $delivery->sender->name ?? '-' }} ({{ $delivery->sender->division->nama_divisi ?? '-' }})</td>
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

                <!-- Feedback Section -->
                <div class="panel panel-warning">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <i class="fa fa-comments"></i> Status & Feedback Pengiriman
                        </h4>
                    </div>
                    <div class="panel-body">
                        @if($delivery->status_delivery == 'sent')
                            <div class="alert alert-warning">
                                <i class="fa fa-clock-o"></i>
                                <strong>Status:</strong> Sampel telah dikirim dan menunggu konfirmasi dari Marketing.
                                Silakan update status setelah mendapat feedback dari customer.
                            </div>
                            
                            <form id="feedback-form">
                                @csrf
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Update Status <span class="text-danger">*</span></label>
                                            <select name="status" id="status" class="form-control" required>
                                                <option value="">-- Pilih Status --</option>
                                                <option value="received">✅ Diterima Customer</option>
                                                <option value="revision">🔄 Revisi</option>
                                                <option value="cancelled">❌ Ditolak Customer</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Tanggal Feedback</label>
                                            <input type="text" class="form-control" value="{{ date('d/m/Y H:i') }}" readonly>
                                            <small class="text-muted">Otomatis saat update status</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label>Catatan Feedback</label>
                                    <textarea name="feedback_notes" id="feedback_notes" class="form-control" rows="4" 
                                              placeholder="Masukkan catatan feedback dari customer atau alasan penolakan..."></textarea>
                                    <small class="text-muted">Opsional - Catatan tambahan mengenai feedback customer</small>
                                </div>
                                
                                <div class="form-group">
                                    
                                    <a href="{{ route('delivery-note.feedback.index') }}" class="btn btn-default">
                                        <i class="fa fa-arrow-left"></i> Kembali
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-save"></i> Update Status & Simpan Feedback
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="alert alert-info">
                                <i class="fa fa-info-circle"></i>
                                <strong>Status Saat Ini:</strong> 
                                @if($delivery->status_delivery == 'received')
                                    Sampel telah diterima customer
                                @elseif($delivery->status_delivery == 'cancelled')
                                    Sampel ditolak customer
                                @else
                                    {{ ucfirst($delivery->status_delivery) }}
                                @endif
                            </div>
                            
                            @if($delivery->feedback_notes || $delivery->feedback_date)
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h5 class="panel-title">Riwayat Feedback</h5>
                                    </div>
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <strong>Tanggal Feedback:</strong><br>
                                                {{ $delivery->feedback_date ? $delivery->feedback_date->format('d F Y H:i') : '-' }}
                                            </div>
                                            <div class="col-md-6">
                                                <strong>Feedback oleh:</strong><br>
                                                {{ $delivery->feedbackBy->name ?? '-' }}
                                            </div>
                                        </div>
                                        
                                        @if($delivery->feedback_notes)
                                            <div class="row" style="margin-top: 15px;">
                                                <div class="col-md-12">
                                                    <strong>Catatan Feedback:</strong><br>
                                                    <div class="well well-sm">{{ $delivery->feedback_notes }}</div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            
                            <div class="form-group">
                                @if(in_array($delivery->status_delivery, ['sent', 'received']))
                                    <a href="{{ route('delivery-note.print', $delivery->id) }}" class="btn btn-success" target="_blank">
                                        <i class="fa fa-print"></i> Cetak Surat Jalan
                                    </a>
                                @endif
                                
                                <a href="{{ route('delivery-note.feedback.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                            </div>
                        @endif
                    </div>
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

.well {
    background-color: #f5f5f5;
    border: 1px solid #e3e3e3;
    border-radius: 4px;
    padding: 10px;
    margin: 0;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('#feedback-form').on('submit', function(e) {
        e.preventDefault();
        
        const status = $('#status').val();
        const feedbackNotes = $('#feedback_notes').val();
        
        if (!status) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Silakan pilih status terlebih dahulu'
            });
            return;
        }
        
        Swal.fire({
            title: 'Konfirmasi',
            text: 'Apakah Anda yakin ingin mengupdate status pengiriman ini?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Update!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('delivery-note.feedback.update-status', $delivery->id) }}",
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        status: status,
                        feedback_notes: feedbackNotes
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message || 'Terjadi kesalahan'
                            });
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = 'Terjadi kesalahan saat mengupdate status';
                        
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            const errors = xhr.responseJSON.errors;
                            errorMessage = Object.values(errors).flat().join('\n');
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: errorMessage
                        });
                    }
                });
            }
        });
    });
});
</script>
@endpush