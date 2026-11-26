@extends('layouts.admin.app')
@section('title', 'Tambah Bahan Baku')
@section('content')
<div class="row">
    <div class="col-md-12">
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

                    {{-- Company: default company primary user --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('company_id') ? 'has-error' : '' }}">
                                <label>Perusahaan <span class="text-danger">*</span></label>
                                <select name="company_id" id="company_id" class="form-control select2" required>
                                    <option value="">-- Pilih Perusahaan --</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}"
                                            {{ (string) old('company_id', $defaultCompanyId) === (string) $company->id ? 'selected' : '' }}>
                                            {{ $company->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="help-block text-muted">Default: company utama Anda</span>
                                @error('company_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 1: Item | Supplier | Lokasi Gudang --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('ingredient_master_id') ? 'has-error' : '' }}">
                                <label>Bahan Baku <span class="text-danger">*</span></label>
                                <select name="ingredient_master_id" id="ingredient_master_id" class="form-control" required>
                                    <option value="">-- Pilih Bahan Baku --</option>
                                </select>
                                @error('ingredient_master_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('supplier_id') ? 'has-error' : '' }}">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" id="supplier_id" class="form-control select2" required disabled>
                                    <option value="">-- Pilih Bahan Baku Dulu --</option>
                                </select>
                                <input type="hidden" name="item_id" id="item_id" value="{{ old('item_id') }}">
                                @error('supplier_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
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
                                                : (stripos($wh->wh_name, 'Bahan Baku') !== false);
                                        @endphp
                                        <option value="{{ $wh->id }}" {{ $isSelected ? 'selected' : '' }}>
                                            {{ $wh->wh_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('warehouse_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 2: Kategori Item | Tanggal Masuk | Tanggal Kedaluwarsa --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('item_category') ? 'has-error' : '' }}">
                                <label>Kategori Item <span class="text-danger">*</span></label>
                                <select name="item_category" class="form-control" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    @foreach($itemCategories as $cat)
                                        <option value="{{ $cat }}" {{ old('item_category') == $cat ? 'selected' : '' }}>
                                            {{ $cat }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('item_category')<span class="help-block text-danger">{{ $message }}</span>@enderror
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
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('expiry_date') ? 'has-error' : '' }}">
                                <label>Tanggal Kedaluwarsa</label>
                                <input type="date" name="expiry_date" class="form-control"
                                       value="{{ old('expiry_date') }}">
                                @error('expiry_date')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Row 3: Qty per Kemasan | Satuan | Qty Converted (Sistem) --}}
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
                            <div class="form-group {{ $errors->has('uom_id') ? 'has-error' : '' }}">
                                <label>Satuan (UOM) <span class="text-danger">*</span></label>
                                <select name="uom_id" id="uom_id" class="form-control select2" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}" data-symbol="{{ $uom->symbol }}" {{ old('uom_id') == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->name }} ({{ $uom->symbol }})
                                        </option>
                                    @endforeach
                                </select>
                                <span class="help-block text-muted">Hanya gr, kg, ml, L untuk bahan baku</span>
                                @error('uom_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Qty Converted (Sistem)</label>
                                <input type="text" id="converted_qty_display" class="form-control" readonly
                                       placeholder="Auto-calculated">
                                <span class="help-block text-muted">Auto-calculated (gram/ml)</span>
                            </div>
                        </div>
                    </div>

                    {{-- Row 4: Jumlah Kemasan --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('jumlah_kemasan') ? 'has-error' : '' }}">
                                <label>Jumlah Kemasan <span class="text-danger">*</span></label>
                                <input type="number" name="jumlah_kemasan" id="jumlah_kemasan" class="form-control"
                                       value="{{ old('jumlah_kemasan', 1) }}" min="1" required>
                                @error('jumlah_kemasan')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Batch List (editable) --}}
                    <div id="batch-list-wrapper" class="row">
                        <div class="col-md-12">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <strong><i class="fa fa-list"></i> Daftar Batch</strong>
                                    <span id="batch-list-note" class="text-muted pull-right" style="font-size:12px;">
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

                    {{-- Row 4: Referensi PO | Upload COA | Catatan --}}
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

                    {{-- Kategori Gudang: hidden --}}
                    <input type="hidden" name="warehouses_category_display" value="Gudang Bahan Baku">
                    <input type="hidden" name="redirect_back" value="{{ request('redirect_back') }}">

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
    $('.select2').not('#ingredient_master_id').select2({ placeholder: '-- Pilih --', allowClear: true });

    $('#ingredient_master_id').select2({
        ajax: {
            url: '{{ route("warehouse.gudang-bb.search-ingredient-masters") }}',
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
        placeholder: 'Ketik nama bahan baku...',
        minimumInputLength: 0,
        allowClear: true,
        width: '100%',
    });

    // Normalize numeric input: comma → dot, strip thousand separators
    function normalizeNumericInput($el) {
        var val = $el.val();
        if (typeof val !== 'string') return;
        // Replace comma with dot
        var normalized = val.replace(/,/g, '.');
        // If multiple dots, keep only the last one (remove thousand separators)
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

    // Conversion factors
    const conversionFactors = {
        'kg': 1000,  // kg to gram
        'L': 1000,   // L to ml
        'gr': 1,     // gram to gram
        'ml': 1,     // ml to ml
        'pcs': 1     // pcs to pcs
    };

    // Get decimal places from a number string
    function getDecimalPlaces(str) {
        var dot = str.indexOf('.');
        return dot === -1 ? 0 : str.length - dot - 1;
    }

    // Auto-calculate converted qty when qty or uom changes
    function updateConvertedQty() {
        normalizeNumericInput($('#qty_input'));
        const raw      = $('#qty_input').val();
        const qty      = parseFloat(raw) || 0;
        const symbol   = $('#uom_id option:selected').data('symbol');
        const factor   = conversionFactors[symbol] || 1;
        const convertedQty = qty * factor;
        const decimals = getDecimalPlaces(raw);

        if (convertedQty <= 0) {
            $('#converted_qty_display').val('');
            return;
        }

        if (factor === 1) {
            // Same unit (gr/ml) — preserve user's exact formatting
            $('#converted_qty_display').val(raw.replace(/,/g, '.'));
        } else {
            // Converted (kg→gr, L→ml) — show as integer if round, else use input decimals
            var display = convertedQty.toFixed(Math.max(decimals, 0));
            $('#converted_qty_display').val(parseFloat(display));
        }
    }

    $('#qty_input, #uom_id').on('change keyup', updateConvertedQty);

    // Saat bahan baku dipilih, load supplier yang terkait
    $('#ingredient_master_id').on('change', function () {
        var masterId = $(this).val();
        var $supplierSelect = $('#supplier_id');
        var $itemIdInput    = $('#item_id');

        $supplierSelect.empty().append('<option value="">-- Memuat Supplier... --</option>').prop('disabled', true);
        $itemIdInput.val('');

        if (!masterId) {
            $supplierSelect.empty().append('<option value="">-- Pilih Bahan Baku Dulu --</option>');
            return;
        }

        $.get('{{ route("warehouse.gudang-bb.suppliers-by-ingredient") }}', { ingredient_master_id: masterId })
            .done(function (data) {
                $supplierSelect.empty().append('<option value="">-- Pilih Supplier --</option>');
                if (data.length === 0) {
                    $supplierSelect.append('<option value="" disabled>Tidak ada supplier terdaftar</option>');
                } else {
                    $.each(data, function (i, sup) {
                        $supplierSelect.append(
                            $('<option>')
                                .val(sup.id)
                                .text(sup.supplier_name)
                                .attr('data-technical-id', sup.technical_id)
                                .data('technical-id', sup.technical_id)
                                .data('ingredient-name', sup.ingredient_name)
                        );
                    });
                }
                $supplierSelect.prop('disabled', false).trigger('change.select2');
            })
            .fail(function () {
                $supplierSelect.empty().append('<option value="">-- Gagal memuat supplier --</option>');
            });
    });

    // Saat supplier dipilih, set item_id (technical ingredient ID)
    var _preItemId = new URLSearchParams(window.location.search).get('item_id');
    $('#supplier_id').on('change', function () {
        if (_preItemId) {
            $('#item_id').val(_preItemId);
            return;
        }
        var selectedOption = $(this).find('option:selected');
        var technicalId = selectedOption.data('technical-id');
        $('#item_id').val(technicalId || '');
    });

    // Live re-normalize batch qty inputs (delegated, since rows are dynamic)

    // Live re-normalize batch qty inputs (delegated, since rows are dynamic)
    $('#batch-table').on('input', '.batch-qty-input', function () {
        normalizeNumericInput($(this));
    });

    // Re-distribute ketika user mengubah qty salah satu kemasan secara manual.
    // Kemasan yang diubah "di-pin", sisa qty dibagi ke kemasan lain agar Σ tetap = Total Qty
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

        // Normalize numeric inputs
        normalizeNumericInput($('#qty_input'));
        $('input[name="batch_qty_list[]"]').each(function () {
            normalizeNumericInput($(this));
        });

        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        var originalHtml = $btn.html();

        // Validasi wajib: Σ Qty kemasan harus = Total Qty
        var vRes = validateBatchQuantities();
        if (!vRes.ok) {
            $form.prepend('<div class="alert alert-danger">' + vRes.msg + '</div>');
            return;
        }

        // Remove existing error alerts
        $form.find('.alert-danger').remove();
        $form.find('.has-error').removeClass('has-error');
        $form.find('.help-block.text-danger').remove();

        // Show loading
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: new FormData($form[0]),
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false).html(originalHtml);

                $form.prepend(
                    '<div class="alert alert-success"><i class="fa fa-check"></i> Stok berhasil disimpan!</div>'
                );

                // Reset batch list & qty fields
                $('#batchTableBody').html('');
                $('#total_batches').val(0);
                $('#packaging_type').val('').trigger('change.select2');
                $('#batchConfigSection').hide();

                // Keep bahan baku & supplier selected; clear date/qty
                $('#stock_date').val('');
                $('#qty_total').val('');
                $('#notes').val('');

                // Scroll to top
                $('html, body').animate({ scrollTop: 0 }, 300);

                // Redirect 300ms setelah response success
                setTimeout(function () {
                    if (res.redirect) {
                        window.location.href = res.redirect;
                    }
                }, 300);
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

    // Pembagian ke 3 desimal; kemasan terakhir menyerap selisih pembulatan agar Σ == total.
    // Bahan Baku dihitung dalam gram/ml — desimal DIBIARKAN (tidak dibulatkan ke integer).
    function distributeQty(total, count, pinned) {
        pinned = pinned || {};
        var result = [], i, fixedSum = 0, fixedCnt = 0;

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
        if (remaining < 0) {
            for (i = 0; i < count; i++) if (result[i] === null) result[i] = 0;
            return result;
        }

        if (slots === 1) {
            for (i = 0; i < count; i++) {
                if (result[i] === null) { result[i] = remaining; break; }
            }
            return result;
        }

        var per = remaining / slots;
        var lastFree = -1;
        for (i = count - 1; i >= 0; i--) {
            if (result[i] === null) { lastFree = i; break; }
        }

        var assigned = 0;
        for (i = 0; i < count; i++) {
            if (result[i] !== null) continue;
            if (i === lastFree) {
                result[i] = Math.round((remaining - assigned) * 1000) / 1000;
            } else {
                result[i] = Math.round(per * 1000) / 1000;
                assigned += result[i];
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

        $.post('{{ route("warehouse.gudang-bb.preview-batch") }}', {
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

    // Validasi wajib: Σ Qty seluruh kemasan === Total Qty (desimal diperbolehkan)
    function validateBatchQuantities() {
        var rawT = ($('#qty_input').val() || '').replace(/,/g, '.');
        var total = parseFloat(rawT);
        if (isNaN(total)) {
            return { ok: false, msg: 'Total Qty tidak valid.' };
        }
        var $inputs = $('#batch-table tbody .batch-qty-input');
        if (!$inputs.length) return { ok: true };

        var sum = 0, allOk = true;
        $inputs.each(function () {
            var v = parseFloat(($(this).val() || '').replace(/,/g, '.'));
            if (isNaN(v) || v < 0) allOk = false;
            sum += v;
        });

        if (!allOk) {
            return { ok: false, msg: 'Qty per kemasan tidak valid (angka ≥ 0).' };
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
    $('#jumlah_kemasan, #qty_input, #uom_id').on('change input', loadBatchList);

    // Pre-selection from query params (from Bahan Antara breakdown/show page)
    var urlParams = new URLSearchParams(window.location.search);
    var preMasterId = urlParams.get('ingredient_master_id');
    var preSupplierId = urlParams.get('supplier_id');
    var preItemId = urlParams.get('item_id');

    if (preMasterId) {
        $('#status_qc_release').prop('checked', true);

        $.get('{{ route("warehouse.gudang-bb.search-ingredient-masters") }}', { id: preMasterId })
            .done(function (data) {
                if (data.results && data.results.length > 0) {
                    var found = data.results[0];
                    var opt = new Option(found.text, found.id, true, true);
                    $('#ingredient_master_id').append(opt).val(found.id).trigger('change.select2');
                }
            });

        if (preItemId) {
            $.get('{{ route("warehouse.gudang-bb.suppliers-by-ingredient") }}', { ingredient_master_id: preMasterId })
                .done(function (data) {
                    var $sel = $('#supplier_id');
                    $sel.empty().append('<option value="">-- Pilih Supplier --</option>');
                    var $matched = null;

                    $.each(data, function (i, sup) {
                        var $opt = $('<option>')
                            .val(sup.id)
                            .text(sup.supplier_name)
                            .attr('data-technical-id', sup.technical_id)
                            .data('technical-id', sup.technical_id)
                            .data('ingredient-name', sup.ingredient_name);
                        $sel.append($opt);

                        if (String(sup.technical_id) === String(preItemId)) {
                            $matched = $opt;
                        }
                    });

                    if ($matched) {
                        $matched.prop('selected', true);
                    } else if (preSupplierId) {
                        $sel.val(preSupplierId);
                    }

                    $sel.prop('disabled', false).trigger('change.select2').trigger('change');
                    $('#item_id').val(preItemId);
                });
        }
    }
});
</script>
@endpush
