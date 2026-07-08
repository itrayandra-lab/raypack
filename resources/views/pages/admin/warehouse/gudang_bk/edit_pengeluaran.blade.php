@extends('layouts.admin.app')
@section('title', 'Edit Pengeluaran Bahan Pengemas')

@push('styles')
<style>
.info-box {
    background: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 15px;
    margin-bottom: 20px;
}
.info-box .info-label { font-weight: 600; color: #555; margin-bottom: 5px; }
.info-box .info-value { font-size: 15px; color: #333; }
</style>
@endpush

@php
    $uomSymbol = uom_lowest_label($movement->stock->uom);
    $currentQty = abs($movement->converted_qty);
    $stockAvailable = $movement->stock->qty_available ?? 0;
@endphp

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title">Edit Pengeluaran Bahan Pengemas</h3>
                <a href="{{ route('warehouse.gudang-bk.pengeluaran') }}" class="btn btn-sm btn-default">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('error') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <ul style="margin-bottom:0;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Info Box --}}
                <div class="info-box">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="info-label">Batch</div>
                            <div class="info-value">{{ $movement->batch_number ?? '-' }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-label">Nama Barang</div>
                            <div class="info-value">{{ optional($movement->stock->packagingType)->package_name ?? '-' }}</div>
                        </div>
                        <div class="col-md-2">
                            <div class="info-label">Supplier</div>
                            <div class="info-value">{{ optional($movement->stock->supplier)->supplier_name ?? '-' }}</div>
                        </div>
                        <div class="col-md-2">
                            <div class="info-label">Stok Tersedia Saat Ini</div>
                            <div class="info-value" style="font-size:16px;font-weight:bold;">
                                {{ fmt_qty($stockAvailable + $currentQty) }} {{ $uomSymbol }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-label">Diproses Oleh</div>
                            <div class="info-value">{{ optional($movement->creator)->name ?? '-' }}</div>
                        </div>
                    </div>
                </div>

                <form action="{{ route('warehouse.gudang-bk.pengeluaran.update', $movement) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Qty Keluar <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" name="qty" class="form-control"
                                           step="0.001" min="0.001"
                                           value="{{ old('qty', $currentQty) }}" required>
                                    <span class="input-group-addon">{{ $uomSymbol }}</span>
                                </div>
                                <small class="text-muted">Stok tersedia (sebelum pengeluaran): {{ fmt_qty($stockAvailable + $currentQty) }} {{ $uomSymbol }}</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal Transaksi <span class="text-danger">*</span></label>
                                <input type="date" name="transaction_date" class="form-control"
                                       value="{{ old('transaction_date', $movement->transaction_date?->format('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Nomor Referensi</label>
                                <input type="text" name="reference_no" class="form-control"
                                       value="{{ old('reference_no', $movement->reference_no) }}"
                                       placeholder="Nomor SPK / WO">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <input type="text" name="notes" class="form-control"
                                       value="{{ old('notes', $movement->notes) }}" placeholder="Opsional">
                            </div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top:10px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Perubahan
                        </button>
                        <a href="{{ route('warehouse.gudang-bk.pengeluaran') }}" class="btn btn-default">
                            <i class="fa fa-times"></i> Batal
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection
