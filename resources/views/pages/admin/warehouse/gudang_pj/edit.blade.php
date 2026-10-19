@extends('layouts.admin.app')
@section('title', 'Edit Stok Produk Jadi')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title" style="margin:0"><i class="fa fa-edit"></i> Edit Stok Produk Jadi</h3>
                <span class="label label-default" style="font-size:12px;">{{ $stock->batch_number }}</span>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('error') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <form action="{{ route('warehouse.gudang-pj.update', $stock) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nomor Batch</label>
                                <input type="text" class="form-control" value="{{ $stock->batch_number }}" disabled>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Nama Produk</label>
                                <input type="text" class="form-control" value="{{ $stock->produk_label }}" disabled>
                            </div>
                        </div>
                    </div>
                    <span class="help-block" style="margin-top:-10px;">
                        Nomor batch dan nama produk mengikuti data produksi dan tidak dapat diubah.
                    </span>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('warehouse_id') ? 'has-error' : '' }}">
                                <label>Lokasi Gudang <span class="text-danger">*</span></label>
                                <select name="warehouse_id" class="form-control select2" style="width:100%" required>
                                    <option value="">-- Pilih Gudang --</option>
                                    @foreach($warehouses as $wh)
                                        <option value="{{ $wh->id }}"
                                            {{ old('warehouse_id', $stock->warehouse_id) == $wh->id ? 'selected' : '' }}>
                                            {{ $wh->wh_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('warehouse_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('uom_id') ? 'has-error' : '' }}">
                                <label>Satuan (UOM) <span class="text-danger">*</span></label>
                                <select name="uom_id" class="form-control select2" style="width:100%" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}"
                                            {{ old('uom_id', $stock->uom_id) == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->name }}{{ $uom->symbol ? ' (' . $uom->symbol . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('uom_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('qty_total') ? 'has-error' : '' }}">
                                <label>Qty Total <span class="text-danger">*</span></label>
                                <input type="hidden" name="qty_total" id="qty_total_raw"
                                       value="{{ old('qty_total', (float) $stock->qty_total) }}">
                                <input type="text" id="qty_total_display" class="form-control"
                                       value="{{ old('qty_total', fmt_qty_input($stock->qty_total)) }}"
                                       placeholder="Contoh: 1.000 atau 2,5"
                                       autocomplete="off">
                                @error('qty_total')<span class="help-block text-danger">{{ $message }}</span>@enderror
                                <span class="help-block text-muted">
                                    Satuan terendah (gr/ml/pcs). Titik untuk ribuan, koma untuk desimal. Maks 4 desimal.<br>
                                    Tersedia saat ini: <strong>{{ fmt_qty($stock->qty_available) }}</strong> · Reserved: <strong>{{ fmt_qty($stock->qty_reserved) }}</strong>.<br>
                                    Saat disimpan: Qty Tersedia = Qty Total − Reserved.
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('date_in') ? 'has-error' : '' }}">
                                <label>Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" name="date_in" class="form-control"
                                       value="{{ old('date_in', $stock->date_in?->format('Y-m-d')) }}" required>
                                @error('date_in')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('expiry_date') ? 'has-error' : '' }}">
                                <label>Tanggal Kedaluwarsa</label>
                                <input type="date" name="expiry_date" class="form-control"
                                       value="{{ old('expiry_date', $stock->expiry_date?->format('Y-m-d')) }}">
                                @error('expiry_date')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('note') ? 'has-error' : '' }}">
                                <label>Catatan</label>
                                <textarea name="note" class="form-control" rows="3" placeholder="Opsional">{{ old('note', $stock->note) }}</textarea>
                                @error('note')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="text-right">
                        <a href="{{ route('warehouse.gudang-pj.show', $stock) }}" class="btn btn-default">
                            <i class="fa fa-times"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>

                <hr>
                <div class="well well-sm" style="border-left:4px solid #dd4b39;background:#fff7f7;margin-bottom:0;">
                    <h4 style="margin-top:0;"><i class="fa fa-warning text-danger"></i> Zona Berbahaya</h4>
                    <p class="text-muted" style="margin-bottom:10px;">
                        Menghapus stok akan menghapus semua riwayat movement terkait. Tindakan ini tidak dapat dibatalkan.
                    </p>
                    <button type="button" class="btn btn-danger btn-sm" id="btn-delete">
                        <i class="fa fa-trash"></i> Hapus Stok Ini
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single { height:34px; border:1px solid #d2d6de; border-radius:4px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:32px; padding-left:12px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height:32px; }
</style>
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function(){
    $('.select2').select2({ placeholder:'-- Pilih --', allowClear:true });

    var $display = $('#qty_total_display');
    var $raw     = $('#qty_total_raw');

    function parseIndo(str) {
        return parseFloat(str.replace(/\./g, '').replace(',', '.'));
    }

    function formatIndo(num) {
        if (isNaN(num)) return '';
        var factor = 10000;
        num = Math.ceil(num * factor) / factor;
        var parts = num.toString().split('.');
        var intPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        if (parts[1]) {
            var dec = parts[1].replace(/0+$/, '');
            return dec ? intPart + ',' + dec : intPart;
        }
        return intPart;
    }

    $display.on('blur', function() {
        var val = $(this).val().trim();
        if (!val) return;
        var num = parseIndo(val);
        if (!isNaN(num) && num >= 0) {
            var ceiled = Math.ceil(num * 10000) / 10000;
            $raw.val(ceiled);
            $(this).val(formatIndo(ceiled));
        }
    });

    $display.closest('form').on('submit', function() {
        var val = $display.val().trim();
        if (val) {
            var num = parseIndo(val);
            if (!isNaN(num) && num >= 0) {
                $raw.val(Math.ceil(num * 10000) / 10000);
            }
        }
        if (!$raw.val()) { alert('Qty Total harus diisi.'); return false; }
    });

    $('#btn-delete').on('click', function () {
        Swal.fire({
            title: 'Yakin Hapus Stok?',
            html: 'Batch: <strong>{{ $stock->batch_number }}</strong><br><br>' +
                  'Semua riwayat movement akan ikut terhapus.<br>' +
                  '<span class="text-danger">Tindakan ini TIDAK DAPAT DIBATALKAN!</span>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url: '{{ route("warehouse.gudang-pj.destroy", $stock) }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    _method: 'DELETE'
                },
                success: function (response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Terhapus!',
                        text: response.message || 'Stok berhasil dihapus',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(function () {
                        window.location.href = '{{ route("warehouse.gudang-pj.index") }}';
                    });
                },
                error: function (xhr) {
                    var errorMsg = 'Gagal menghapus stok';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: errorMsg
                    });
                }
            });
        });
    });
});
</script>
@endpush
