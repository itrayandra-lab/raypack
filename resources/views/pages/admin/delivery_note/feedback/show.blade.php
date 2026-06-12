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
                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-6">
                        <table class="table table-borderless table-condensed">
                            <tr>
                                <td width="35%"><strong>No. Surat Jalan</strong></td>
                                <td width="5%">:</td>
                                <td>{{ $delivery->sj_no }}</td>
                            </tr>
                            <tr>
                                <td><strong>Customer</strong></td>
                                <td>:</td>
                                <td>{{ $delivery->customer->full_name ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless table-condensed">
                            <tr>
                                <td width="35%"><strong>Tanggal Kirim</strong></td>
                                <td width="5%">:</td>
                                <td>{{ $delivery->delivery_date->format('d/m/Y') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Pengirim</strong></td>
                                <td>:</td>
                                <td>{{ $delivery->sender->name ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="bg-light">
                            <tr>
                                <th width="3%">No</th>
                                <th width="12%">Formula</th>
                                <th width="20%">Produk</th>
                                <th width="8%">Netto</th>
                                <th width="5%">Qty</th>
                                <th width="10%">Status</th>
                                <th width="25%">Feedback</th>
                                <th width="17%">Action</th>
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
                                        @php $notes = json_decode($item->feedback_notes, true) ?? []; @endphp
                                        @if(is_array($notes) && count($notes) > 0)
                                            <ul style="margin:0;padding-left:16px;font-size:12px;">
                                                @foreach($notes as $note)
                                                    <li style="margin-bottom:4px;">
                                                        <span>{{ $note['note'] ?? '' }}</span>
                                                        <br><small class="text-muted">— {{ $note['name'] ?? 'User #'.($note['by'] ?? '') }}, {{ \Carbon\Carbon::parse($note['at'] ?? '')->format('d/m H:i') }}</small>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @php
                                        $canEditFeedback = $item->status_item === 'pending'
                                            ? auth()->user()->can('create sample feedback')
                                            : auth()->user()->can('edit sample feedback');
                                    @endphp
                                    @if($canEditFeedback)
                                        @php
                                            $notesJson = htmlspecialchars($item->feedback_notes ?? '[]', ENT_QUOTES);
                                        @endphp
                                        <button type="button" class="btn btn-primary btn-xs btn-feedback"
                                            data-item-id="{{ $item->id }}"
                                            data-formula="{{ $item->formula->formula_no ?? '-' }}"
                                            data-status="{{ $item->status_item }}"
                                            data-notes='{{ $notesJson }}'>
                                            <i class="fa fa-edit"></i>
                                            {{ $item->status_item === 'pending' ? 'Beri Feedback' : 'Edit Feedback' }}
                                        </button>
                                    @elseif($item->feedbackBy)
                                        <small class="text-muted">{{ $item->feedbackBy->name }}</small>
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

                <div class="form-group" style="margin-top: 15px;">
                    <a href="{{ route('delivery-note.feedback.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="feedbackModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-comments"></i> Feedback Formula: <span id="modal-formula"></span></h4>
            </div>
            <form id="feedback-form">
                @csrf
                <input type="hidden" id="item-id" name="item_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Status <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-control" required>
                            <option value="">-- Pilih Status --</option>
                            <option value="received">✅ Diterima Customer</option>
                            <option value="revision">🔄 Perlu Revisi</option>
                            <option value="cancelled">❌ Ditolak Customer</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Catatan Feedback</label>
                        <textarea name="feedback_notes" id="feedback_notes" class="form-control" rows="3" placeholder="Catatan dari customer..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan Feedback
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.table-borderless td {
    border: none !important;
    padding: 3px 8px !important;
}
.table-condensed td {
    padding: 3px 8px !important;
}
.bg-light {
    background-color: #f5f5f5;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('.btn-feedback').on('click', function() {
        const itemId = $(this).data('item-id');
        const formula = $(this).data('formula');
        const status = $(this).data('status');
        const notes = $(this).data('notes');
        
        $('#item-id').val(itemId);
        $('#modal-formula').text(formula);
        $('#status').val(status && status !== 'pending' ? status : '');
        $('#feedback_notes').val('');
        $('#feedbackModal').modal('show');
    });

    $('#feedback-form').on('submit', function(e) {
        e.preventDefault();
        
        const itemId = $('#item-id').val();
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
        
        $.ajax({
            url: "{{ route('delivery-note.feedback.update-item-status', ':id') }}".replace(':id', itemId),
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                status: status,
                feedback_notes: feedbackNotes
            },
            success: function(response) {
                if (response.success) {
                    $('#feedbackModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                }
            },
            error: function(xhr) {
                let errorMessage = 'Terjadi kesalahan saat menyimpan feedback';
                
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
    });

});
</script>
@endpush
