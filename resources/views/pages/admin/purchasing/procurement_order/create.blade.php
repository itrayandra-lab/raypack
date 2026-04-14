@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <form id="po-form" action="{{ route('procurement-orders.store') }}" method="POST">
            @csrf
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ $page }}</h3>
                </div>
                <div class="panel-body">

                    {{-- Header --}}
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal PO <span class="text-danger">*</span></label>
                                <input type="date" name="po_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" id="supplier-select" class="form-control" required>
                                    <option value="">-- Pilih Supplier --</option>
                                    @foreach($suppliers as $s)
                                    <option value="{{ $s->id }}">{{ $s->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Mata Uang</label>
                                <select name="currency" id="currency-select" class="form-control">
                                    @foreach($currencies as $c)
                                    <option value="{{ $c->code ?: $c->name }}" data-id="{{ $c->id }}">{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Kurs <small class="text-muted" id="kurs-date"></small></label>
                                <div class="input-group">
                                    <span class="input-group-addon">Rp</span>
                                    <input type="number" name="exchange_rate" id="exchange-rate" class="form-control" value="1" min="0" step="any" required>
                                </div>
                                <small id="kurs-warning" class="text-danger" style="display:none">
                                    <i class="fa fa-exclamation-triangle"></i> Kurs belum tersedia, isi manual
                                </small>
                            </div>
                        </div>
                        {{-- Syarat Pembayaran & Alamat Pengiriman disembunyikan --}}
                        <input type="hidden" name="payment_terms" value="">
                    </div>
                    <div class="row">
                        <input type="hidden" name="delivery_address" value="">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="note" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>

                    <hr>

                    {{-- Tabel Item --}}
                    <h4>Item Pembelian
                        <button type="button" class="btn btn-success btn-xs pull-right" id="add-row">
                            <i class="fa fa-plus"></i> Tambah Baris
                        </button>
                    </h4>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="items-table">
                            <thead>
                                <tr>
                                    <th width="3%">#</th>
                                    <th width="25%">Nama Barang <small class="text-muted">(dari PR yang di-acc)</small></th>
                                    <th width="9%">Qty</th>
                                    <th width="8%">Satuan</th>
                                    <th width="11%">Harga Satuan</th>
                                    <th width="7%">Disc %</th>
                                    <th width="7%">PPN %</th>
                                    <th width="11%">Total</th>
                                    <th width="13%">Catatan</th>
                                    <th width="4%"></th>
                                </tr>
                            </thead>
                            <tbody id="items-body"></tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="7" class="text-right"><strong>Subtotal</strong></td>
                                    <td class="text-right" id="subtotal-display">0</td>
                                    <td colspan="2"></td>
                                </tr>
                                <tr>
                                    <td colspan="7" class="text-right">Diskon (Rp)</td>
                                    <td><input type="number" name="discount_amount" id="discount-amount" class="form-control input-sm text-right" value="0" min="0" step="any"></td>
                                    <td colspan="2"></td>
                                </tr>
                                <tr>
                                    <td colspan="7" class="text-right">Pajak (Rp)</td>
                                    <td><input type="number" name="tax_amount" id="tax-amount" class="form-control input-sm text-right" value="0" min="0" step="any"></td>
                                    <td colspan="2"></td>
                                </tr>
                                <tr class="active">
                                    <td colspan="7" class="text-right"><strong>Grand Total</strong></td>
                                    <td class="text-right"><strong id="grand-total-display">0</strong></td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                </div>
                <div class="panel-footer text-right">
                    <a href="{{ route('procurement-orders.index') }}" class="btn btn-default">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container { width: 100% !important; }
.select2-results__option small,
.select2-results__option div small { color: #ccc !important; }
.select2-results__option--highlighted small,
.select2-results__option--highlighted div small { color: #ddd !important; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    let rowIdx = 0;
    const searchUrl = "{{ route('procurement-orders.search-pr-items') }}";

    $('#supplier-select').select2({ placeholder: 'Pilih supplier...', allowClear: true });

    // Auto-fetch kurs saat currency berubah
    const rateUrl = "{{ route('procurement-orders.get-rate') }}";

    function fetchRate(currencyId) {
        if (!currencyId) return;
        $.get(rateUrl, { currency_id: currencyId }, function (res) {
            if (res.rate) {
                $('#exchange-rate').val(res.rate);
                $('#kurs-date').text(res.start_date ? '(per ' + res.start_date + ')' : '');
                $('#kurs-warning').hide();
            } else {
                $('#exchange-rate').val('');
                $('#kurs-date').text('');
                $('#kurs-warning').show();
            }
        });
    }

    $('#currency-select').on('change', function () {
        const selectedId = $(this).find(':selected').data('id');
        const val = $(this).val();
        if (val === 'IDR') {
            $('#exchange-rate').val(1);
            $('#kurs-date').text('');
        } else {
            fetchRate(selectedId);
        }
    });

    // Trigger saat load jika default bukan IDR
    (function () {
        const sel = $('#currency-select');
        if (sel.val() !== 'IDR') fetchRate(sel.find(':selected').data('id'));
    })();

    const uomOptions = '<option value="">--</option>' +
        @foreach($uoms as $uom)
        '<option value="{{ $uom->id }}">{{ $uom->symbol }}</option>' +
        @endforeach '';

    function fmt(n) {
        return parseFloat(n || 0).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 4 });
    }

    function calcRowTotal(row) {
        const qty   = parseFloat(row.find('.qty-input').val()) || 0;
        const price = parseFloat(row.find('.price-input').val()) || 0;
        const disc  = parseFloat(row.find('.disc-input').val()) || 0;
        const tax   = parseFloat(row.find('.tax-input').val()) || 0;
        const base  = qty * price;
        const d     = base * (disc / 100);
        const t     = (base - d) * (tax / 100);
        const total = base - d + t;
        row.find('.total-display').text(fmt(total));
        row.find('.total-hidden').val(total.toFixed(2));
        recalcGrand();
    }

    function recalcGrand() {
        let sub = 0;
        $('#items-body tr').each(function () { sub += parseFloat($(this).find('.total-hidden').val()) || 0; });
        const disc  = parseFloat($('#discount-amount').val()) || 0;
        const tax   = parseFloat($('#tax-amount').val()) || 0;
        $('#subtotal-display').text(fmt(sub));
        $('#grand-total-display').text(fmt(sub - disc + tax));
    }

    function buildRow(idx) {
        return '<tr data-idx="' + idx + '">' +
            '<td class="text-center">' + (idx + 1) + '</td>' +
            '<td>' +
                '<input type="hidden" name="items[' + idx + '][purchase_request_item_id]" class="pr-item-id">' +
                '<input type="hidden" name="items[' + idx + '][item_type]" class="item-type-hidden" value="OTHER">' +
                '<input type="hidden" name="items[' + idx + '][item_id]" class="item-id-hidden">' +
                '<input type="hidden" name="items[' + idx + '][item_name]" class="item-name-hidden">' +
                '<select class="form-control input-sm item-search-select" style="width:100%"></select>' +
            '</td>' +
            '<td><input type="number" name="items[' + idx + '][quantity]" class="form-control input-sm text-right qty-input" value="1" min="0.0001" step="any" required></td>' +
            '<td><select name="items[' + idx + '][uom_id]" class="form-control input-sm uom-sel" required>' + uomOptions + '</select></td>' +
            '<td><input type="number" name="items[' + idx + '][unit_price]" class="form-control input-sm text-right price-input" value="0" min="0" step="any" required></td>' +
            '<td><input type="number" name="items[' + idx + '][discount_percent]" class="form-control input-sm text-right disc-input" value="0" min="0" max="100" step="any"></td>' +
            '<td><input type="number" name="items[' + idx + '][tax_percent]" class="form-control input-sm text-right tax-input" value="0" min="0" max="100" step="any"></td>' +
            '<td class="text-right total-display">0</td>' +
            '<input type="hidden" name="items[' + idx + '][total_price]" class="total-hidden" value="0">' +
            '<td><input type="text" name="items[' + idx + '][note]" class="form-control input-sm" placeholder="Catatan..."></td>' +
            '<td class="text-center"><button type="button" class="btn btn-danger btn-xs remove-row"><i class="fa fa-trash"></i></button></td>' +
        '</tr>';
    }

    function initItemSelect(row) {
        const sel = row.find('.item-search-select');

        sel.select2({
            placeholder: 'Cari barang dari PR yang di-acc...',
            allowClear: true,
            minimumInputLength: 0,
            ajax: {
                url: searchUrl,
                dataType: 'json',
                delay: 250,
                data: function (p) { return { q: p.term || '' }; },
                processResults: function (data) {
                    return {
                        results: data.results.map(function (i) {
                            return {
                                id:   i.id,
                                text: i.item_name,
                                data: i
                            };
                        })
                    };
                }
            },
            templateResult: function (item) {
                if (!item.id) return item.text;
                const d = item.data || {};
                return $('<div><div>' + item.text + '</div><small style="color:#888">No PR: ' + (d.pr_number || '-') + ' | Qty acc: ' + (d.qty || '-') + ' ' + (d.uom_symbol || '') + '</small></div>');
            }
        });

        sel.on('select2:select', function (e) {
            const d = e.params.data.data;
            row.find('.pr-item-id').val(d.id);
            row.find('.item-type-hidden').val(d.item_type);
            row.find('.item-id-hidden').val(d.item_id || '');
            row.find('.item-name-hidden').val(d.item_name);
            row.find('.qty-input').val(d.qty);
            // Set satuan
            const uomSel = row.find('.uom-sel');
            uomSel.val(d.uom_id).trigger('change');
            calcRowTotal(row);
        });

        sel.on('select2:clear', function () {
            row.find('.pr-item-id, .item-type-hidden, .item-id-hidden, .item-name-hidden').val('');
            row.find('.item-type-hidden').val('OTHER');
        });
    }

    function addRow() {
        const idx    = rowIdx++;
        const newRow = $(buildRow(idx));
        $('#items-body').append(newRow);

        newRow.find('.uom-sel').select2({ placeholder: 'Satuan...', allowClear: true });
        initItemSelect(newRow);

        newRow.find('.qty-input, .price-input, .disc-input, .tax-input').on('input', function () {
            calcRowTotal($(this).closest('tr'));
        });
    }

    addRow();

    $('#add-row').on('click', addRow);

    $(document).on('click', '.remove-row', function () {
        if ($('#items-body tr').length > 1) { $(this).closest('tr').remove(); recalcGrand(); }
    });

    $('#discount-amount, #tax-amount').on('input', recalcGrand);

    // Sync item_name sebelum submit (karena select2 tidak submit value text)
    $('#po-form').on('submit', function (e) {
        e.preventDefault();

        // Validasi minimal 1 item
        let valid = true;
        $('#items-body tr').each(function () {
            const name = $(this).find('.item-name-hidden').val();
            if (!name) {
                Swal.fire('Perhatian', 'Pilih nama barang untuk semua baris item.', 'warning');
                valid = false;
                return false;
            }
        });
        if (!valid) return;

        const btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                window.location.href = res.redirect || "{{ route('procurement-orders.index') }}";
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
                let msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON?.errors) msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                else if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;
                Swal.fire({ icon: 'error', title: 'Error', html: msg });
            }
        });
    });
});
</script>
@endpush
