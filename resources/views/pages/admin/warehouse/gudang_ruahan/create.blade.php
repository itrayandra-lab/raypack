@extends('layouts.admin.app')
@section('title', 'Tambah Stok Ruahan Manual')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title" style="margin:0">Tambah Stok Ruahan Manual</h3>
                <div class="panel-options" style="margin:0">
                    <a href="{{ route('warehouse.gudang-ruahan.index') }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="panel-body">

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

                <form action="{{ route('warehouse.gudang-ruahan.store') }}" method="POST">
                    @csrf

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Batch Number <span class="text-danger">*</span></label>
                                <input type="text" name="batch_number" class="form-control"
                                       value="{{ old('batch_number') }}" placeholder="BATCH-001" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Produk <span class="text-danger">*</span></label>
                                <select name="product_id" class="form-control select2" required>
                                    <option value="">-- Pilih Produk --</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}" {{ old('product_id') == $product->id ? 'selected' : '' }}>
                                            {{ optional($product->brand)->brand_name ? optional($product->brand)->brand_name . ' ' . $product->name : $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="qty" class="form-control" step="0.001" min="0.001"
                                       value="{{ old('qty') }}" placeholder="Contoh: 5,4" required>
                                <small class="help-block text-muted">
                                    Isi sesuai satuan yang dipilih. Jika memilih kg, otomatis dikonversi ke gr (misal 5,4 kg → 5.400 gr).
                                </small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Satuan (UOM) <span class="text-danger">*</span></label>
                                <select name="uom_id" class="form-control select2" required>
                                    <option value="">Pilih Satuan</option>
                                    @foreach($uomList as $uom)
                                        <option value="{{ $uom->id }}" {{ old('uom_id') == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->symbol ?? $uom->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Expired Date <small class="text-muted">(bulan & tahun)</small></label>
                                <input type="month" name="expired_date" class="form-control" value="{{ old('expired_date') }}">
                                <small class="help-block text-muted">
                                    Tanggal otomatis memakai tanggal hari ini (misal dibuat 4/8/2026, bulan 8 tahun 2028 → 4/8/2028).
                                </small>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                    <a href="{{ route('warehouse.gudang-ruahan.index') }}" class="btn btn-default">
                        <i class="fa fa-times"></i> Batal
                    </a>

                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single { height:34px; border:1px solid #ccc; border-radius:4px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:34px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height:34px; }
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