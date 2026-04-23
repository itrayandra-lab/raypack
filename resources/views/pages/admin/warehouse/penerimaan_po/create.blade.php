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
                                    <th width="35%">Nama Barang</th>
                                    <th width="12%" class="text-center">Qty PO</th>
                                    <th width="12%" class="text-center">Sudah Diterima</th>
                                    <th width="12%" class="text-center">Sisa</th>
                                    <th width="15%" class="text-center">Qty Terima Sekarang <span class="text-danger">*</span></th>
                                    <th width="14%" class="text-center">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($po->items as $idx => $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item->item_name }}</strong>
                                        <input type="hidden" name="items[{{ $idx }}][procurement_order_item_id]" value="{{ $item->id }}">
                                        <input type="hidden" name="items[{{ $idx }}][description]" value="{{ $item->item_name }}">
                                        <input type="hidden" name="items[{{ $idx }}][unit_id]" value="{{ $item->uom_id }}">
                                    </td>
                                    <td class="text-right">
                                        {{ rtrim(rtrim(number_format($item->quantity, 3), '0'), '.') }}
                                        <small class="text-muted">{{ $item->uom?->symbol }}</small>
                                    </td>
                                    <td class="text-right">
                                        <span class="{{ $item->qty_sudah_diterima > 0 ? 'text-success font-weight-bold' : 'text-muted' }}">
                                            {{ rtrim(rtrim(number_format($item->qty_sudah_diterima, 3), '0'), '.') }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <span class="{{ $item->qty_sisa > 0 ? 'text-primary font-weight-bold' : 'text-muted' }}">
                                            {{ rtrim(rtrim(number_format($item->qty_sisa, 3), '0'), '.') }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="number" name="items[{{ $idx }}][qty]"
                                                class="form-control text-right"
                                                value="{{ rtrim(rtrim(number_format($item->qty_sisa, 3, '.', ''), '0'), '.') }}"
                                                min="0" step="0.001" required
                                                style="font-size:14px; font-weight:bold">
                                            <span class="input-group-addon">{{ $item->uom?->symbol }}</span>
                                        </div>
                                        <input type="hidden" name="items[{{ $idx }}][netto]" value="">
                                    </td>
                                    <td>
                                        <input type="text" name="items[{{ $idx }}][notes]"
                                            class="form-control input-sm"
                                            value="{{ old("items.{$idx}.notes") }}"
                                            placeholder="Opsional">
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
.table > thead > tr > th { font-size: 12px; font-weight: 600; }
.table > tbody > tr > td { vertical-align: middle; }
.input-group-addon { min-width: 50px; text-align: center; font-weight: 600; }
</style>
@endpush
