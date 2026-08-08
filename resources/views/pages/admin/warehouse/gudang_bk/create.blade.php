@extends('layouts.admin.app')
@section('title', 'Tambah Bahan Pengemas')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Form Penerimaan Bahan Pengemas</h3>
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

                <form action="{{ route('warehouse.gudang-bk.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    @php
                        $defaultWh = $warehouses->first(fn($wh) => stripos($wh->wh_name, 'Kemasan') !== false) ?? $warehouses->first();
                    @endphp
                    <input type="hidden" name="warehouse_id" value="{{ $defaultWh->id ?? '' }}">

                    {{-- Row 1: Bahan Pengemas | Supplier | Tanggal Masuk --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('item_id') ? 'has-error' : '' }}">
                                <label>Bahan Pengemas <span class="text-danger">*</span></label>
                                <select name="item_id" id="item_id" class="form-control" required>
                                    <option value="">-- Pilih Bahan Pengemas --</option>
                                </select>
                                @error('item_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
<div class="col-md-3">
                            <div class="form-group {{ $errors->has('uom_id') ? 'has-error' : '' }}">
                                <label>Satuan (UOM) <span class="text-danger">*</span></label>
                                <select name="uom_id" id="uom_id" class="form-control select2" required>
                                    <option value="">-- Pilih Satuan (UOM) --</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}" data-symbol="{{ $uom->symbol }}">
                                            {{ $uom->name }} ({{ $uom->symbol }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('uom_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group {{ $errors->has('supplier_id') ? 'has-error' : '' }}">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select id="supplier_id" class="form-control" required disabled>
                                    <option value="">-- Pilih Bahan Pengemas Dulu --</option>
                                </select>
                                <input type="hidden" name="supplier_id" id="supplier_id_hidden" value="">
                                @error('supplier_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('date_in') ? 'has-error' : '' }}">
                                <label>Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" name="date_in" class="form-control"
                                       value="{{ old('date_in', date('Y-m-d')) }}" required>
                                @error('date_in')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 2: Total Qty | Jumlah Kemasan | Tanggal Kedaluwarsa --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('qty_input') ? 'has-error' : '' }}">
                                <label>Total Qty <span class="text-danger">*</span></label>
                                <input type="text" name="qty_input" id="qty_input" class="form-control"
                                       value="{{ old('qty_input') }}" inputmode="decimal"
                                       placeholder="Contoh: 10000" required>
                                <span class="help-block text-muted">Total qty, akan dibagi otomatis per kemasan</span>
                                @error('qty_input')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('jumlah_kemasan') ? 'has-error' : '' }}">
                                <label>Jumlah Kemasan <span class="text-danger">*</span></label>
                                <input type="number" name="jumlah_kemasan" id="jumlah_kemasan" class="form-control"
                                       value="{{ old('jumlah_kemasan', 1) }}" min="1" required>
                                @error('jumlah_kemasan')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('expiry_date') ? 'has-error' : '' }}">
                                <label>Tanggal Kedaluwarsa</label>
                                <input type="date" name="expiry_date" class="form-control"
                                       value="{{ old('expiry_date') }}">
                                @error('expiry_date')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Batch List (editable) --}}
                    <div id="batch-list-wrapper" class="row">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <strong><i class="fa fa-list"></i> Daftar Batch</strong>
                                    <span class="text-muted pull-right" style="font-size:12px;">
                                        <i class="fa fa-pencil"></i> Batch number dapat diedit langsung
                                    </span>
                                </div>
                                <div class="panel-body" style="max-height:300px;overflow-y:auto;">
                                    <table class="table table-bordered table-striped table-condensed" id="batch-table">
                                        <thead>
                                            <tr>
                                                <th style="width:50px;">#</th>
                                                <th>Batch Number</th>
                                                <th>Qty per Kemasan</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Row: Status QC --}}
                    <div class="row">
                        <div class="col-md-12">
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
                                @error('status_qc')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 5: Referensi PO | Upload COA | Catatan --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('po_reference') ? 'has-error' : '' }}">
                                <label>Referensi PO</label>
                                <input type="text" name="po_reference" class="form-control"
                                       value="{{ old('po_reference', request('po_id') ? 'PO-' . request('po_id') : '') }}"
                                       placeholder="No. PO (opsional)">
                                @error('po_reference')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('coa_file') ? 'has-error' : '' }}">
                                <label>Upload COA</label>
                                <input type="file" name="coa_file" class="form-control"
                                       accept=".jpg,.jpeg,.png,.pdf">
                                <span class="help-block text-muted">jpg, jpeg, png, pdf — maks 5MB</span>
                                @error('coa_file')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('note') ? 'has-error' : '' }}">
                                <label>Catatan</label>
                                <textarea name="note" class="form-control" rows="3"
                                          placeholder="Catatan tambahan...">{{ old('note') }}</textarea>
                                @error('note')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <hr>
                    <a href="{{ route('warehouse.gudang-bk.index') }}" class="btn btn-default">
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
    $('.select2').not('#item_id').select2({ placeholder: '-- Pilih --', allowClear: true });

    $('#item_id').select2({
        ajax: {
            url: '{{ route("warehouse.gudang-bk.search-packaging-types") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    search: params.term,
                    page: params.page || 1,
                };
            },
            processResults: function(data) {
                return {
                    results: data.results,
                    pagination: { more: data.pagination.more },
                };
            },
            cache: true
        },
        placeholder: 'Ketik nama bahan pengemas...',
        minimumInputLength: 0,
        allowClear: true,
        width: '100%',
    });

    // Normalize numeric input: comma → dot, strip thousand separators
    function normalizeNumericInput($el) {
        var val = $el.val();
        if (typeof val !== 'string') return;
        var normalized = val.replace(/,/g, '.');
        var parts = normalized.split('.');
        if (parts.length > 2) {
            normalized = parts.slice(0, -1).join('') + '.' + parts[parts.length - 1];
        }
        if (normalized !== val) {
            $el.val(normalized);
        }
    }

    $('#qty_input').on('input', function () {
        normalizeNumericInput($(this));
    });

    // Saat bahan pengemas dipilih, auto-pilih supplier
    $('#item_id').on('change', function () {
        var packagingId = $(this).val();
        var $supplierSelect = $('#supplier_id');
        var $uomSelect = $('#uom_id');

        $supplierSelect.empty().append('<option value="">-- Memuat... --</option>').prop('disabled', true);
        $('#supplier_id_hidden').val('');
        $uomSelect.val('');

        if (!packagingId) {
            $supplierSelect.empty().append('<option value="">-- Pilih Bahan Pengemas Dulu --</option>');
            return;
        }

        $.get('{{ route("warehouse.gudang-bk.suppliers-by-packaging") }}', { packaging_type_id: packagingId })
            .done(function (res) {
                // Supplier
                $supplierSelect.empty();
                if (res.suppliers && res.suppliers.length > 0) {
                    var sup = res.suppliers[0];
                    $supplierSelect.append(
                        $('<option>').val(sup.id).text(sup.supplier_name).prop('selected', true)
                    );
                    $('#supplier_id_hidden').val(sup.id);
                } else {
                    $supplierSelect.append('<option value="">Tidak ada supplier</option>');
                    $('#supplier_id_hidden').val('');
                }
                $supplierSelect.prop('disabled', true);

                // UOM: auto-fill dari kemasan, tetap bisa diubah user
                if (res.uom && res.has_uom) {
                    $uomSelect.val(res.uom.id);
                } else {
                    $uomSelect.val('');
                }
                $uomSelect.trigger('change.select2');
            })
            .fail(function () {
                $supplierSelect.empty().append('<option value="">-- Gagal memuat --</option>');
                $uomSelect.val('').trigger('change.select2');
            });
    });

    // Live normalize for batch qty inputs (delegated, since rows are dynamic)
    $('#batch-table').on('input', '.batch-qty-input', function () {
        normalizeNumericInput($(this));
    });

    // Re-distribute ketika user mengubah qty salah satu kemasan secara manual
    // Kemasan yang diubah "di-pin", sisa qty dibagi rata ke kemasan lain agar Σ tetap = Total Qty
    $('#batch-table').on('change', '.batch-qty-input', function () {
        var $input = $(this);
        var rowIdx = $input.closest('tr').index();
        var raw = ($input.val() || '').replace(/,/g, '.');
        var v = parseFloat(raw);

        if (isNaN(v) || v < 0) {
            delete manualQty[rowIdx];
        } else {
            manualQty[rowIdx] = v;
        }

        var batchNumbers = [];
        $('#batch-table tbody tr').each(function () {
            batchNumbers.push($(this).find('.batch-number-input').val());
        });
        renderBatchList(batchNumbers);
    });

    // AJAX form submission with loading button
    $('form').on('submit', function (e) {
        e.preventDefault();

        normalizeNumericInput($('#qty_input'));
        $('input[name="batch_qty_list[]"]').each(function () {
            normalizeNumericInput($(this));
        });

        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        var originalHtml = $btn.html();

        // Validasi wajib: Σ Qty kemasan harus = Total Qty dan tidak ada pecahan
        var vRes = validateBatchQuantities();
        if (!vRes.ok) {
            $form.prepend('<div class="alert alert-danger">' + vRes.msg + '</div>');
            return;
        }

        $form.find('.alert-danger').remove();
        $form.find('.has-error').removeClass('has-error');
        $form.find('.help-block.text-danger').remove();

        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: new FormData($form[0]),
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                if (res.redirect) {
                    window.location.href = res.redirect;
                }
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html(originalHtml);

                if (xhr.status === 422) {
                    var errors = xhr.responseJSON.errors;
                    var list = '<ul class="mb-0">';
                    $.each(errors, function (field, msgs) {
                        list += '<li>' + msgs[0] + '</li>';
                        var $input = $form.find('[name="' + field + '"]');
                        $input.closest('.form-group').addClass('has-error');
                        $input.after('<span class="help-block text-danger">' + msgs[0] + '</span>');
                    });
                    list += '</ul>';
                    $form.prepend('<div class="alert alert-danger">' + list + '</div>');
                } else {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan server.';
                    $form.prepend('<div class="alert alert-danger">' + msg + '</div>');
                }
            }
        });
    });

    // ---- Batch List (auto-load, editable) ----
    // Qty yang sudah diubah user secara manual (index baris -> qty), di-pin agar tidak dibagi ulang
    var manualQty = {};

    function getUomSymbol() {
        var $sel = $('#uom_id :selected');
        return $sel.length ? String($sel.data('symbol') || '').toLowerCase() : '';
    }

    // Satuan tetap (pcs/unit) wajib bilangan bulat; bobot/volume (kg/L) boleh pecahan
    function isCountUom() {
        var s = getUomSymbol();
        return (s !== 'kg' && s !== 'l');
    }

    // Pembagian integer: totalQty dibagi rata tanpa pecahan, sisa (remainder) dipecah +1
    // ke kemasan-kemasan awal. Baris di `pinned` (manual) tidak ikut dibagi.
    function distributeQty(total, count, pinned) {
        pinned = pinned || {};
        var result = [];
        var i, fixedSum = 0, fixedCnt = 0;

        for (i = 0; i < count; i++) {
            if (typeof pinned[i] === 'number') {
                result[i] = pinned[i];
                fixedSum += pinned[i];
                fixedCnt++;
            } else {
                result[i] = null;
            }
        }

        var slots = count - fixedCnt;
        if (slots <= 0) return result;

        var remaining = total - fixedSum;
        var base = Math.floor(remaining / slots);
        var rem = remaining - (base * slots);   // sisa setelah pembagian bulat
        var boost = Math.floor(rem);            // jumlah kemasan awal yang mendapat +1
        var leftover = rem - boost;             // bagian pecahan (hanya bila total pecahan)

        for (i = 0; i < count; i++) {
            if (result[i] === null) {
                if (boost > 0) { result[i] = base + 1; boost--; }
                else { result[i] = base; }
            }
        }
        // Pecahan tak terbagi dilimpahkan ke kemasan non-manual terakhir agar Σ == total
        if (leftover !== 0) {
            for (i = count - 1; i >= 0; i--) {
                if (typeof pinned[i] !== 'number') { result[i] = result[i] + leftover; break; }
            }
        }
        return result;
    }

    function formatQty(v) {
        if (typeof v !== 'number' || isNaN(v)) return '';
        if (Number.isInteger(v)) return String(v);
        return String(Math.round(v * 1000) / 1000);
    }

    function loadBatchList() {
        normalizeNumericInput($('#qty_input'));
        manualQty = {};
        var jumlahKemasan = parseInt($('#jumlah_kemasan').val()) || 1;
        var dateIn = $('input[name="date_in"]').val();

        if (jumlahKemasan < 1) return;

        $.post('{{ route("warehouse.gudang-bk.preview-batch") }}', {
            _token: '{{ csrf_token() }}',
            jumlah_kemasan: jumlahKemasan,
            date_in: dateIn
        })
        .done(function (res) {
            renderBatchList(res.batch_numbers);
        });
    }

    function renderBatchList(batchNumbers) {
        var rawQty = ($('#qty_input').val() || '').replace(/,/g, '.');
        var totalQty = parseFloat(rawQty);
        if (isNaN(totalQty)) totalQty = 0;
        var jumlah = batchNumbers.length;
        var qtyList = distributeQty(totalQty, jumlah, manualQty);
        var $tbody = $('#batch-table tbody').empty();

        $.each(batchNumbers, function (i, bn) {
            var idx = i + 1;
            var qty = (qtyList[i] !== null && qtyList[i] !== undefined) ? qtyList[i] : '';
            var row = $('<tr>').append(
                $('<td>').text(idx),
                $('<td>').append(
                    $('<input>', {
                        type: 'text',
                        name: 'batch_numbers[]',
                        class: 'form-control input-sm batch-number-input',
                        value: bn,
                        style: 'width:200px;'
                    })
                ),
                $('<td>').append(
                    $('<input>', {
                        type: 'text',
                        name: 'batch_qty_list[]',
                        class: 'form-control input-sm batch-qty-input',
                        value: formatQty(qty),
                        inputmode: 'decimal',
                        style: 'width:150px;'
                    })
                )
            );
            $tbody.append(row);
        });
    }

    // Validasi wajib: Σ Qty seluruh kemasan === Total Qty, dan (untuk pcs/unit) semua bulat ≥ 0
    function validateBatchQuantities() {
        var rawT = ($('#qty_input').val() || '').replace(/,/g, '.');
        var total = parseFloat(rawT);
        if (isNaN(total)) {
            return { ok: false, msg: 'Total Qty tidak valid.' };
        }
        var $inputs = $('#batch-table tbody .batch-qty-input');
        if (!$inputs.length) return { ok: true };

        var countUom = isCountUom();
        var sum = 0;
        var allOk = true;
        $inputs.each(function () {
            var v = parseFloat(($(this).val() || '').replace(/,/g, '.'));
            if (isNaN(v) || v < 0 || (countUom && !Number.isInteger(v))) allOk = false;
            sum += v;
        });

        if (!allOk) {
            return {
                ok: false,
                msg: countUom
                    ? 'Qty per kemasan harus bilangan bulat (integer) dan ≥ 0.'
                    : 'Qty per kemasan tidak valid (angka ≥ 0).'
            };
        }
        if (Math.abs(sum - total) > 0.0001) {
            return {
                ok: false,
                msg: 'Total Qty kemasan (' + formatQty(sum) + ') tidak sama dengan Total Qty (' + formatQty(total) + ').'
            };
        }
        return { ok: true };
    }

    // Load batch list on page load and when jumlah_kemasan/qty/uom changes
    loadBatchList();
    $('#jumlah_kemasan, #qty_input').on('change input', loadBatchList);
});
</script>
@endpush
