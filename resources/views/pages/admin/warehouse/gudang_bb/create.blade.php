@extends('layouts.admin.app')
@section('title', 'Penerimaan Bahan Baku')
@section('content')
<div class="row">
    <div class="col-md-10 col-md-offset-1">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Form Penerimaan Bahan Baku</h3>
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

                <form action="{{ route('warehouse.gudang-bb.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    {{-- Row 1: Item & Supplier --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('item_id') ? 'has-error' : '' }}">
                                <label>Item / Bahan Baku <span class="text-danger">*</span></label>
                                <select name="item_id" class="form-control select2" required>
                                    <option value="">-- Pilih Item --</option>
                                    @foreach($items as $item)
                                        <option value="{{ $item->id }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>
                                            {{ $item->ingredient_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('item_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('supplier_id') ? 'has-error' : '' }}">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" class="form-control select2" required>
                                    <option value="">-- Pilih Supplier --</option>
                                    @foreach($suppliers as $sup)
                                        <option value="{{ $sup->id }}" {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>
                                            {{ $sup->supplier_name ?? $sup->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('supplier_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 2: Gudang & Kategori Item --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('warehouse_id') ? 'has-error' : '' }}">
                                <label>Lokasi Gudang <span class="text-danger">*</span></label>
                                <select name="warehouse_id" class="form-control select2" required>
                                    <option value="">-- Pilih Gudang --</option>
                                    @foreach($warehouses as $wh)
                                        <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>
                                            {{ $wh->wh_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('warehouse_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('item_category') ? 'has-error' : '' }}">
                                <label>Kategori Item <span class="text-danger">*</span></label>
                                <select name="item_category" class="form-control" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    @foreach(['Cairan', 'Padat', 'Setengah Padat', 'Parfum', 'Butiran', 'Serbuk'] as $cat)
                                        <option value="{{ $cat }}" {{ old('item_category') == $cat ? 'selected' : '' }}>
                                            {{ $cat }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('item_category')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 3: Tanggal Masuk & Kedaluwarsa --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('date_in') ? 'has-error' : '' }}">
                                <label>Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" name="date_in" class="form-control"
                                       value="{{ old('date_in', date('Y-m-d')) }}" required>
                                @error('date_in')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('expiry_date') ? 'has-error' : '' }}">
                                <label>Tanggal Kedaluwarsa</label>
                                <input type="date" name="expiry_date" class="form-control"
                                       value="{{ old('expiry_date') }}">
                                @error('expiry_date')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 4: Qty, Satuan, Jumlah Kemasan --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('qty_input') ? 'has-error' : '' }}">
                                <label>Qty per Kemasan <span class="text-danger">*</span></label>
                                <input type="number" name="qty_input" class="form-control"
                                       value="{{ old('qty_input') }}" step="0.001" min="0.001"
                                       placeholder="Contoh: 1.5" required>
                                @error('qty_input')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('uom_id') ? 'has-error' : '' }}">
                                <label>Satuan (UOM) <span class="text-danger">*</span></label>
                                <select name="uom_id" class="form-control select2" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}" {{ old('uom_id') == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->name }}{{ $uom->symbol ? ' (' . $uom->symbol . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('uom_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('jumlah_kemasan') ? 'has-error' : '' }}">
                                <label>Jumlah Kemasan <span class="text-danger">*</span></label>
                                <input type="number" name="jumlah_kemasan" class="form-control"
                                       value="{{ old('jumlah_kemasan', 1) }}" min="1" required>
                                <span class="help-block text-muted">
                                    Jika &gt; 1, setiap kemasan mendapat huruf unik (A, B, C, ...)
                                </span>
                                @error('jumlah_kemasan')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 5: Referensi PO --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('po_reference') ? 'has-error' : '' }}">
                                <label>Referensi PO</label>
                                <input type="text" name="po_reference" class="form-control"
                                       value="{{ old('po_reference', request('po_id') ? 'PO-' . request('po_id') : '') }}"
                                       placeholder="No. PO (opsional)">
                                @error('po_reference')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('coa_file') ? 'has-error' : '' }}">
                                <label>Upload COA (Certificate of Analysis)</label>
                                <input type="file" name="coa_file" class="form-control"
                                       accept=".jpg,.jpeg,.png,.pdf">
                                <span class="help-block text-muted">Format: jpg, jpeg, png, pdf — maks 5MB (opsional)</span>
                                @error('coa_file')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 6: Catatan --}}
                    <div class="form-group {{ $errors->has('note') ? 'has-error' : '' }}">
                        <label>Catatan</label>
                        <textarea name="note" class="form-control" rows="2"
                                  placeholder="Catatan tambahan...">{{ old('note') }}</textarea>
                        @error('note')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    {{-- Kategori Gudang: hidden, value tetap tersimpan --}}
                    <input type="hidden" name="warehouses_category_display" value="Gudang Bahan Baku">

                    <hr>
                    <a href="{{ route('warehouse.gudang-bb.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan
                    </button>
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
