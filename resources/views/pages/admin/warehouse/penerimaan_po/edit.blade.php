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
                <div class="alert alert-info" style="margin-bottom:16px">
                    <strong>Pesanan Pembelian:</strong> {{ $po->po_number }} &nbsp;|&nbsp;
                    <strong>Supplier:</strong> {{ $po->supplier?->full_name ?? '-' }} &nbsp;|&nbsp;
                    <strong>Tanggal PO:</strong> {{ $po->po_date->format('d/m/Y') }}
                </div>

                <form action="{{ route('warehouse.penerimaan-po.update', $penerimaanPo->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Terima <span class="text-danger">*</span></label>
                                <input type="date" name="received_date" class="form-control"
                                    value="{{ old('received_date', $penerimaanPo->received_date->format('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>No. Surat Jalan</label>
                                <input type="text" name="delivery_note" class="form-control"
                                    value="{{ old('delivery_note', $penerimaanPo->delivery_note) }}" placeholder="No. Surat Jalan">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nama Pengirim</label>
                                <input type="text" name="sender_name" class="form-control"
                                    value="{{ old('sender_name', $penerimaanPo->sender_name) }}" placeholder="Nama pengirim">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="notes" class="form-control" rows="2"
                                    placeholder="Catatan tambahan...">{{ old('notes', $penerimaanPo->notes) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr style="margin:20px 0">
                    <h4 style="margin-bottom:8px">Item Barang</h4>
                    <p class="text-muted" style="font-size:12px; margin-bottom:16px">
                        <i class="fa fa-info-circle"></i> Edit jumlah yang diterima sesuai kebutuhan.
                    </p>

                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="bg-light">
                                <tr>
                                    <th width="40%">Nama Barang</th>
                                    <th width="20%" class="text-center">Qty Diterima <span class="text-danger">*</span></th>
                                    <th width="40%">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($penerimaanPo->items as $idx => $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item->description }}</strong>
                                        <input type="hidden" name="items[{{ $idx }}][procurement_order_item_id]" value="{{ $item->procurement_order_item_id }}">
                                        <input type="hidden" name="items[{{ $idx }}][description]" value="{{ $item->description }}">
                                        <input type="hidden" name="items[{{ $idx }}][unit_id]" value="{{ $item->unit_id }}">
                                        <input type="hidden" name="items[{{ $idx }}][netto]" value="{{ $item->netto }}">
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="number" name="items[{{ $idx }}][qty]"
                                                class="form-control text-right"
                                                value="{{ old("items.{$idx}.qty", rtrim(rtrim(number_format($item->qty, 3, '.', ''), '0'), '.')) }}"
                                                min="0" step="0.001" required
                                                style="font-size:14px; font-weight:bold">
                                            <span class="input-group-addon">{{ $item->unit?->symbol }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" name="items[{{ $idx }}][notes]"
                                            class="form-control input-sm"
                                            value="{{ old("items.{$idx}.notes", $item->notes) }}"
                                            placeholder="Opsional">
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div style="margin-top:16px">
                        <a href="{{ route('warehouse.penerimaan-po.show', $penerimaanPo->id) }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Perubahan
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
.table > thead > tr > th { font-size: 12px; font-weight: 600; }
.table > tbody > tr > td { vertical-align: middle; }
.input-group-addon { min-width: 50px; text-align: center; font-weight: 600; }
</style>
@endpush
