@extends('layouts.admin.app')
@section('title', 'Edit Stok Produk Jadi')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Edit Stok Produk Jadi</h3>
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

                <div id="pj-form-errors"></div>

                <form id="form-edit-pj" action="{{ route('warehouse.gudang-pj.update', $stock) }}" method="POST">
                    @csrf
                    @method('PUT')

                    {{-- Row 1: Produk | Lokasi Gudang | Tanggal Masuk --}}
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Nama Produk</label>
                                <input type="text" class="form-control" value="{{ $stock->produk_label }}" disabled>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('warehouse_id') ? 'has-error' : '' }}">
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
                                @error('warehouse_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group {{ $errors->has('date_in') ? 'has-error' : '' }}">
                                <label>Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" name="date_in" class="form-control"
                                       value="{{ old('date_in', $stock->date_in?->format('Y-m-d')) }}" required>
                                @error('date_in')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 2: Nomor Batch | Qty Total | Satuan --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('batch_number') ? 'has-error' : '' }}">
                                <label>Nomor Batch <span class="text-danger">*</span></label>
                                <input type="text" name="batch_number" class="form-control"
                                       value="{{ old('batch_number', $stock->batch_number) }}" required>
                                @error('batch_number')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('qty_total') ? 'has-error' : '' }}">
                                <label>Qty Total <span class="text-danger">*</span></label>
                                <input type="hidden" name="qty_total" id="qty_total_raw"
                                       value="{{ old('qty_total', (float) $stock->qty_total) }}">
                                <input type="text" id="qty_total_display" class="form-control"
                                       value="{{ old('qty_total', fmt_qty_input($stock->qty_total)) }}"
                                       autocomplete="off">
                                @error('qty_total')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('uom_id') ? 'has-error' : '' }}">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="uom_id" class="form-control select2" required>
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
                    </div>

                    {{-- Row 3: Kedaluwarsa | Kategori Gudang | Status QC --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('expiry_date') ? 'has-error' : '' }}">
                                <label>Tanggal Kedaluwarsa</label>
                                <input type="date" name="expiry_date" class="form-control"
                                       value="{{ old('expiry_date', $stock->expiry_date?->format('Y-m-d')) }}">
                                @error('expiry_date')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kategori Gudang</label>
                                <input type="text" class="form-control" value="Gudang Produk Jadi" disabled>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('status_qc') ? 'has-error' : '' }}">
                                <label>Status QC <span class="text-danger">*</span></label>
                                <div>
                                    <div class="radio radio-inline">
                                        <input type="radio" name="status_qc" value="Check QC" id="status_qc_check"
                                            {{ old('status_qc', $stock->status_qc ?: 'Check QC') === 'Check QC' ? 'checked' : '' }}>
                                        <label for="status_qc_check">
                                            <i class="fa fa-flask text-warning"></i> Check QC
                                        </label>
                                    </div>
                                    <div class="radio radio-inline">
                                        <input type="radio" name="status_qc" value="Release" id="status_qc_release"
                                            {{ old('status_qc', $stock->status_qc ?: 'Check QC') === 'Release' ? 'checked' : '' }}>
                                        <label for="status_qc_release">
                                            <i class="fa fa-check-circle text-success"></i> Release (Langsung Lolos QC)
                                        </label>
                                    </div>
                                </div>
                                @error('status_qc')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group {{ $errors->has('note') ? 'has-error' : '' }}">
                        <label>Catatan</label>
                        <textarea name="note" class="form-control" rows="3">{{ old('note', $stock->note) }}</textarea>
                        @error('note')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <hr>
                    <div class="text-right">
                        <a href="{{ route('warehouse.gudang-pj.show', $stock) }}" class="btn btn-default mr-2">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan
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

    function showFormErrors(res) {
        var html = '<div class="alert alert-danger"><ul class="mb-0">';

        if (res.errors) {
            $.each(res.errors, function (key, messages) {
                $.each(messages, function (i, message) {
                    html += '<li>' + $('<div>').text(message).html() + '</li>';
                });
            });
        } else {
            html += '<li>' + $('<div>').text(res.message || 'Gagal menyimpan.').html() + '</li>';
        }

        html += '</ul></div>';
        $('#pj-form-errors').html(html);
        $('html, body').animate({ scrollTop: 0 }, 200);
    }

    $('#form-edit-pj').on('submit', function (e) {
        e.preventDefault();

        var $form = $(this);
        var $btn = $form.find('button[type="submit"]').prop('disabled', true);
        $('#pj-form-errors').empty();

        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            headers: { 'Accept': 'application/json' }
        }).done(function (res) {
            if (res.redirect) {
                if (res.message) {
                    $('#pj-form-errors').html('<div class="alert alert-success">' + $('<div>').text(res.message).html() + '</div>');
                    $('html, body').animate({ scrollTop: 0 }, 200);
                    setTimeout(function () {
                        window.location.href = res.redirect;
                    }, 800);
                } else {
                    window.location.href = res.redirect;
                }
                return;
            }

            $btn.prop('disabled', false);
        }).fail(function (xhr) {
            var res = xhr.responseJSON || {};
            $btn.prop('disabled', false);
            showFormErrors(res);
        });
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
