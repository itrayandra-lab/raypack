@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
#items-table td, #items-table th { vertical-align: middle !important; }
#items-table input, #items-table select { font-size: 13px; }
.select2-container { width: 100% !important; }
#items-table td.col-foreign { background: #fffde7; }
#items-table td.col-idr    { background: #e8f5e9; }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <form action="{{ route('procurement-orders.update', $procurementOrder->id) }}" method="POST" id="po-form">
            @csrf
            @method('PUT')
            <input type="hidden" name="payment_terms" value="">
            <input type="hidden" name="delivery_address" value="">
            <input type="hidden" name="discount_mode" id="discount_mode" value="{{ $procurementOrder->discount_mode }}">
            <input type="hidden" name="discount_value" id="discount_value" value="{{ $procurementOrder->discount_mode === 'percentage' ? $procurementOrder->discount_percentage : $procurementOrder->discount_amount }}">

            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ $page }}</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>No. PO <span class="text-danger">*</span></label>
                                <input type="text" name="po_number" class="form-control"
                                    value="{{ $procurementOrder->po_number }}"
                                    style="background:#f0f7ff;color:#1a73e8;font-weight:bold;font-size:12px"
                                    required placeholder="No. PO">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Tanggal PO <span class="text-danger">*</span></label>
                                <input type="date" name="po_date" class="form-control"
                                    value="{{ $procurementOrder->po_date->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" class="form-control select2" required>
                                    <option value="">-- Pilih Supplier --</option>
                                    @foreach($suppliers as $s)
                                    <option value="{{ $s->id }}" {{ $s->id == $procurementOrder->supplier_id ? 'selected' : '' }}>
                                        {{ $s->full_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Mata Uang <span class="text-danger">*</span></label>
                                <select name="currency" id="currency" class="form-control select2" required>
                                    <option value="IDR" {{ $poCurrency == 'IDR' ? 'selected' : '' }}>IDR – Rupiah</option>
                                    <option value="USD" {{ $poCurrency == 'USD' ? 'selected' : '' }}>USD – Dolar AS</option>
                                    <option value="EUR" {{ $poCurrency == 'EUR' ? 'selected' : '' }}>EUR – Euro</option>
                                    <option value="SGD" {{ $poCurrency == 'SGD' ? 'selected' : '' }}>SGD – Dolar Singapura</option>
                                    <option value="MYR" {{ $poCurrency == 'MYR' ? 'selected' : '' }}>MYR – Ringgit Malaysia</option>
                                    <option value="THB" {{ $poCurrency == 'THB' ? 'selected' : '' }}>THB – Baht Thailand</option>
                                    <option value="PHP" {{ $poCurrency == 'PHP' ? 'selected' : '' }}>PHP – Peso Filipina</option>
                                    <option value="VND" {{ $poCurrency == 'VND' ? 'selected' : '' }}>VND – Dong Vietnam</option>
                                    <option value="BDT" {{ $poCurrency == 'BDT' ? 'selected' : '' }}>BDT – Taka Bangladesh</option>
                                    <option value="PKR" {{ $poCurrency == 'PKR' ? 'selected' : '' }}>PKR – Rupee Pakistan</option>
                                    <option value="INR" {{ $poCurrency == 'INR' ? 'selected' : '' }}>INR – Rupee India</option>
                                    <option value="LKR" {{ $poCurrency == 'LKR' ? 'selected' : '' }}>LKR – Rupee Sri Lanka</option>
                                    <option value="NPR" {{ $poCurrency == 'NPR' ? 'selected' : '' }}>NPR – Rupee Nepal</option>
                                    <option value="CNY" {{ $poCurrency == 'CNY' ? 'selected' : '' }}>CNY – Yuan Tiongkok</option>
                                    <option value="JPY" {{ $poCurrency == 'JPY' ? 'selected' : '' }}>JPY – Yen Jepang</option>
                                    <option value="KRW" {{ $poCurrency == 'KRW' ? 'selected' : '' }}>KRW – Won Korea</option>
                                    <option value="HKD" {{ $poCurrency == 'HKD' ? 'selected' : '' }}>HKD – Dolar Hong Kong</option>
                                    <option value="TWD" {{ $poCurrency == 'TWD' ? 'selected' : '' }}>TWD – Dolar Taiwan</option>
                                    <option value="AUD" {{ $poCurrency == 'AUD' ? 'selected' : '' }}>AUD – Dolar Australia</option>
                                    <option value="SAR" {{ $poCurrency == 'SAR' ? 'selected' : '' }}>SAR – Riyal Arab Saudi</option>
                                    <option value="AED" {{ $poCurrency == 'AED' ? 'selected' : '' }}>AED – Dirham UAE</option>
                                    <option value="TRY" {{ $poCurrency == 'TRY' ? 'selected' : '' }}>TRY – Lira Turki</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-1" id="kurs-field">
                            <div class="form-group">
                                <label>Kurs ke IDR</label>
                                <input type="number" name="exchange_rate" id="exchange_rate" class="form-control"
                                    value="{{ $poKurs }}" min="1" step="any">
                            </div>
                        </div>
                        <div class="col-md-1">
                            <div class="form-group">
                                <label>PPN</label>
                                <select name="ppn_mode" id="ppn_mode" class="form-control" required>
                                    <option value="0" {{ !$procurementOrder->is_ppn ? 'selected' : '' }}>Non PPN</option>
                                    <option value="ppn" {{ $procurementOrder->is_ppn ? 'selected' : '' }}>PPN ({{ $ppnRate }}%)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="note" class="form-control" rows="2"
                                    placeholder="Catatan tambahan untuk supplier...">{{ $procurementOrder->note }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <h4>Item Pembelian</h4>

                    <table class="table table-bordered" id="items-table">
                        <thead>
                            <tr>
                                <th width="10%">Tipe</th>
                                <th width="20%">Nama Barang</th>
                                <th width="6%">Qty</th>
                                <th width="7%">Satuan</th>
                                <th width="9%" style="background:#fffde7">Harga Asing</th>
                                <th width="9%" style="background:#e8f5e9">Harga IDR</th>
                                <th width="8%">IDR Result</th>
                                <th width="5%">Disc %</th>
                                <th width="9%">Total</th>
                                <th width="5%">
                                    <button type="button" class="btn btn-success btn-sm" id="add-row">
                                        <i class="fa fa-plus"></i>
                                    </button>
                                </th>
                            </tr>
                        </thead>
                        <tbody id="items-body"></tbody>
                    </table>

                    <div class="row">
                        <div class="col-md-5 col-md-offset-7">
                            <table class="table table-condensed table-bordered" id="summary-table">
                                <tr>
                                    <td>
                                        Subtotal
                                        <button type="button" class="btn btn-xs btn-warning pull-right" id="btn-discount">
                                            <i class="fa fa-tag"></i> Diskon
                                        </button>
                                    </td>
                                    <td class="text-right" id="summary-subtotal" style="white-space:nowrap">Rp0</td>
                                </tr>
                                <tr id="row-discount" style="display:none">
                                    <td class="text-muted">Diskon <span id="discount-label"></span></td>
                                    <td class="text-right text-danger" id="summary-discount" style="white-space:nowrap">- Rp0</td>
                                </tr>
                                <tr id="row-after-disc" style="display:none">
                                    <td class="text-muted">Setelah Diskon</td>
                                    <td class="text-right" id="summary-after-disc" style="white-space:nowrap">Rp0</td>
                                </tr>
                                <tr id="ppn-row" style="display:none">
                                    <td>PPN <span id="ppn-rate-label"></span></td>
                                    <td class="text-right text-warning" id="summary-ppn" style="white-space:nowrap">Rp0</td>
                                </tr>
                                {{-- Biaya Lain header row --}}
                                <tr style="background:#f9f9f9">
                                    <td colspan="2">
                                        <span style="font-weight:600">Biaya Lain</span>
                                        <button type="button" class="btn btn-xs btn-success pull-right" id="btn-add-cost">
                                            <i class="fa fa-plus"></i> Tambah Biaya Lain
                                        </button>
                                    </td>
                                </tr>
                                {{-- Baris biaya lain (diisi via JS) --}}
                                <tbody id="additional-costs-body"></tbody>
                                <tr id="no-cost-placeholder">
                                    <td colspan="2" class="text-muted text-center" style="font-size:12px;font-style:italic">
                                        Belum ada biaya tambahan
                                    </td>
                                </tr>
                                <tr id="row-additional-costs" style="display:none">
                                    <td class="text-muted">Total Biaya Lain</td>
                                    <td class="text-right text-info" id="summary-additional-costs" style="white-space:nowrap">Rp0</td>
                                </tr>
                                <tr class="active">
                                    <td><strong>Grand Total</strong></td>
                                    <td class="text-right text-primary" style="white-space:nowrap">
                                        <strong id="grand-total" style="font-size:15px">Rp0</strong>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="panel-footer text-right">
                    <a href="{{ route('procurement-orders.index') }}" class="btn btn-default">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Diskon --}}
<div class="modal fade" id="modal-discount" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-tag"></i> Atur Diskon</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Mode Diskon</label>
                    <select id="modal-discount-mode" class="form-control">
                        <option value="nominal">Nominal (Rp)</option>
                        <option value="percentage">Persentase (%)</option>
                    </select>
                </div>
                <div class="form-group" id="modal-disc-nom-group">
                    <label>Nominal Diskon</label>
                    <div class="input-group">
                        <span class="input-group-addon">Rp</span>
                        <input type="number" id="modal-discount-nominal" class="form-control" value="0" min="0" step="any">
                    </div>
                </div>
                <div class="form-group" id="modal-disc-pct-group" style="display:none">
                    <label>Persentase Diskon</label>
                    <div class="input-group">
                        <input type="number" id="modal-discount-pct" class="form-control" value="0" min="0" max="100" step="any">
                        <span class="input-group-addon">%</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btn-apply-discount">Terapkan</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    let rowIdx = 0;
    const searchUrl = "{{ route('procurement-orders.search-pr-items') }}";
    const converters = @json($convertersJs);
    const uomOpts    = @json($uomsJs);
    const ppnRate    = {{ $ppnRate }};
    const existingItems = @json($existingItemsJs);

    $('.select2').select2({ placeholder: 'Pilih...', allowClear: true });

    function fmtRp(n) {
        return 'Rp' + Math.round(n || 0).toLocaleString('id-ID');
    }

    function calcRow(tr) {
        const kurs    = parseFloat($('#exchange_rate').val()) || 1;
        const foreign = parseFloat(tr.find('.price-foreign').val()) || 0;
        const idr     = parseFloat(tr.find('.price-idr').val()) || 0;
        const qty     = parseFloat(tr.find('.qty-input').val()) || 1;
        const disc    = parseFloat(tr.find('.disc-input').val()) || 0;
        const idrRes  = (kurs * foreign) + idr;
        const total   = idrRes * qty * (1 - disc / 100);
        tr.find('.idr-result').val(fmtRp(idrRes));
        tr.find('.total-disp').val(fmtRp(total));
        tr.find('.total-h').val(total.toFixed(2));
        recalcGrand();
    }

    function recalcGrand() {
        let sub = 0;
        $('#items-body tr').each(function () { sub += parseFloat($(this).find('.total-h').val()) || 0; });
        const dMode   = $('#discount_mode').val();
        const dVal    = parseFloat($('#discount_value').val()) || 0;
        const discAmt = dMode === 'percentage' ? sub * dVal / 100 : dVal;
        const afterDisc = sub - discAmt;
        const isPpn = $('#ppn_mode').val() === 'ppn';
        const ppn   = isPpn ? afterDisc * ppnRate / 100 : 0;

        // Biaya lain
        let additionalTotal = 0;
        $('#additional-costs-body tr').each(function () {
            additionalTotal += parseFloat($(this).find('.cost-amount').val()) || 0;
        });

        const grand = afterDisc + ppn + additionalTotal;
        $('#summary-subtotal').text(fmtRp(sub));
        if (discAmt > 0) {
            $('#discount-label').text(dMode === 'percentage' ? '(' + dVal + '%)' : '');
            $('#summary-discount').text('- ' + fmtRp(discAmt));
            $('#summary-after-disc').text(fmtRp(afterDisc));
            $('#row-discount').show(); $('#row-after-disc').show();
        } else {
            $('#row-discount, #row-after-disc').hide();
        }
        if (isPpn) {
            $('#ppn-rate-label').text('(' + ppnRate + '%)');
            $('#summary-ppn').text(fmtRp(ppn));
            $('#ppn-row').show();
        } else { $('#ppn-row').hide(); }

        if (additionalTotal > 0) {
            $('#summary-additional-costs').text(fmtRp(additionalTotal));
            $('#row-additional-costs').show();
        } else {
            $('#row-additional-costs').hide();
        }

        $('#grand-total').text(fmtRp(grand));
    }

    $('#ppn_mode').on('change', recalcGrand);

    // ── Biaya Lain ──────────────────────────────────────────────────
    let costIdx = 0;
    const existingAdditionalCosts = @json($existingAdditionalCostsJs);

    function updateCostPlaceholder() {
        if ($('#additional-costs-body tr').length === 0) {
            $('#no-cost-placeholder').show();
        } else {
            $('#no-cost-placeholder').hide();
        }
    }

    function addCostRow(desc, amount) {
        const ci = costIdx++;
        const tr = $('<tr>' +
            '<td style="padding:4px 6px">' +
                '<input type="text" name="additional_costs[' + ci + '][description]" class="form-control input-sm cost-desc" placeholder="Keterangan..." value="' + (desc || '') + '" style="width:100%;text-transform:capitalize">' +
            '</td>' +
            '<td style="padding:4px 6px;white-space:nowrap">' +
                '<div class="input-group input-group-sm">' +
                    '<input type="number" name="additional_costs[' + ci + '][amount]" class="form-control cost-amount" value="' + (amount || 0) + '" min="0" step="any">' +
                    '<span class="input-group-btn">' +
                        '<button type="button" class="btn btn-danger btn-sm rm-cost"><i class="fa fa-times"></i></button>' +
                    '</span>' +
                '</div>' +
            '</td>' +
        '</tr>');
        tr.find('.cost-amount').on('input', recalcGrand);
        tr.find('.rm-cost').on('click', function () { tr.remove(); recalcGrand(); updateCostPlaceholder(); });
        $('#additional-costs-body').append(tr);
        updateCostPlaceholder();
        recalcGrand();
    }

    $('#btn-add-cost').on('click', function () { addCostRow('', 0); });

    // Load existing additional costs
    if (existingAdditionalCosts.length > 0) {
        existingAdditionalCosts.forEach(c => addCostRow(c.description, c.amount));
    }
    updateCostPlaceholder();

    // Pre-fill modal diskon
    const initMode = $('#discount_mode').val();
    const initVal  = parseFloat($('#discount_value').val()) || 0;
    $('#modal-discount-mode').val(initMode).trigger('change');
    if (initMode === 'nominal') $('#modal-discount-nominal').val(initVal);
    else $('#modal-discount-pct').val(initVal);

    $('#btn-discount').on('click', function () { $('#modal-discount').modal('show'); });
    $('#modal-discount-mode').on('change', function () {
        if ($(this).val() === 'nominal') { $('#modal-disc-nom-group').show(); $('#modal-disc-pct-group').hide(); }
        else { $('#modal-disc-nom-group').hide(); $('#modal-disc-pct-group').show(); }
    });
    $('#btn-apply-discount').on('click', function () {
        const mode = $('#modal-discount-mode').val();
        const val  = mode === 'nominal' ? parseFloat($('#modal-discount-nominal').val()) || 0 : parseFloat($('#modal-discount-pct').val()) || 0;
        $('#discount_mode').val(mode); $('#discount_value').val(val);
        $('#modal-discount').modal('hide'); recalcGrand();
    });

    // Recalc semua baris saat kurs header berubah
    $('#exchange_rate').on('input', function () {
        $('#items-body tr').each(function () { calcRow($(this)); });
    });
    $('#currency').on('change', function () {
        const idr = $(this).val() === 'IDR';
        $('#kurs-field').toggle(!idr);
        if (idr) {
            $('#exchange_rate').val(1);
            $('#items-body tr').each(function () { calcRow($(this)); });
        }
    });
    $('#currency').trigger('change');

    function convOpts(selectedId) {
        let o = '<option value="">IDR langsung</option>';
        converters.forEach(c => {
            const sel = (selectedId && c.id == selectedId) ? ' selected' : '';
            o += '<option value="' + c.id + '" data-kurs="' + c.kurs + '" data-code="' + c.code + '"' + sel + '>' + c.label + '</option>';
        });
        return o;
    }

    function uomOptsHtml(selectedId) {
        return uomOpts.map(u => {
            const sel = (selectedId && u.id == selectedId) ? ' selected' : '';
            return '<option value="' + u.id + '"' + sel + '>' + u.text + '</option>';
        }).join('');
    }

    function addRow(p) {
        p = p || {};
        const i  = rowIdx++;
        const itemType = p.item_type || 'OTHER';
        const tr = $('<tr data-idx="' + i + '">' +
            '<td>' +
                '<input type="hidden" name="items[' + i + '][item_type]" class="type-h" value="' + itemType + '">' +
                '<select class="form-control type-sel" required>' +
                    '<option value="INGREDIENT"' + (itemType === 'INGREDIENT' ? ' selected' : '') + '>Bahan Baku</option>' +
                    '<option value="PACKAGING"' + (itemType === 'PACKAGING' ? ' selected' : '') + '>Kemasan</option>' +
                    '<option value="OTHER"' + (itemType === 'OTHER' ? ' selected' : '') + '>Lainnya</option>' +
                '</select>' +
            '</td>' +
            '<td>' +
                '<input type="hidden" name="items[' + i + '][purchase_request_item_id]" class="pr-id-h" value="' + (p.purchase_request_item_id || '') + '">' +
                '<input type="hidden" name="items[' + i + '][item_id]" class="id-h" value="' + (p.item_id || '') + '">' +
                '<input type="hidden" name="items[' + i + '][item_name]" class="name-h" value="' + (p.item_name || '') + '">' +
                '<select class="form-control item-sel" style="width:100%"></select>' +
            '</td>' +
            '<td><input type="number" name="items[' + i + '][quantity]" class="form-control qty-input" value="' + (p.quantity || 1) + '" min="0.0001" step="any" required></td>' +
            '<td><select name="items[' + i + '][uom_id]" class="form-control uom-sel" required><option value="">-</option>' + uomOptsHtml(p.uom_id) + '</select></td>' +
            '<td class="col-foreign"><input type="number" name="items[' + i + '][price_foreign]" class="form-control price-foreign" value="' + (p.price_foreign || '') + '" min="0" step="any" placeholder="-"></td>' +
            '<td class="col-idr"><input type="number" name="items[' + i + '][price_idr]" class="form-control price-idr" value="' + (p.price_idr || '') + '" min="0" step="any" placeholder="-"></td>' +
            '<td><input type="text" class="form-control idr-result" value="Rp0" readonly style="background:#f9f9f9;font-weight:bold;color:#27ae60"></td>' +
            '<td><input type="number" name="items[' + i + '][discount_percent]" class="form-control disc-input" value="' + (p.discount_percent || 0) + '" min="0" max="100" step="any"></td>' +
            '<td><input type="text" class="form-control total-disp" value="Rp0" readonly style="background:#f9f9f9;font-weight:bold;color:#2980b9"></td>' +
            '<input type="hidden" name="items[' + i + '][total_price]" class="total-h" value="0">' +
            '<td class="text-center"><button type="button" class="btn btn-danger btn-sm rm-row"><i class="fa fa-trash"></i></button></td>' +
        '</tr>');

        $('#items-body').append(tr);

        // Pre-fill item name jika ada
        if (p.item_name) {
            tr.find('.item-sel').append(new Option(p.item_name, p.item_name, true, true));
        }

        // Tipe change handler
        tr.find('.type-sel').on('change', function() {
            tr.find('.type-h').val($(this).val());
            tr.find('.item-sel').val(null).trigger('change');
            tr.find('.pr-id-h,.id-h,.name-h').val('');
            initItemSelect(tr);
        });

        initItemSelect(tr);

        tr.find('.uom-sel').select2({ placeholder: '-', allowClear: true });
        tr.find('.qty-input, .price-foreign, .price-idr, .disc-input').on('input', function () { calcRow(tr); });
        tr.find('.rm-row').on('click', function () { tr.remove(); recalcGrand(); });

        calcRow(tr);
    }

    function initItemSelect(tr) {
        const type = tr.find('.type-sel').val();
        const itemSel = tr.find('.item-sel');
        const masterUrl = "{{ route('procurement-orders.search-master-items') }}";

        if (itemSel.data('select2')) itemSel.select2('destroy');

        if (type === 'OTHER') {
            itemSel.select2({
                placeholder: 'Ketik nama barang...',
                allowClear: true, tags: true, minimumInputLength: 0
            }).on('select2:select select2:clear', function () {
                tr.find('.name-h').val($(this).val() || '');
                tr.find('.id-h').val('');
            });
        } else {
            itemSel.select2({
                placeholder: type === 'INGREDIENT' ? 'Cari Bahan Baku dari PR / Master...' : 'Cari Kemasan dari PR / Master...',
                allowClear: true, tags: false, minimumInputLength: 0,
                ajax: {
                    url: masterUrl, dataType: 'json', delay: 250,
                    data: params => ({ q: params.term || '', type: type }),
                    processResults: data => ({
                        results: data.results.map(i => ({ id: i.id, text: i.item_name, data: i }))
                    })
                },
                templateResult: item => {
                    if (!item.id) return item.text;
                    const d = item.data || {};
                    const typeMap = {
                        'INGREDIENT': { label: 'BB', color: '#1a73e8', bg: '#e8f0fe' },
                        'PACKAGING':  { label: 'Kemasan', color: '#2e7d32', bg: '#e8f5e9' },
                    };
                    const t = typeMap[d.item_type] || { label: '?', color: '#555', bg: '#f5f5f5' };
                    const badge = '<span style="background:' + t.bg + ';color:' + t.color + ';border:1px solid ' + t.color + ';border-radius:3px;padding:1px 5px;font-size:10px;font-weight:bold;margin-right:5px">' + t.label + '</span>';
                    if (d.source === 'PR') {
                        return $('<div>' + badge + '<span style="background:#fff8e1;color:#e65100;border:1px solid #e65100;border-radius:3px;padding:1px 5px;font-size:10px;font-weight:bold;margin-right:5px">PR</span><strong>' + item.text + '</strong><br><span style="color:inherit;opacity:.85;font-size:11px"><i class="fa fa-file-text-o"></i> ' + (d.pr_number || '-') + ' | ' + (d.qty || '-') + ' ' + (d.uom_symbol || '') + '</span></div>');
                    }
                    return $('<div>' + badge + '<strong>' + item.text + '</strong><br><span style="color:inherit;opacity:.75;font-size:11px"><i class="fa fa-database"></i> Master Data</span></div>');
                }
            }).on('select2:select', function (e) {
                const d = e.params.data.data;
                if (!d) return;
                if (d.source === 'PR') {
                    tr.find('.pr-id-h').val(d.pr_id);
                    tr.find('.type-h').val(d.item_type);
                    tr.find('.id-h').val(d.item_id || '');
                    tr.find('.name-h').val(d.item_name);
                    tr.find('.qty-input').val(d.qty);
                    if (d.uom_id) tr.find('.uom-sel').val(d.uom_id).trigger('change');
                } else {
                    tr.find('.pr-id-h').val('');
                    tr.find('.type-h').val(d.item_type);
                    tr.find('.id-h').val(d.item_id);
                    tr.find('.name-h').val(d.item_name);
                }
            }).on('select2:clear', function () {
                tr.find('.pr-id-h,.id-h,.name-h').val('');
            });
        }
    }

    $('#add-row').on('click', function () { addRow(); });

    if (existingItems.length > 0) {
        existingItems.forEach(item => addRow(item));
    } else {
        addRow();
    }

    recalcGrand();

    $('#po-form').on('submit', function (e) {
        e.preventDefault();
        $('#items-body tr').each(function () {
            const h = $(this).find('.name-h');
            if (!h.val()) h.val($(this).find('.item-sel').val() || '');
        });
        let valid = true;
        $('#items-body tr').each(function () {
            if (!$(this).find('.name-h').val()) {
                Swal.fire('Perhatian', 'Isi nama barang untuk semua baris.', 'warning');
                valid = false; return false;
            }
        });
        if (!valid) return;
        const btn = $(this).find('[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: $(this).attr('action'), type: 'POST', data: $(this).serialize(),
            success: res => { window.location.href = res.redirect || "{{ route('procurement-orders.index') }}"; },
            error: xhr => {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Perubahan');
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
