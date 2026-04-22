@extends('layouts.admin.app')
@section('title', 'Edit Stok Bahan Baku')
@section('content')
<div class="row">
    <div class="col-md-10 col-md-offset-1">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Edit Stok: <strong>{{ $stock->batch_number }}</strong></h3>
                <div class="panel-options">
                    <a href="{{ route('warehouse.gudang-bb.show', $stock) }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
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

                <form action="{{ route('warehouse.gudang-bb.update', $stock) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Item / Bahan Baku <span class="text-danger">*</span></label>
                                <select name="item_id" class="form-control select2" required>
                                    <option value="">-- Pilih Item --</option>
                                    @foreach($items as $item)
                                        <option value="{{ $item->id }}"
                                            {{ old('item_id', $stock->item_id) == $item->id ? 'selected' : '' }}>
                                            {{ $item->ingredient_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" class="form-control select2" required>
                                    <option value="">-- Pilih Supplier --</option>
                                    @foreach($suppliers as $sup)
                                        <option value="{{ $sup->id }}"
                                            {{ old('supplier_id', $stock->supplier_id) == $sup->id ? 'selected' : '' }}>
                                            {{ $sup->supplier_name ?? $sup->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Lokasi Gudang <span class="text-danger">*</span></label>
                                <select name="warehouse_id" class="form-control select2" required>
                                    <option value="">-- Pilih Gudang --</option>
                                    @foreach($warehouses as $wh)
                                        <option value="{{ $wh->id }}"
                                            {{ old('warehouse_id', $stock->warehouse_id) == $wh->id ? 'selected' : '' }}>
                                            {{ $wh->wh_name }}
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
                                            {{ old('uom_id', $stock->uom_id) == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->name }}{{ $uom->symbol ? ' (' . $uom->symbol . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kategori Item <span class="text-danger">*</span></label>
                                <select name="item_category" class="form-control" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    @foreach(['Cairan','Padat','Setengah Padat','Parfum','Butiran','Serbuk'] as $cat)
                                        <option value="{{ $cat }}"
                                            {{ old('item_category', $stock->item_category) == $cat ? 'selected' : '' }}>
                                            {{ $cat }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Qty Total <span class="text-danger">*</span></label>
                                {{-- Hidden field yang dikirim ke server (nilai raw) --}}
                                <input type="hidden" name="qty_total" id="qty_total_raw"
                                       value="{{ old('qty_total', (float) $stock->qty_total) }}">
                                {{-- Display field dengan format Indonesia --}}
                                <input type="text" id="qty_total_display" class="form-control"
                                       value="{{ old('qty_total', fmt_qty_input($stock->qty_total)) }}"
                                       placeholder="Contoh: 1.000 atau 2,5"
                                       autocomplete="off">
                                <span class="help-block text-muted">
                                    Satuan terendah (gr/ml). Gunakan titik untuk ribuan, koma untuk desimal.
                                    Maks 4 desimal, dibulatkan ke atas.
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" name="date_in" class="form-control"
                                       value="{{ old('date_in', $stock->date_in?->format('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Kedaluwarsa</label>
                                <input type="date" name="expiry_date" class="form-control"
                                       value="{{ old('expiry_date', $stock->expiry_date?->format('Y-m-d')) }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Referensi PO</label>
                        <input type="text" name="po_reference" class="form-control"
                               value="{{ old('po_reference', $stock->po_reference) }}"
                               placeholder="No. PO (opsional)">
                    </div>

                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea name="note" class="form-control" rows="3">{{ old('note', $stock->note) }}</textarea>
                    </div>

                    <hr>
                    <a href="{{ route('warehouse.gudang-bb.show', $stock) }}" class="btn btn-default">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan Perubahan
                    </button>
                </form>

                {{-- Hapus --}}
                <hr>
                <form action="{{ route('warehouse.gudang-bb.destroy', $stock) }}" method="POST"
                      onsubmit="return confirm('Yakin hapus batch {{ $stock->batch_number }}? Semua riwayat movement akan ikut terhapus.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="fa fa-trash"></i> Hapus Stok Ini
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
$(document).ready(function(){
    $('.select2').select2({ placeholder:'-- Pilih --', allowClear:true });

    var $display = $('#qty_total_display');
    var $raw     = $('#qty_total_raw');

    // Parse Indonesian format (1.000,5 → 1000.5)
    function parseIndo(str) {
        // Remove thousand separators (dots), replace decimal comma with dot
        var cleaned = str.replace(/\./g, '').replace(',', '.');
        return parseFloat(cleaned);
    }

    // Format to Indonesian: dot thousands, comma decimal, max 4 decimal places (ceil)
    function formatIndo(num) {
        if (isNaN(num)) return '';
        // Round up to 4 decimal places
        var factor = 10000;
        num = Math.ceil(num * factor) / factor;
        // Split integer and decimal
        var parts = num.toString().split('.');
        var intPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        if (parts[1]) {
            // Strip trailing zeros from decimal
            var dec = parts[1].replace(/0+$/, '');
            return dec ? intPart + ',' + dec : intPart;
        }
        return intPart;
    }

    // On blur: format display and update hidden raw value
    $display.on('blur', function() {
        var val = $(this).val().trim();
        if (!val) return;
        var num = parseIndo(val);
        if (!isNaN(num) && num >= 0) {
            // Ceil to 4 decimals
            var factor = 10000;
            var ceiled = Math.ceil(num * factor) / factor;
            $raw.val(ceiled);
            $(this).val(formatIndo(ceiled));
        }
    });

    // On form submit: ensure raw value is set
    $display.closest('form').on('submit', function() {
        var val = $display.val().trim();
        if (val) {
            var num = parseIndo(val);
            if (!isNaN(num) && num >= 0) {
                var factor = 10000;
                $raw.val(Math.ceil(num * factor) / factor);
            }
        }
        if (!$raw.val()) {
            alert('Qty Total harus diisi.');
            return false;
        }
    });
});
</script>
@endpush
