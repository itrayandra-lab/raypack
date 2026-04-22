@extends('layouts.admin.app')
@section('title', 'Input Stok Awal')
@section('content')
<div class="row">
    <div class="col-md-12">

        {{-- Info banner --}}
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i>
            <strong>Migrasi Stok Awal</strong> — Form ini hanya digunakan untuk memasukkan stok yang sudah ada
            sebelum sistem WMS diaktifkan. Setiap entri akan dicatat sebagai movement bertipe
            <strong>Stok Awal</strong> dan tidak dapat dihapus.
        </div>

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-archive"></i> Input Stok Awal</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success">
                        <i class="fa fa-check-circle"></i> {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <strong>Terdapat kesalahan input:</strong>
                        <ul class="mb-0" style="margin-top:6px;">
                            @foreach($errors->all() as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('warehouse.stok-awal.store') }}" method="POST">
                    @csrf

                    {{-- Row 1: Batch Number & Item --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nomor Batch <span class="text-danger">*</span></label>
                                <input type="text"
                                       name="batch_number"
                                       class="form-control"
                                       value="{{ old('batch_number') }}"
                                       placeholder="Contoh: BB0124-001A"
                                       required>
                                <small class="text-muted">Harus unik di seluruh sistem.</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Item / Bahan <span class="text-danger">*</span></label>
                                <select name="item_id" class="form-control select2" required>
                                    <option value="">-- Pilih Item --</option>
                                    @foreach($items as $item)
                                        <option value="{{ $item->id }}"
                                            {{ old('item_id') == $item->id ? 'selected' : '' }}>
                                            {{ $item->ingredient_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" class="form-control select2" required>
                                    <option value="">-- Pilih Supplier --</option>
                                    @foreach($suppliers as $sup)
                                        <option value="{{ $sup->id }}"
                                            {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>
                                            {{ $sup->supplier_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Row 2: Warehouse, Category, UOM --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Gudang <span class="text-danger">*</span></label>
                                <select name="warehouse_id" class="form-control select2" required>
                                    <option value="">-- Pilih Gudang --</option>
                                    @foreach($warehouses as $wh)
                                        <option value="{{ $wh->id }}"
                                            {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>
                                            {{ $wh->wh_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kategori Gudang <span class="text-danger">*</span></label>
                                <select name="warehouses_category" class="form-control" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    @foreach(['Gudang Bahan Baku', 'Gudang Bahan Pengemas', 'Gudang Produk Jadi'] as $cat)
                                        <option value="{{ $cat }}"
                                            {{ old('warehouses_category') == $cat ? 'selected' : '' }}>
                                            {{ $cat }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Satuan (UOM) <span class="text-danger">*</span></label>
                                <select name="uom_id" class="form-control select2" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}"
                                            {{ old('uom_id') == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Row 3: Dates & Qty --}}
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date"
                                       name="date_in"
                                       class="form-control"
                                       value="{{ old('date_in', date('Y-m-d')) }}"
                                       required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal Kedaluwarsa</label>
                                <input type="date"
                                       name="expiry_date"
                                       class="form-control"
                                       value="{{ old('expiry_date') }}">
                                <small class="text-muted">Opsional.</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Qty Total <span class="text-danger">*</span></label>
                                <input type="number"
                                       name="qty_total"
                                       class="form-control"
                                       value="{{ old('qty_total') }}"
                                       step="0.001"
                                       min="0.001"
                                       placeholder="0.000"
                                       required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Status QC <span class="text-danger">*</span></label>
                                <select name="status_qc" class="form-control" required>
                                    <option value="">-- Pilih Status --</option>
                                    <option value="Check QC"
                                        {{ old('status_qc') == 'Check QC' ? 'selected' : '' }}>
                                        Check QC
                                    </option>
                                    <option value="Release"
                                        {{ old('status_qc') == 'Release' ? 'selected' : '' }}>
                                        Release
                                    </option>
                                </select>
                                <small class="text-muted">
                                    Pilih <strong>Release</strong> jika stok sudah pernah diverifikasi QC sebelumnya.
                                </small>
                            </div>
                        </div>
                    </div>

                    {{-- Row 4: Note --}}
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="note"
                                          class="form-control"
                                          rows="3"
                                          placeholder="Catatan tambahan (opsional)...">{{ old('note') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-12">
                            <a href="{{ url()->previous() }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> Simpan Stok Awal
                            </button>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single {
        height: 34px;
        border: 1px solid #ccc;
        border-radius: 4px;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 34px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 34px;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    $('.select2').select2({ placeholder: '-- Pilih --', allowClear: true });
});
</script>
@endpush
