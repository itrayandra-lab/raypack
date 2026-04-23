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

                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th>Qty Retur</th>
                                <th>Satuan</th>
                                <th>Alasan Item</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($returBarang->items as $i => $item)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $item->procurementOrderItem?->item_name ?? '-' }}</td>
                                <td class="text-right">{{ number_format($item->qty_retur, 3) }}</td>
                                <td>{{ $item->procurementOrderItem?->uom?->symbol ?? '-' }}</td>
                                <td>{{ $item->alasan_item ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="margin-top:16px">
                    <a href="{{ route('warehouse.retur-barang.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
