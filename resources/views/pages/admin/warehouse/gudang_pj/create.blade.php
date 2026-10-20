@extends('layouts.admin.app')
@section('title', 'Tambah Produk Jadi')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Form Penerimaan Produk Jadi</h3>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if(session('warning_duplicate'))
                    <div class="alert alert-warning">
                        <strong>Peringatan Duplikasi:</strong> {{ session('warning_duplicate') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <div id="pj-form-errors"></div>

                <form id="form-create-pj" action="{{ route('warehouse.gudang-pj.store') }}" method="POST">
                    @csrf

                    {{-- Konfirmasi duplikasi (hidden, diaktifkan via JS jika ada warning) --}}
                    @if(session('warning_duplicate'))
                    <div class="alert alert-warning">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="confirm_duplicate" value="1" required>
                                <strong>Saya konfirmasi ingin menyimpan meskipun nomor batch sudah ada.</strong>
                            </label>
                        </div>
                    </div>
                    @endif

                    {{-- Row 1: Produk | Lokasi Gudang | Tanggal Masuk --}}
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group {{ $errors->has('item_id') ? 'has-error' : '' }}">
                                <label>Nama Produk <span class="text-danger">*</span></label>
                                <select name="item_id" id="item_id" class="form-control" required>
                                    <option value="">-- Pilih Produk --</option>
                                    @if($selectedProduct)
                                        <option value="{{ $selectedProduct->id }}" selected>
                                            {{ trim((optional($selectedProduct->brand)->brand_name ? optional($selectedProduct->brand)->brand_name . ' ' : '') . $selectedProduct->name) }}
                                        </option>
                                    @endif
                                </select>
                                @error('item_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('warehouse_id') ? 'has-error' : '' }}">
                                <label>Lokasi Gudang <span class="text-danger">*</span></label>
                                <select name="warehouse_id" class="form-control select2" required>
                                    <option value="">-- Pilih Gudang --</option>
                                    @foreach($warehouses as $wh)
                                        @php
                                            $isSelected = old('warehouse_id')
                                                ? old('warehouse_id') == $wh->id
                                                : ($wh->id == $defaultWarehouseId);
                                        @endphp
                                        <option value="{{ $wh->id }}" {{ $isSelected ? 'selected' : '' }}>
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
                                       value="{{ old('date_in', date('Y-m-d')) }}" required>
                                @error('date_in')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 2: Batch | Jumlah | Satuan --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('batch_number') ? 'has-error' : '' }}">
                                <label>Nomor Batch Produksi <span class="text-danger">*</span></label>
                                <input type="text" name="batch_number" id="batch_number" class="form-control"
                                       value="{{ old('batch_number') }}" placeholder="Otomatis: PJ1026-001" required>
                                @error('batch_number')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('qty_total') ? 'has-error' : '' }}">
                                <label>Jumlah <span class="text-danger">*</span></label>
                                <input type="number" name="qty_total" class="form-control"
                                       value="{{ old('qty_total') }}" step="0.001" min="0.001" required>
                                @error('qty_total')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('uom_id') ? 'has-error' : '' }}">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="uom_id" class="form-control select2" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}" {{ old('uom_id') == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->name }}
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
                                       value="{{ old('expiry_date') }}">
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
                                            {{ old('status_qc', 'Check QC') === 'Check QC' ? 'checked' : '' }}>
                                        <label for="status_qc_check">
                                            <i class="fa fa-flask text-warning"></i> Check QC
                                        </label>
                                    </div>
                                    <div class="radio radio-inline">
                                        <input type="radio" name="status_qc" value="Release" id="status_qc_release"
                                            {{ old('status_qc') === 'Release' ? 'checked' : '' }}>
                                        <label for="status_qc_release">
                                            <i class="fa fa-check-circle text-success"></i> Release (Langsung Lolos QC)
                                        </label>
                                    </div>
                                </div>
                                <span class="help-block">Release membuat qty langsung tersedia.</span>
                                @error('status_qc')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea name="note" class="form-control" rows="3">{{ old('note') }}</textarea>
                    </div>

                    <hr>
                    <div class="text-right">
                        <a href="{{ route('warehouse.gudang-pj.index') }}" class="btn btn-default mr-2">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan
                        </button>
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

    $('#item_id').select2({
        ajax: {
            url: '{{ route("warehouse.gudang-pj.search-products") }}',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    search: params.term,
                    page: params.page || 1,
                };
            },
            processResults: function (data) {
                return {
                    results: data.results,
                    pagination: data.pagination,
                };
            },
            cache: true
        },
        placeholder: 'Ketik nama produk...',
        minimumInputLength: 0,
        allowClear: true,
        width: '100%',
    });

    // Muat 20 data pertama saat dropdown dibuka (scroll ke bawah memuat halaman berikutnya).
    $('#item_id').on('select2:open', function () {
        var $search = $(this).data('select2').dropdown.$search;
        if ($search && !$search.val()) {
            $search.trigger('input');
        }
    });

    var autoBatch = '';

    function loadBatchNumber() {
        var $input = $('#batch_number');
        var current = $input.val();

        // Jangan timpa nomor batch yang sudah diedit manual.
        if (current !== '' && current !== autoBatch) {
            return;
        }

        $.post('{{ route("warehouse.gudang-pj.preview-batch") }}', {
            _token: '{{ csrf_token() }}',
            date_in: $('input[name="date_in"]').val()
        }).done(function (res) {
            if (res.batch_numbers && res.batch_numbers.length) {
                autoBatch = res.batch_numbers[0];
                $input.val(autoBatch);
            }
        });
    }

    loadBatchNumber();
    $('input[name="date_in"]').on('change', loadBatchNumber);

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

    $('#form-create-pj').on('submit', function (e) {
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

            if (res.duplicate) {
                if (window.confirm(res.message)) {
                    $('<input>', { type: 'hidden', name: 'confirm_duplicate', value: '1' }).appendTo($form);
                    $form.trigger('submit');
                }
                return;
            }

            showFormErrors(res);
        });
    });
});
</script>
@endpush
