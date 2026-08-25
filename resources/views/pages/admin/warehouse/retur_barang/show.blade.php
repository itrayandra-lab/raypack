@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-undo"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed">
                            <tr>
                                <td width="40%"><strong>No. Retur</strong></td>
                                <td>{{ $returBarang->nomor_retur }}</td>
                            </tr>
                            <tr>
                                <td><strong>No. PO</strong></td>
                                <td>
                                    <a href="{{ route('procurement-orders.show', $returBarang->procurement_order_id) }}">
                                        {{ $returBarang->procurementOrder?->po_number ?? '-' }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Supplier</strong></td>
                                <td>{{ $returBarang->supplier?->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal Retur</strong></td>
                                <td>{{ $returBarang->tanggal_retur->format('d/m/Y') }}</td>
                            </tr>
                            <tr>
                                <td><strong>No. Invoice Retur</strong></td>
                                <td>{{ $returBarang->no_invoice_retur ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-condensed">
                            <tr>
                                <td width="40%"><strong>Alasan Retur</strong></td>
                                <td>{{ $returBarang->alasan }}</td>
                            </tr>
                            <tr>
                                <td><strong>Catatan</strong></td>
                                <td>{{ $returBarang->catatan ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Dibuat Oleh</strong></td>
                                <td>{{ $returBarang->dibuatOleh?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Dibuat Pada</strong></td>
                                <td>{{ $returBarang->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr>
                <h4>Item yang Diretur</h4>

                @php
                    $fmtQty = fn($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
                @endphp

                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th class="text-right">Qty Retur (batch)</th>
                                <th class="text-right">Ekuiv. Satuan PO</th>
                                <th>Satuan PO</th>
                                <th>Sudah Ada Keputusan</th>
                                <th class="text-right">Sisa Belum Selesai (batch)</th>
                                <th>Stok Batch</th>
                                <th>Alasan Item</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($returBarang->items as $i => $item)
                            @php
                                $selesai = (float) $item->resolutions->sum('qty');
                                $sisa    = $item->sisaBelumSelesai();
                            @endphp
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $item->procurementOrderItem?->item_name ?? '-' }}</td>
                                <td class="text-right">{{ $fmtQty($item->qty_retur) }} {{ $item->stock?->convertedUom?->symbol ?? '' }}</td>
                                <td class="text-right text-primary"><strong>{{ $fmtQty($item->konversiKeSatuanPo((float) $item->qty_retur)) }}</strong></td>
                                <td>{{ $item->procurementOrderItem?->uom?->symbol ?? '-' }}</td>
                                <td class="text-right">{{ $fmtQty($selesai) }}</td>
                                <td class="text-right {{ $sisa > 0 ? 'text-warning' : 'text-muted' }}"><strong>{{ $fmtQty($sisa) }}</strong></td>
                                <td>{{ $item->stock ? $item->stock->batch_number : '-' }}</td>
                                <td>{{ $item->alasan_item ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <small class="text-muted"><i class="fa fa-info-circle"></i> Qty retur tercatat dalam satuan batch stok (mis. gram). Kolom "Ekuiv." adalah konversi ke satuan PO.</small>
                </div>

@include('pages.admin.warehouse.partials.return_resolution_panel', [
                    'canDecide'               => $canDecide,
                    'routeStoreResolution'    => 'warehouse.retur-barang.resolutions.store',
                    'routeDestroyResolution'  => 'warehouse.retur-barang.resolutions.destroy',
                    'routeStoreReplacement'   => 'warehouse.retur-barang.replacements.store',
                ])

                <div style="margin-top:16px">
                    <a href="{{ route('warehouse.retur-barang.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    @can('wh-ing.return.delete')
                    @if($returBarang->procurementOrder?->status !== 'Received')
                    <form action="{{ route('warehouse.retur-barang.destroy', $returBarang->id) }}" method="POST" style="display:inline" id="form-delete">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-danger" onclick="confirmDelete()">
                            <i class="fa fa-trash"></i> Hapus & Kembalikan Qty
                        </button>
                    </form>
                    @endif
                    @endcan
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Toggle kolom nilai uang kembali + hint sisa qty
function updateResolutionForm() {
    var type = $('#sel-type-resolusi').val();
    $('#wrap-refund').toggle(type === 'Refund');

    var opt = $('#sel-item-resolusi option:selected');
    var sisa = parseFloat(opt.data('sisa') || 0);
    var uom = opt.data('uom') || '';
    var inp = $('#inp-qty-resolusi');
    inp.attr('max', sisa);
    $('#hint-sisa').text(sisa > 0 ? ('Maks: ' + sisa + ' ' + uom) : '');
}
$(document).ready(function () {
    if ($('#sel-item-resolusi').length) {
        $('#sel-item-resolusi, #sel-type-resolusi').on('change', updateResolutionForm);
        updateResolutionForm();

        $('#sel-item-resolusi').on('change', function () {
            var sisa = parseFloat($(this).find(':selected').data('sisa') || 0);
            $('#inp-qty-resolusi').val('');
            $('#inp-qty-resolusi').attr('placeholder', sisa > 0 ? ('kosong = semua sisa (' + sisa + ')') : '');
        });
    }

    // Hapus resolusi via AJAX
    $(document).on('click', '.btn-del-resolution', function () {
        var url = $(this).data('url');
        Swal.fire({
            title: 'Hapus keputusan ini?',
            text: 'Qty akan kembali tersedia untuk keputusan baru.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.ajax({
                url: url, type: 'DELETE', data: { _token: '{{ csrf_token() }}' },
                success: function () { location.reload(); },
                error: function (xhr) {
                    Swal.fire('Gagal', (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan.', 'error');
                }
            });
        });
    });

    // Check-all untuk form PO pengganti
    $('.check-replacement:first').on('change', function () {
        var c = $(this).is(':checked');
        $('input.check-replacement[name="resolution_ids[]"]').prop('checked', c);
    });
});
</script>
@endpush
