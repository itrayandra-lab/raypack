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
                <h4>Item Kemasan yang Diretur</h4>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th>Qty Retur</th>
                                <th>Satuan</th>
                                <th>Stok Batch</th>
                                <th>Alasan Item</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($returBarang->items as $i => $item)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $item->procurementOrderItem?->item_name ?? '-' }}</td>
                                <td class="text-right">{{ rtrim(rtrim(number_format($item->qty_retur, 4, '.', ''), '0'), '.') }}</td>
                                <td>{{ $item->procurementOrderItem?->uom?->symbol ?? '-' }}</td>
                                <td>{{ $item->stock ? $item->stock->batch_number . ' (' . rtrim(rtrim(number_format($item->stock->qty_total, 4, '.', ''), '0'), '.') . ')' : '-' }}</td>
                                <td>{{ $item->alasan_item ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @include('pages.admin.warehouse.partials.return_resolution_panel', [
                    'canDecide'               => $canDecide,
                    'routeStoreResolution'    => 'warehouse.retur-barang-kemasan.resolutions.store',
                    'routeDestroyResolution'  => 'warehouse.retur-barang-kemasan.resolutions.destroy',
                    'routeStoreReplacement'   => 'warehouse.retur-barang-kemasan.replacements.store',
                ])

                <div style="margin-top:16px">
                    <a href="{{ route('warehouse.retur-barang-kemasan.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    @can('wh-bk.return.delete')
                    @if($returBarang->procurementOrder?->status !== 'Received')
                    <form action="{{ route('warehouse.retur-barang-kemasan.destroy', $returBarang->id) }}" method="POST" style="display:inline" id="form-delete">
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
function confirmDelete() {
    Swal.fire({
        title: 'Hapus Retur Ini?',
        html: 'Data retur akan dihapus. <strong>qty_received PO & stok akan dikembalikan</strong> ke kondisi sebelum retur.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Ya, Hapus & Kembalikan',
        cancelButtonText: 'Batal'
    }).then(result => {
        if (result.isConfirmed) {
            document.getElementById('form-delete').submit();
        }
    });
}
</script>
@endpush
