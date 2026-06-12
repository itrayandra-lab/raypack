@extends('layouts.admin.app')
@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;align-items:center;justify-content:space-between;">
                <h3 class="panel-title"><i class="fa fa-file-text-o"></i> {{ $po->po_number }}</h3>
                <div>
                    @php $statusMap = \App\Models\ProcurementOrder::$statusMap; @endphp
                    <span class="badge badge-{{ $statusMap[$po->status]['color'] ?? 'default' }}" style="font-size:13px;padding:5px 12px">
                        {{ $statusMap[$po->status]['label'] ?? $po->status }}
                    </span>
                </div>
            </div>
            <div class="panel-body">

                {{-- Info Header --}}
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed">
                            <tr>
                                <th width="35%" class="text-muted">No. PO</th>
                                <td><strong style="color:#1a73e8">{{ $po->po_number }}</strong></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Tanggal PO</th>
                                <td>{{ $po->po_date->format('d F Y') }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Supplier</th>
                                <td>{{ $po->supplier?->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Dibuat Oleh</th>
                                <td>{{ $po->createdBy?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Tanggal Dibuat</th>
                                <td>{{ $po->created_at->format('d F Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        @if($po->note)
                        <div class="well well-sm" style="background:#f9f9f9;margin-bottom:10px">
                            <strong><i class="fa fa-sticky-note-o"></i> Catatan:</strong><br>
                            {{ $po->note }}
                        </div>
                        @endif

                        {{-- Info Pengiriman --}}
                        <div class="panel panel-default">
                            <div class="panel-heading" style="padding:8px 12px;background:#f5f5f5">
                                <strong><i class="fa fa-truck"></i> Info Pengiriman</strong>
                                @can('edit procurement orders')
                                <button type="button" class="btn btn-sm btn-warning pull-right" id="btnUpdateDelivery" style="font-weight:bold">
                                    <i class="fa fa-pencil"></i> Update Info Pengiriman
                                </button>
                                @endcan
                            </div>
                            <div class="panel-body" style="padding:10px">
                                <table class="table table-condensed" style="margin:0">
                                    <tr>
                                        <th width="40%" class="text-muted">Tanggal Kirim</th>
                                        <td>{{ $po->sent_date ? \Carbon\Carbon::parse($po->sent_date)->format('d F Y') : '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th width="40%" class="text-muted">Tanggal Estimasi Sampai</th>
                                        <td>{{ $po->received_date ? \Carbon\Carbon::parse($po->received_date)->format('d F Y') : '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted">No. Surat Jalan</th>
                                        <td>{{ $po->delivery_note ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted">Nama Pengirim</th>
                                        <td>{{ $po->sender_name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted">Lampiran</th>
                                        <td>
                                            @if($po->delivery_attachment)
                                                <a href="{{ asset('storage/' . $po->delivery_attachment) }}" target="_blank" class="btn btn-xs btn-info">
                                                    <i class="fa fa-file"></i> Lihat File
                                                </a>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @if($po->delivery_notes)
                                    <tr>
                                        <th class="text-muted">Catatan Pengiriman</th>
                                        <td>{{ $po->delivery_notes }}</td>
                                    </tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <hr>

                {{-- Tabel Item --}}
                <h4><i class="fa fa-list"></i> Item Pembelian</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="bg-primary" style="color:#fff">
                            <tr>
                                <th>#</th>
                                <th>Nama Barang</th>
                                <th>No. PR</th>
                                <th class="text-right">Qty PO</th>
                                <th class="text-center">Qty Diterima</th>
                                <th>Satuan</th>
                                <th class="text-right" style="background:#fffde7;color:#333">Harga Asing</th>
                                <th class="text-right" style="background:#e8f5e9;color:#333">Harga IDR</th>
                                <th class="text-right">IDR Result</th>
                                <th class="text-right">Disc %</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($po->items as $idx => $item)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>
                                    @php
                                        $typeMap = ['INGREDIENT' => ['Bahan Baku','primary'], 'PACKAGING' => ['Kemasan','success'], 'OTHER' => ['Lainnya','warning']];
                                        $t = $typeMap[$item->item_type] ?? [$item->item_type, 'default'];
                                    @endphp
                                    <span class="label label-{{ $t[1] }}" style="font-size:10px">{{ $t[0] }}</span><br>
                                    <strong>{{ $item->item_name }}</strong>
                                    @if($item->note)
                                        <br><small class="text-muted"><i class="fa fa-comment-o"></i> {{ $item->note }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($item->purchaseRequestItem?->purchaseRequest)
                                        <span class="label label-info" style="font-size:10px">
                                            {{ $item->purchaseRequestItem->purchaseRequest->request_number }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ rtrim(rtrim(number_format($item->quantity, 4, '.', ''), '0'), '.') }}</td>
                                <td class="text-center">
                                    @php
                                        $qtyReceived = $item->qty_received;
                                        $qtyRetur    = $item->qty_retur ?? 0;
                                        $qty         = $item->quantity;
                                        $pct         = $qty > 0 ? round(($qtyReceived / $qty) * 100) : 0;
                                    @endphp
                                    @if($qtyReceived >= $qty && $qtyRetur == 0)
                                        <span class="label label-success">
                                            <i class="fa fa-check"></i> {{ rtrim(rtrim(number_format($qtyReceived, 4, '.', ''), '0'), '.') }} — Selesai
                                        </span>
                                    @elseif($qtyReceived > 0)
                                        <span class="label label-warning">
                                            {{ rtrim(rtrim(number_format($qtyReceived, 4, '.', ''), '0'), '.') }} ({{ $pct }}%)
                                        </span>
                                        <br><small class="text-muted">Sebagian</small>
                                        @if($qtyRetur > 0)
                                            <br><span class="label label-danger" style="font-size:10px;">
                                                <i class="fa fa-undo"></i> Retur: {{ rtrim(rtrim(number_format($qtyRetur, 4, '.', ''), '0'), '.') }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="label label-default">0 — Belum</span>
                                    @endif
                                </td>
                                <td>{{ $item->uom?->symbol ?? '-' }}</td>
                                <td class="text-right" style="background:#fffde7">
                                    @if($item->price_foreign)
                                        {{ $item->currency_code ?? '' }} {{ number_format($item->price_foreign, 2, '.', ',') }}
                                        @if($item->kurs > 1)
                                            <br><small class="text-muted">Kurs: Rp{{ number_format($item->kurs, 0, ',', '.') }}</small>
                                            <br><small class="text-info">= Rp{{ number_format($item->price_foreign * $item->kurs, 0, ',', '.') }}</small>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-right" style="background:#e8f5e9">
                                    @if($item->price_idr)
                                        Rp{{ number_format($item->price_idr, 0, ',', '.') }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-right">Rp{{ number_format($item->idr_result, 0, ',', '.') }}</td>
                                <td class="text-right">
                                    @if($item->discount_percent > 0)
                                        {{ rtrim(rtrim(number_format($item->discount_percent, 2, '.', ''), '0'), '.') }}%
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-right"><strong>Rp{{ number_format($item->total_price, 0, ',', '.') }}</strong></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Summary --}}
                <div class="row">
                    <div class="col-md-4 col-md-offset-8">
                        <table class="table table-condensed table-bordered">
                            <tr>
                                <td class="text-muted">Subtotal</td>
                                <td class="text-right">Rp{{ number_format($po->subtotal, 0, ',', '.') }}</td>
                            </tr>
                            @if($po->discount_amount > 0)
                            <tr>
                                <td class="text-muted">
                                    Diskon
                                    @if($po->discount_mode === 'percentage')
                                        ({{ rtrim(rtrim(number_format($po->discount_percentage, 2, '.', ''), '0'), '.') }}%)
                                    @endif
                                </td>
                                <td class="text-right text-danger">- Rp{{ number_format($po->discount_amount, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Setelah Diskon</td>
                                <td class="text-right">Rp{{ number_format($po->subtotal - $po->discount_amount, 0, ',', '.') }}</td>
                            </tr>
                            @endif
                            @if($po->is_ppn)
                            <tr>
                                <td class="text-muted">PPN ({{ rtrim(rtrim(number_format($po->tax_rate, 2, '.', ''), '0'), '.') }}%)</td>
                                <td class="text-right text-warning">Rp{{ number_format($po->tax_amount, 0, ',', '.') }}</td>
                            </tr>
                            @endif
                            <tr class="active">
                                <td><strong>Grand Total</strong></td>
                                <td class="text-right text-primary">
                                    <strong style="font-size:15px">Rp{{ number_format($po->grand_total, 0, ',', '.') }}</strong>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

            </div>
            <div class="panel-footer text-right">
                <a href="{{ route('procurement-orders.index') }}" class="btn btn-default">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
                <a href="{{ route('procurement-orders.pdf', $po->id) }}" target="_blank" class="btn btn-danger">
                    <i class="fa fa-file-pdf-o"></i> Print PDF
                </a>
                @if($po->status === 'Draft')
                    @can('edit procurement orders')
                    <a href="{{ route('procurement-orders.edit', $po->id) }}" class="btn btn-warning">
                        <i class="fa fa-pencil"></i> Edit
                    </a>
                    @endcan
                @endif
                @can('edit procurement orders')
                @php
                    $nextStatuses = [
                        'Draft'     => [['status' => 'Sent',      'label' => 'Kirim ke Supplier',    'color' => 'info'],
                                        ['status' => 'Cancelled', 'label' => 'Batalkan PO',          'color' => 'danger']],
                        'Sent'      => [],
                        'InDelivery'=> [],
                        'Partial'   => [['status' => 'Received',  'label' => 'Tandai Semua Diterima','color' => 'success'],
                                        ['status' => 'Return',    'label' => 'Retur',                'color' => 'warning'],
                                        ['status' => 'Cancelled', 'label' => 'Batalkan PO',          'color' => 'danger']],
                    ];
                    $actions = $nextStatuses[$po->status] ?? [];
                @endphp
                @foreach($actions as $act)
                <button type="button" class="btn btn-{{ $act['color'] }} btn-update-status"
                    data-status="{{ $act['status'] }}" data-label="{{ $act['label'] }}">
                    <i class="fa fa-{{ $act['color'] === 'danger' ? 'ban' : 'check' }}"></i> {{ $act['label'] }}
                </button>
                @endforeach
                @endcan
            </div>
        </div>
    </div>
</div>

{{-- Modal Update Delivery Info --}}
<div class="modal fade" id="modalUpdateDelivery" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formUpdateDelivery" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-truck"></i> Update Info Pengiriman</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Tanggal Kirim</label>
                        <input type="date" name="sent_date" class="form-control" value="{{ $po->sent_date }}">
                    </div>
                    <div class="form-group">
                        <label>Tanggal Estimasi Sampai</label>
                        <input type="date" name="received_date" class="form-control" value="{{ $po->received_date }}">
                    </div>
                    <div class="form-group">
                        <label>No. Surat Jalan</label>
                        <input type="text" name="delivery_note" class="form-control" value="{{ $po->delivery_note }}" placeholder="Contoh: SJ/001/2026">
                    </div>
                    <div class="form-group">
                        <label>Nama Pengirim</label>
                        <input type="text" name="sender_name" class="form-control" value="{{ $po->sender_name }}" placeholder="Nama kurir/pengirim">
                    </div>
                    <div class="form-group">
                        <label>Lampiran Surat Jalan</label>
                        @if($po->delivery_attachment)
                            <div style="margin-bottom:5px">
                                <a href="{{ asset('storage/' . $po->delivery_attachment) }}" target="_blank" class="btn btn-xs btn-info">
                                    <i class="fa fa-file"></i> Lihat File Saat Ini
                                </a>
                            </div>
                        @endif
                        <input type="file" name="delivery_attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <small class="text-muted">Format: PDF, JPG, PNG (Max 2MB)</small>
                    </div>
                    <div class="form-group">
                        <label>Catatan Pengiriman</label>
                        <textarea name="delivery_notes" class="form-control" rows="3" placeholder="Catatan tambahan tentang pengiriman">{{ $po->delivery_notes }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$('.btn-update-status').on('click', function () {
    const status = $(this).data('status');
    const label  = $(this).data('label');
    const isDanger = status === 'Cancelled';

    Swal.fire({
        title: label + '?',
        text: 'Status PO akan diubah ke: ' + status,
        icon: isDanger ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonColor: isDanger ? '#d33' : '#3085d6',
        confirmButtonText: 'Ya, lanjutkan',
        cancelButtonText: 'Batal'
    }).then(r => {
        if (!r.isConfirmed) return;
        $.ajax({
            url: "{{ route('procurement-orders.update-status', $po->id) }}",
            type: 'PATCH',
            data: { _token: "{{ csrf_token() }}", status: status },
            success: () => location.reload(),
            error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error')
        });
    });
});

// Update Delivery Info
$('#btnUpdateDelivery').on('click', function() {
    $('#modalUpdateDelivery').modal('show');
});

$('#formUpdateDelivery').on('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    $.ajax({
        url: "{{ route('procurement-orders.update-delivery', $po->id) }}",
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: response.message || 'Info pengiriman berhasil diupdate',
                timer: 1500,
                showConfirmButton: false
            }).then(() => location.reload());
        },
        error: function(xhr) {
            Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
        }
    });
});
</script>
@endpush
@endsection
