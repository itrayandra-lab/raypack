@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                {{-- Info PO --}}
                <div class="alert alert-{{ $po->status === 'Return' ? 'warning' : 'info' }}" style="margin-bottom:16px">
                    <strong>Pesanan Pembelian:</strong> {{ $po->po_number }} &nbsp;|&nbsp;
                    <strong>Supplier:</strong> {{ $po->supplier?->full_name ?? '-' }} &nbsp;|&nbsp;
                    <strong>Tanggal PO:</strong> {{ $po->po_date->format('d/m/Y') }}
                    @if($po->status === 'Return')
                    &nbsp;|&nbsp; <span class="label label-warning"><i class="fa fa-undo"></i> Penerimaan Barang Pengganti dari Retur</span>
                    @endif
                </div>

                <form action="{{ route('warehouse.penerimaan-po.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="procurement_order_id" value="{{ $po->id }}">

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Terima <span class="text-danger">*</span></label>
                                <input type="date" name="received_date" class="form-control"
                                    value="{{ old('received_date', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>No. Surat Jalan</label>
                                <input type="text" name="delivery_note" class="form-control"
                                    value="{{ old('delivery_note') }}" placeholder="No. Surat Jalan">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nama Pengirim</label>
                                <input type="text" name="sender_name" class="form-control"
                                    value="{{ old('sender_name') }}" placeholder="Nama pengirim">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Lampiran Surat Jalan</label>
                                <input type="file" name="attachment_file" class="form-control"
                                    accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                                <small class="text-muted">Maks 10MB</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="notes" class="form-control" rows="2"
                                    placeholder="Catatan tambahan...">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h4 style="margin-bottom:8px">Item Barang dari PO</h4>
                    <p class="text-muted" style="font-size:12px; margin-bottom:16px">
                        <i class="fa fa-info-circle"></i> Isi jumlah yang benar-benar diterima. Kosongkan atau isi 0 jika item belum datang.
                    </p>

                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="bg-light">
                                <tr>
                                    <th width="20%">Nama Barang</th>
                                    <th width="8%" class="text-center">Qty PO</th>
                                    <th width="12%" class="text-center">Sudah Diterima</th>
                                    <th width="8%" class="text-center">Sisa</th>
                                    <th width="10%" class="text-center">Qty Terima <span class="text-danger">*</span></th>
                                    <th width="12%" class="text-center">Batch Number</th>
                                    <th width="10%" class="text-center">Expired Date</th>
                                    <th width="10%" class="text-center">COA</th>
                                    <th width="10%" class="text-center">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($po->items as $idx => $item)
                                @php $isIngredient = $item->item_type === 'INGREDIENT'; @endphp
                                <tr class="{{ (!$isIngredient || $item->qty_sisa <= 0) ? 'tr-done' : '' }}"
                                    style="{{ !$isIngredient ? 'opacity:0.55; background:#f9f9f9;' : '' }}">
                                    <td>
                                        <strong>{{ $item->item_name }}</strong>
                                        @if(!$isIngredient)
                                            <br><span class="label label-default" style="font-size:9px;"><i class="fa fa-info-circle"></i> Bukan gudang ini</span>
                                        @elseif($item->qty_sisa <= 0)
                                            <br><span class="label label-success" style="font-size:10px;"><i class="fa fa-check"></i> Sudah Lengkap</span>
                                        @endif
                                        <input type="hidden" name="items[{{ $idx }}][procurement_order_item_id]" value="{{ $item->id }}">
                                        <input type="hidden" name="items[{{ $idx }}][description]" value="{{ $item->item_name }}">
                                        <input type="hidden" name="items[{{ $idx }}][unit_id]" value="{{ $item->uom_id }}">
                                        @if(!$isIngredient || $item->qty_sisa <= 0)
                                            <input type="hidden" name="items[{{ $idx }}][qty]" value="0">
                                            <input type="hidden" name="items[{{ $idx }}][netto]" value="">
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        {{ rtrim(rtrim(number_format($item->quantity, 3), '0'), '.') }}
                                        <small class="text-muted">{{ $item->uom?->symbol }}</small>
                                    </td>
                                    <td class="text-center">
                                        <div style="margin-bottom: 3px;">
                                            <span class="{{ $item->qty_sudah_diterima > 0 ? 'text-success' : 'text-muted' }}" style="font-size: 16px; font-weight: 700;">
                                                {{ rtrim(rtrim(number_format($item->qty_sudah_diterima, 3), '0'), '.') }}
                                            </span>
                                            <small class="text-muted" style="font-size: 11px;">{{ $item->uom?->symbol }}</small>
                                        </div>
                                        @if($item->previous_notes && count($item->previous_notes) > 0)
                                        <div style="margin-top: 8px; text-align: left;">
                                            @foreach($item->previous_notes as $noteIdx => $note)
                                            <div style="background: #e8f4f8; border-left: 3px solid #3498db; padding: 6px 8px; margin-bottom: 4px; border-radius: 3px; font-size: 11px;">
                                                <div style="color: #555; margin-bottom: 3px; display: flex; justify-content: space-between; align-items: center;">
                                                    <span><i class="fa fa-calendar" style="font-size: 10px;"></i> {{ $note['date'] }}</span>
                                                    <span class="badge badge-info" style="font-size: 9px; padding: 2px 6px;">{{ rtrim(rtrim(number_format($note['qty'], 2), '0'), '.') }} {{ $item->uom?->symbol }}</span>
                                                </div>
                                                <div class="note-text-{{ $idx }}-{{ $noteIdx }}" style="color: #333; line-height: 1.4;">
                                                    @if(strlen($note['notes']) > 40)
                                                        <span class="note-short">{{ substr($note['notes'], 0, 40) }}...</span>
                                                        <span class="note-full" style="display: none;">{{ $note['notes'] }}</span>
                                                        <a href="javascript:void(0)" class="toggle-note" data-target="{{ $idx }}-{{ $noteIdx }}" style="color: #2980b9; font-weight: 600; font-size: 10px; margin-left: 3px;">lihat</a>
                                                    @else
                                                        {{ $note['notes'] }}
                                                    @endif
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <span class="{{ $item->qty_sisa > 0 ? 'text-primary font-weight-bold' : 'text-muted' }}">
                                            {{ rtrim(rtrim(number_format($item->qty_sisa, 3), '0'), '.') }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($isIngredient && $item->qty_sisa > 0)
                                        <div class="input-group input-group-sm">
                                            <input type="number" name="items[{{ $idx }}][qty]"
                                                class="form-control text-right"
                                                value="{{ rtrim(rtrim(number_format($item->qty_sisa, 3, '.', ''), '0'), '.') }}"
                                                min="0" step="0.001" required
                                                style="font-size:14px; font-weight:bold">
                                            <span class="input-group-addon">{{ $item->uom?->symbol }}</span>
                                        </div>
                                        <input type="hidden" name="items[{{ $idx }}][netto]" value="">
                                        @elseif($isIngredient && $item->qty_sisa <= 0)
                                        <span class="text-muted" style="font-size: 12px;"><i class="fa fa-check-circle text-success"></i> Selesai</span>
                                        @else
                                        <span class="text-muted" style="font-size: 12px;">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($isIngredient && $item->qty_sisa > 0)
                                        <input type="text" name="items[{{ $idx }}][batch_number]"
                                            class="form-control input-sm"
                                            value="{{ old("items.{$idx}.batch_number") }}"
                                            placeholder="Batch number">
                                        <small class="text-muted" style="font-size:10px">Optional</small>
                                        @else
                                        <span class="text-muted" style="font-size: 11px;">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($isIngredient && $item->qty_sisa > 0)
                                        <input type="date" name="items[{{ $idx }}][expired_date]"
                                            class="form-control input-sm"
                                            value="{{ old("items.{$idx}.expired_date") }}">
                                        <small class="text-muted" style="font-size:10px">Optional</small>
                                        @else
                                        <span class="text-muted" style="font-size: 11px;">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($isIngredient && $item->qty_sisa > 0)
                                        <input type="file" name="items[{{ $idx }}][coa_file]"
                                            class="form-control input-sm"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            style="font-size:11px; padding:4px">
                                        <small class="text-muted" style="font-size:10px">PDF/Image</small>
                                        @else
                                        <span class="text-muted" style="font-size: 11px;">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($isIngredient && $item->qty_sisa > 0)
                                        <input type="text" name="items[{{ $idx }}][notes]"
                                            class="form-control input-sm"
                                            value="{{ old("items.{$idx}.notes") }}"
                                            placeholder="Opsional">
                                        @else
                                        <span class="text-muted" style="font-size: 11px;">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div style="margin-top:16px">
                        <a href="{{ route('warehouse.gudang-bb.pembelian') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Penerimaan
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.bg-light { background-color: #f5f5f5; }
.font-weight-bold { font-weight: 600; }
.table > thead > tr > th { font-size: 11px; font-weight: 600; vertical-align: middle; }
.table > tbody > tr > td { vertical-align: top; padding: 10px 8px; font-size: 12px; }
.input-group-addon { min-width: 50px; text-align: center; font-weight: 600; }
.toggle-note { text-decoration: none; cursor: pointer; }
.toggle-note:hover { text-decoration: underline; color: #1a5490 !important; }
tr.tr-done { background-color: #f5f5f5 !important; }
tr.tr-done td { color: #aaa; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Toggle note expand/collapse
    $('.toggle-note').on('click', function() {
        const target = $(this).data('target');
        const container = $('.note-text-' + target);
        const shortText = container.find('.note-short');
        const fullText = container.find('.note-full');
        
        if (fullText.is(':visible')) {
            fullText.hide();
            shortText.show();
            $(this).text('lihat');
        } else {
            shortText.hide();
            fullText.show();
            $(this).text('tutup');
        }
    });
});
</script>
@endpush
