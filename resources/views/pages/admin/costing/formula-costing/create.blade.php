@extends('layouts.admin.app')

@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <div class="panel panel-primary">
            <div class="panel-heading clearfix">
                <h3 class="panel-title">{{ $editingCalculation ? 'Edit HPP' : 'Hitung HPP' }}</h3>
            </div>

            <div class="panel-body">
            <div style="display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
                <a class="btn btn-default btn-sm" href="{{ route('costing.hpp-calculations.index') }}">Kembali ke Perhitungan HPP</a>
            </div>
            <form method="POST" action="{{ $editingCalculation ? route('costing.hpp-calculations.update', $editingCalculation) : route('costing.hpp-calculations.store') }}" id="hpp-form">
                @csrf
                @if($editingCalculation)
                    @method('PUT')
                @endif
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    Harga bahan baku diambil dari <strong>Raw Harga</strong>. Harga yang disimpan pada kalkulasi menjadi snapshot dan tidak ikut berubah ketika harga master diperbarui.
                </div>
                <h4>Informasi Perhitungan</h4>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="formula_id">Nomor Formula <span class="text-danger">*</span></label>
                        @if($editingCalculation)
                            <input type="text" class="form-control" value="{{ $editingCalculation->formula_number }}{{ $selectedFormula && $selectedFormula->product_name ? ' - '.$selectedFormula->product_name : '' }}" readonly>
                            <input type="hidden" name="formula_id" value="{{ $editingCalculation->formula_id }}">
                        @else
                            <select name="formula_id" id="formula_id" class="form-control" required>
                                @if($selectedFormula)
                                    <option value="{{ $selectedFormula->id }}" selected>{{ $selectedFormula->formula_no }}{{ $selectedFormula->product_name ? ' - '.$selectedFormula->product_name : '' }}</option>
                                @endif
                            </select>
                        @endif
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="hpp_no_display">No HPP</label>
                        <input type="text" id="hpp_no_display" class="form-control" value="{{ $hppNo }}" readonly>
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="vat_toggle">PPN</label>
                        <div style="padding-top: 4px;">
                            <label class="switch-inline" style="cursor:pointer; margin:0;">
                                <input type="checkbox" id="vat_toggle" {{ $vatStatus === 'vat' ? 'checked' : '' }}> <span id="vat_toggle_label">{{ $vatStatus === 'vat' ? 'On' : 'Off' }}</span>
                            </label>
                        </div>
                        <input type="hidden" name="vat_status" id="vat_status_input" value="{{ $vatStatus === 'vat' ? 'vat' : 'non_vat' }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="vat_percentage">PPN (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="vat_percentage" id="vat_percentage" class="form-control" value="{{ $vatStatus === 'vat' ? $vatPercentage : 0 }}" {{ $vatStatus === 'vat' ? '' : 'readonly' }} required>
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="addition_input">Pertambahan</label>
                        <input type="text" name="addition_input" id="addition_input" class="form-control" value="{{ $defaultAdditionInput }}" placeholder="2 atau 200%" required>
                    </div>
                </div>

                <div class="table-responsive">
                    <h4>Komposisi Bahan</h4>
                    <table class="table table-bordered table-striped" id="hpp-items">
                        <thead>
                            <tr>
                                <th style="width:45px">No</th>
                                <th>Bahan Baku</th>
                                <th>Supplier</th>
                                <th style="width:150px">Persentase (%)</th>
                                <th style="width:170px">Harga/kg (Rp)</th>
                                <th style="width:120px">Harga/g (Rp)</th>
                                <th style="width:140px">Total Harga (Rp)</th>
                                <th style="width:45px"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr><td colspan="8"><button type="button" class="btn btn-default btn-sm" id="add-item"><i class="fa fa-plus"></i> Tambah Bahan</button></td></tr>
                        </tfoot>
                    </table>
                </div>

                <div class="row">
                    <div class="col-sm-6 col-sm-offset-6">
                        <table class="table table-bordered">
                            <tr><th>Total Biaya Bahan</th><td class="text-right" id="total-materials">Rp 0</td></tr>
                            <tr><th>Total PPN</th><td class="text-right" id="total-vat">Rp 0</td></tr>
                            <tr><th>Nilai Pertambahan</th><td class="text-right" id="total-addition">Rp 0</td></tr>
                            <tr class="info"><th>HPP per gram</th><th class="text-right" id="final-price">Rp 0</th></tr>
                        </table>
                    </div>
                </div>
                <h4>Price per MOQ</h4>
                @if(empty($quotationMoqs))
                    <div class="alert alert-warning">
                        Belum ada parameter biaya dengan MOQ. Tambahkan di menu Parameter Biaya (isi MOQ / Basis Quantity).
                    </div>
                @endif
                <div style="display:flex; align-items:center; flex-wrap:wrap; gap:12px 32px; margin-bottom:15px;">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <strong>VAT</strong>
                        <label class="radio-inline" style="margin:0;"><input type="radio" name="quotation_vat_status" value="vat" {{ $quotationVatStatus === 'vat' ? 'checked' : '' }}> VAT ({{ $quotationVatPercentage }}%)</label>
                        <label class="radio-inline" style="margin:0;"><input type="radio" name="quotation_vat_status" value="non_vat" {{ $quotationVatStatus === 'non_vat' ? 'checked' : '' }}> Non-VAT</label>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <label for="quotation_loss_value" style="margin:0; font-weight:700;">Nilai Loss</label>
                        <input type="number" step="any" min="0.0001" name="quotation_loss_value" id="quotation_loss_value" class="form-control input-sm text-right" style="width:90px;" value="{{ old('quotation_loss_value', $quotationLossValue) }}" required title="Jumlah Netto = HPP per gram x (netto / Nilai Loss). Default 0,9">
                    </div>
                </div>

                <style>
                    #quotation-rows, #quotation-extras { font-size: 12px; margin-bottom: 0; }
                    #quotation-rows { min-width: 1000px; }
                    #quotation-extras { min-width: 480px; }
                    #quotation-rows > thead > tr > th,
                    #quotation-rows > tbody > tr > td,
                    #quotation-rows > tfoot > tr > td,
                    #quotation-extras > thead > tr > th,
                    #quotation-extras > tbody > tr > td,
                    #quotation-extras > tfoot > tr > td { padding: 5px 6px; vertical-align: middle; }
                    #quotation-rows > thead > tr > th,
                    #quotation-extras > thead > tr > th { background: #f5f7fa; text-align: center; font-weight: 600; white-space: normal; line-height: 1.3; }
                    #quotation-rows > tbody > tr > td { white-space: nowrap; }
                    #quotation-rows td.text-right,
                    #quotation-extras td.text-right { text-align: right; font-variant-numeric: tabular-nums; }
                    #quotation-rows td.text-center,
                    #quotation-extras td.text-center { text-align: center; }
                    #quotation-rows .quotation-no { width: 40px; }
                    #quotation-rows .quotation-moq { width: 90px; }
                    #quotation-rows .quotation-netto { width: 90px; }
                    #quotation-rows input.form-control,
                    #quotation-rows select.form-control,
                    #quotation-extras input.form-control { min-width: 70px; height: 28px; padding: 2px 6px; }
                    #quotation-rows .quotation-harga,
                    #quotation-rows .quotation-offer,
                    #quotation-rows .quotation-offer-vat { font-weight: 600; }
                </style>

                <div class="form-inline" style="margin-bottom: 6px;">
                    <label style="font-weight: 600; margin-right: 10px;">
                        <input type="checkbox" id="extras-toggle" style="margin-right: 4px;"> Biaya Tambahan
                    </label>
                </div>
                <div id="extras-wrapper" style="display: none;">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="quotation-extras">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th style="width: 130px;">Price</th>
                                    <th style="width: 110px;">Netto (mL)</th>
                                    <th style="width: 90px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4">
                                        <button type="button" class="btn btn-default btn-sm" id="add-extra-row"><i class="fa fa-plus"></i> Tambah Baris</button>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <h5><strong>Price per MOQ</strong></h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="quotation-rows">
                        <thead></thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <td colspan="9">
                                    <button type="button" class="btn btn-default btn-sm" id="add-quotation-row" {{ empty($quotationMoqs) ? 'disabled' : '' }}><i class="fa fa-plus"></i> Tambah Netto</button>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($editingCalculation)
                    <button type="button" class="btn btn-primary" id="btn-open-revision"><i class="fa fa-save"></i> Simpan Perubahan</button>
                @else
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Draft HPP</button>
                @endif
            </form>
            </div>
        </div>
    </div>
</div>

@if($editingCalculation)
<div class="modal fade" id="revision-modal" tabindex="-1" role="dialog" aria-labelledby="revision-modal-title">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="revision-modal-title">Simpan sebagai Revisi Baru</h4>
            </div>
            <div class="modal-body">
                <p class="text-muted">Perubahan disimpan sebagai formulasi trial baru dan HPP baru. HPP dan formulasi sebelumnya ({{ $editingCalculation->formula_number }}) tidak berubah.</p>
                <div class="form-group">
                    <label for="revision_customer_id">Customer <span class="text-danger">*</span></label>
                    <select id="revision_customer_id" class="form-control" style="width:100%;">
                        @if(!empty($revisionDefaults['customer_id']))
                            <option value="{{ $revisionDefaults['customer_id'] }}" selected>{{ $revisionDefaults['customer_text'] }}</option>
                        @endif
                    </select>
                </div>
                <div class="form-group">
                    <label for="revision_product_name">Nama Produk <span class="text-danger">*</span></label>
                    <input type="text" id="revision_product_name" class="form-control" maxlength="255" value="{{ $revisionDefaults['product_name'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label for="revision_formulator">Formulator</label>
                    <input type="text" id="revision_formulator" class="form-control" value="{{ $revisionDefaults['formulator'] ?? '' }}" readonly>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btn-update-revision" data-url="{{ route('costing.hpp-calculations.update', $editingCalculation) }}"><i class="fa fa-save"></i> Update</button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
$(function () {
    const materials = @json($materials);
    const canOverride = @json($canOverridePrice);
    const formulaItemsUrl = @json(route('costing.formula-items', ['formula' => '__FORMULA__']));
    const formulaSearchUrl = @json(route('costing.formula-search'));
    const initialItems = @json($initialItems);
    // Create & edit: komposisi mengikuti formulasi dan tidak bisa diubah (bahan baku & persentase terkunci).
    const lockComposition = true;
    // Total HPP: tanpa pembulatan ke atas, maksimal 2 digit di belakang koma (",00" tidak ditampilkan).
    const round2 = value => Math.round(((value || 0) + Number.EPSILON) * 100) / 100;
    const currency = value => 'Rp ' + new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(round2(value));
    const safeNumber = value => Number.parseFloat(value) || 0;
    const round4 = value => Math.round((value + Number.EPSILON) * 10000) / 10000;
    let rowSequence = 0;
    let hppPerGram = 0;
    let quotationSequence = 0;
    const quotationMoqs = @json($quotationMoqs);
    const quotationCostNames = @json($quotationCostNames);
    const quotationCosts = @json($quotationCosts);
    const initialQuotationRows = @json($initialQuotationRows);
    const quotationLossValue = () => safeNumber($('#quotation_loss_value').val()) || {{ \App\Services\HppQuotationCalculator::NETTO_DIVISOR }};
    const quotationPricedStages = @json(\App\Services\HppQuotationCalculator::PRICED_STAGES);
    const quotationVatRate = @json($quotationVatPercentage);
    let quotationExtras = @json($initialQuotationExtras);

    function parsePriceInput(value) {
        const input = String(value).replace(/[^\d.,]/g, '');
        const commaIndex = input.lastIndexOf(',');
        let integerPart;
        let decimalPart = '';
        let hasDecimal = commaIndex >= 0;

        if (hasDecimal) {
            integerPart = input.slice(0, commaIndex).replace(/\D/g, '');
            decimalPart = input.slice(commaIndex + 1).replace(/\D/g, '').slice(0, 3);
        } else {
            const dotIndex = input.lastIndexOf('.');
            const trailingDigits = dotIndex >= 0 ? input.length - dotIndex - 1 : 0;
            const dotIsDecimal = input.indexOf('.') === dotIndex && trailingDigits > 0 && trailingDigits < 3;
            integerPart = (dotIsDecimal ? input.slice(0, dotIndex) : input).replace(/\D/g, '');
            if (dotIsDecimal) {
                hasDecimal = true;
                decimalPart = input.slice(dotIndex + 1).replace(/\D/g, '').slice(0, 3);
            }
        }

        // Harga tanpa desimal: digit di belakang koma dibulatkan ke atas.
        const rounded = Math.ceil(Number((integerPart || '0') + '.' + (decimalPart || '0')) - 1e-9);
        const wholeValue = String(Math.max(0, rounded));
        const displayInteger = wholeValue.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return {
            display: displayInteger,
            value: wholeValue
        };
    }

    function formatPriceInput(value) {
        const rounded = Math.ceil(Number(value || 0) - 1e-9);
        return String(rounded).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function materialOptions(selectedId, missingName) {
        const placeholder = missingName
            ? `<option value="" selected>${$('<div>').text(missingName + ' (belum terdaftar sebagai bahan teknis)').html()}</option>`
            : '<option value="">Pilih bahan baku</option>';
        return placeholder + materials.map(material =>
            `<option value="${material.id}" ${String(material.id) === String(selectedId || '') ? 'selected' : ''}>${$('<div>').text(material.name).html()}</option>`
        ).join('');
    }

    function addRow(item = {}) {
        const index = rowSequence++;
        const row = $(`
            <tr>
                <td class="row-number"></td>
                <td>
                    <input type="hidden" name="items[${index}][existing_item_id]" value="${item.existing_item_id ?? ''}">
                    <input type="hidden" name="items[${index}][formula_detail_id]" value="${item.formula_detail_id ?? ''}">
                    <input type="hidden" name="items[${index}][master_id]" value="${item.master_id ?? ''}">
                    ${lockComposition ? `<input type="hidden" class="material-hidden" name="items[${index}][raw_material_id]" value="">` : ''}
                    <select class="form-control material-select" ${lockComposition ? '' : `name="items[${index}][raw_material_id]"`} ${item.formula_detail_id || item.existing_item_id || lockComposition ? '' : 'required'}>${materialOptions(item.raw_material_id, (item.formula_detail_id || item.existing_item_id) && !item.raw_material_id ? item.name : null)}</select>
                </td>
                <td class="supplier-name">-</td>
                <td><input class="form-control percentage-input" type="number" name="items[${index}][percentage]" min="0" max="100" step="0.0001" value="${item.percentage ?? 0}" required ${lockComposition ? 'readonly' : ''}></td>
                <td>
                    <input class="form-control price-input" type="text" inputmode="decimal" autocomplete="off" ${canOverride ? '' : 'readonly'}>
                    <input type="hidden" class="price-value-input" name="items[${index}][price_per_kg]">
                </td>
                <td class="price-per-gram text-right"></td>
                <td class="line-total text-right"></td>
                <td>${lockComposition ? '' : '<button type="button" class="btn btn-danger btn-xs remove-row" aria-label="Hapus baris"><i class="fa fa-times"></i></button>'}</td>
            </tr>`);

        $('#hpp-items tbody').append(row);
        row.find('.material-select').select2({ width: '100%' });
        if (item.raw_material_id) {
            row.find('.material-select').val(item.raw_material_id);
        } else if (item.master_id) {
            const match = materials.find(material => Number(material.master_id) === Number(item.master_id));
            if (match) row.find('.material-select').val(String(match.id));
        }
        if (item.keep_snapshot_price) {
            row.find('.price-input').val(formatPriceInput(item.price_per_kg ?? 0));
            row.find('.price-value-input').val(item.price_per_kg ?? 0);
        }
        if (lockComposition) {
            row.find('.material-hidden').val(row.find('.material-select').val() || '');
            row.find('.material-select').prop('disabled', true);
        }
        row.data('formula-item', item);
        updateRow(row, !item.keep_snapshot_price);
        renumber();
    }

    function updateRow(row, resetPrice = false) {
        const material = materials.find(item => String(item.id) === String(row.find('.material-select').val()));
        const formulaItem = row.data('formula-item') || {};

        const keepSnapshotPrice = formulaItem.keep_snapshot_price
            && (material ? String(material.id) === String(formulaItem.raw_material_id) : !formulaItem.raw_material_id);
        if (resetPrice || (!canOverride && !keepSnapshotPrice)) {
            const masterPrice = material?.price_per_kg ?? formulaItem.price_per_kg ?? 0;
            row.find('.price-input').val(formatPriceInput(masterPrice));
            row.find('.price-value-input').val(masterPrice);
        }
        const price = canOverride
            ? safeNumber(row.find('.price-value-input').val())
            : (keepSnapshotPrice
                ? safeNumber(row.find('.price-value-input').val())
                : Number(material?.price_per_kg ?? formulaItem.price_per_kg ?? 0));
        row.find('.supplier-name').text(material?.supplier || formulaItem.supplier || '-');
        const pricePerGram = Math.ceil(price / 1000);
        const lineTotal = round2((safeNumber(row.find('.percentage-input').val()) / 100) * pricePerGram);
        row.find('.price-per-gram').text('Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(pricePerGram));
        row.find('.line-total').text(currency(lineTotal));
        recalculate();
    }

    function renumber() {
        $('#hpp-items tbody tr').each((index, row) => $(row).find('.row-number').text(index + 1));
    }

    function recalculate() {
        let materialsCost = 0;
        $('#hpp-items tbody tr').each((_, row) => {
            const current = $(row);
            const material = materials.find(item => String(item.id) === String(current.find('.material-select').val()));
            const formulaItem = current.data('formula-item') || {};
            const keepSnapshotPrice = formulaItem.keep_snapshot_price
                && (material ? String(material.id) === String(formulaItem.raw_material_id) : !formulaItem.raw_material_id);
            const price = canOverride || keepSnapshotPrice
                ? safeNumber(current.find('.price-value-input').val())
                : safeNumber(material?.price_per_kg ?? formulaItem.price_per_kg);
            materialsCost += round2((safeNumber(current.find('.percentage-input').val()) / 100) * Math.ceil(price / 1000));
        });
        materialsCost = round2(materialsCost);


        const isVat = $('#vat_status_input').val() === 'vat';
        const vatAmount = isVat ? round2(materialsCost * (safeNumber($('#vat_percentage').val()) / 100)) : 0;
        const base = materialsCost + vatAmount;
        const addition = $('#addition_input').val().trim().replace(',', '.');
        let additionAmount = 0;
        const factorMatch = addition.match(/^(?:x\s*)?(\d+(?:\.\d+)?)\s*(%)?$/i);
        if (factorMatch) {
            const factor = Number(factorMatch[1]) / (factorMatch[2] ? 100 : 1);
            additionAmount = round2(base * (factor - 1));
        }

        $('#total-materials').text(currency(materialsCost));
        $('#total-vat').text(currency(vatAmount));
        $('#total-addition').text(currency(additionAmount));
        hppPerGram = round2(base + additionAmount);
        $('#final-price').text(currency(hppPerGram));
        recalcQuotation();
    }

    function quotationVatEnabled() {
        return $('input[name="quotation_vat_status"]:checked').val() === 'vat';
    }

    function quotationCeil(value) {
        return Math.ceil(value - 1e-9);
    }

    function escapeHtml(value) {
        return $('<div>').text(value ?? '').html().replace(/"/g, '&quot;');
    }

    function quotationCostValue(moq, name) {
        const cost = quotationCosts.find(item => Math.abs(item.moq - moq) < 0.0001 && item.name === name);
        return cost ? quotationCeil(cost.value) : null;
    }

    function quotationPricedCosts(moq) {
        return quotationCosts
            .filter(item => Math.abs(item.moq - moq) < 0.0001 && quotationPricedStages.includes(item.stage))
            .reduce((sum, item) => sum + quotationCeil(item.value), 0);
    }

    function readQuotationRows() {
        return $('#quotation-rows tbody tr').map((_, tr) => ({
            moq: Number($(tr).find('.quotation-moq').val()),
            netto: $(tr).find('.quotation-netto').val(),
            keterangan: $(tr).find('.quotation-keterangan').val()
        })).get();
    }

    function renderQuotationTable(rows) {
        const vat = quotationVatEnabled();
        const head = `<tr>
            <th>No</th>
            <th>MOQ (pcs)</th>
            <th>Netto (mL)</th>
            <th>Harga/gr</th>
            <th>Jumlah Netto</th>
            ${quotationCostNames.map(name => `<th>${escapeHtml(name)}</th>`).join('')}
            <th>Harga</th>
            ${activeExtras().map(name => `<th>${escapeHtml(name)}</th>`).join('')}
            <th>Total Price</th>
            <th>Offer Price</th>
            ${vat ? '<th>VAT</th><th>Inc VAT</th>' : ''}
            <th>Keterangan</th>
            <th></th>
        </tr>`;
        $('#quotation-rows thead').html(head);
        $('#quotation-rows tfoot td').attr('colspan', 10 + quotationCostNames.length + activeExtras().length + (vat ? 2 : 0));

        const tbody = $('#quotation-rows tbody').empty();
        rows.forEach((row, index) => {
            const moqOptions = quotationMoqs.map(moq =>
                `<option value="${moq}" ${Math.abs(Number(row.moq) - moq) < 0.0001 ? 'selected' : ''}>${moq}</option>`
            ).join('');
            const costCells = quotationCostNames.map(name => `<td class="text-right" data-cost="${escapeHtml(name)}"></td>`).join('');
            const extraCells = activeExtras().map((_, extraIndex) =>`<td class="text-right" data-extra="${extraIndex}"></td>`).join('');
            const vatCells = vat ? '<td class="text-right quotation-vat"></td><td class="text-right quotation-offer-vat"></td>' : '';
            tbody.append(`
                <tr>
                    <td class="text-center quotation-no"></td>
                    <td class="text-center"><select class="form-control input-sm quotation-moq" name="quotation_rows[${index}][moq]" required>${moqOptions}</select></td>
                    <td class="text-center"><input type="number" min="0" step="any" class="form-control input-sm quotation-netto text-right" name="quotation_rows[${index}][netto_ml]" value="${row.netto ?? ''}" required></td>
                    <td class="text-right quotation-hpp"></td>
                    <td class="text-right quotation-jumlah"></td>
                    ${costCells}
                    <td class="text-right quotation-harga"></td>
                    ${extraCells}
                    <td class="text-right quotation-total"></td>
                    <td class="text-right quotation-offer"></td>
                    ${vatCells}
                    <td><input type="text" maxlength="500" class="form-control input-sm quotation-keterangan" style="min-width:220px;" name="quotation_rows[${index}][keterangan]" value="${escapeHtml(row.keterangan ?? '')}"></td>
                    <td class="text-center"><button type="button" class="btn btn-danger btn-xs remove-quotation" title="Hapus"><i class="fa fa-times"></i></button></td>
                </tr>`);
        });
        recalcQuotation();
    }

    function extrasEnabled() {
        return $('#extras-toggle').is(':checked');
    }

    // Kolom tambahan: satu kolom per nama unik, walaupun netto-nya berbeda.
    function activeExtras() {
        if (!extrasEnabled()) return [];
        return [...new Set(quotationExtras.map(extra => extra.name).filter(Boolean))];
    }

    // Nilai tambahan untuk satu nama pada netto tertentu.
    function extraFor(name, netto) {
        return quotationExtras.find(extra => extra.name === name && extra.netto_ml !== null && Math.abs(extra.netto_ml - netto) < 0.0001);
    }

    // Baca isi baris tabel biaya tambahan ke state.
    function syncExtrasFromInputs() {
        if (!extrasEnabled()) return;
        quotationExtras = $('#quotation-extras tbody tr').map((_, tr) => {
            const netto = $(tr).find('.extra-netto').val();
            return {
                name: $(tr).find('.extra-name').val().trim(),
                price: safeNumber($(tr).find('.extra-price').val()),
                netto_ml: netto === '' ? null : Number(netto)
            };
        }).get();
        assignExtraNames();
    }

    // Hanya baris yang valid yang dikirim ke server (name dan index berurutan).
    function assignExtraNames() {
        let k = 0;
        $('#quotation-extras tbody tr').each((_, tr) => {
            const extra = quotationExtras[$(tr).index()];
            const valid = extra && extra.name && extra.netto_ml !== null;
            const $inputs = $(tr).find('.extra-name, .extra-price, .extra-netto');
            if (valid) {
                $(tr).find('.extra-name').attr('name', `quotation_extra_costs[${k}][name]`);
                $(tr).find('.extra-price').attr('name', `quotation_extra_costs[${k}][price]`);
                $(tr).find('.extra-netto').attr('name', `quotation_extra_costs[${k}][netto_ml]`);
                k++;
            } else {
                $inputs.removeAttr('name');
            }
        });
    }

    function renderQuotationExtras() {
        const tbody = $('#quotation-extras tbody').empty();
        $('#add-extra-row').prop('disabled', !extrasEnabled());
        if (!extrasEnabled()) return;
        quotationExtras.forEach((extra, index) => {
            tbody.append(`
                <tr>
                    <td><input type="text" class="form-control input-sm extra-name" maxlength="100" placeholder="Contoh: Kemasan" value="${escapeHtml(extra.name)}"></td>
                    <td><input type="number" min="0" step="any" class="form-control input-sm text-right extra-price" value="${extra.price ?? ''}"></td>
                    <td><input type="number" min="0" step="any" class="form-control input-sm text-right extra-netto" placeholder="10" value="${extra.netto_ml ?? ''}"></td>
                    <td class="text-center"><button type="button" class="btn btn-danger btn-xs remove-extra" data-index="${index}" title="Hapus"><i class="fa fa-times"></i></button></td>
                </tr>`);
        });
        assignExtraNames();
    }

    function recalcQuotation() {
        const vat = quotationVatEnabled();
        const rate = Number(quotationVatRate);
        $('#quotation-rows tbody tr').each((i, tr) => {
            const current = $(tr);
            const moq = Number(current.find('.quotation-moq').val());
            const netto = safeNumber(current.find('.quotation-netto').val());
            const jumlahNetto = quotationCeil(hppPerGram * (netto / quotationLossValue()));
            const harga = quotationCeil(jumlahNetto + quotationPricedCosts(moq));

            current.find('.quotation-no').text(i + 1);
            current.find('.quotation-hpp').text(formatQuotationNumber(hppPerGram));
            current.find('.quotation-jumlah').text(formatQuotationNumber(jumlahNetto));
            current.find('td[data-cost]').each((_, td) => {
                const value = quotationCostValue(moq, $(td).attr('data-cost'));
                $(td).text(value === null ? '-' : formatQuotationNumber(value));
            });
            current.find('.quotation-harga').text(formatQuotationNumber(harga));

            let extraTotal = 0;
            activeExtras().forEach((name, extraIndex) => {
                const extra = extraFor(name, netto);
                const price = extra ? quotationCeil(Number(extra.price)) : 0;
                extraTotal += price;
                current.find(`td[data-extra="${extraIndex}"]`).text(extra ? formatQuotationNumber(price) : '-');
            });

            const total = harga + extraTotal;
            const offer = Math.ceil((total - 1e-9) / 100) * 100;
            current.find('.quotation-total').text(formatQuotationNumber(total));
            current.find('.quotation-offer').text(formatQuotationNumber(offer));
            if (vat) {
                const vatAmount = quotationCeil(offer * (rate / 100));
                current.find('.quotation-vat').text(formatQuotationNumber(vatAmount));
                current.find('.quotation-offer-vat').text(formatQuotationNumber(offer + vatAmount));
            }
        });
    }

    function formatQuotationNumber(value) {
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(quotationCeil(Number(value) || 0));
    }

    $('#add-quotation-row').on('click', () => {
        const rows = readQuotationRows();
        rows.push({ moq: quotationMoqs[0] ?? 0, netto: '', keterangan: 'bulk, filling, pack, labeling, inject BN ED, shrink, master box' });
        renderQuotationTable(rows);
    });
    $('#quotation-rows').on('click', '.remove-quotation', function () {
        $(this).closest('tr').remove();
        recalcQuotation();
    });
    $('#quotation-rows').on('input change', 'select, input', recalcQuotation);
    $('input[name="quotation_vat_status"]').on('change', () => renderQuotationTable(readQuotationRows()));
    $('#quotation_loss_value').on('input change', recalcQuotation);

    $('#add-extra-row').on('click', () => {
        syncExtrasFromInputs();
        quotationExtras.push({ name: '', price: 0, netto_ml: null });
        renderQuotationExtras();
        renderQuotationTable(readQuotationRows());
        $('#quotation-extras tbody tr:last .extra-name').trigger('focus');
    });
    $('#quotation-extras').on('input change', 'input', () => {
        syncExtrasFromInputs();
        renderQuotationTable(readQuotationRows());
    });
    $('#quotation-extras').on('click', '.remove-extra', function () {
        syncExtrasFromInputs();
        quotationExtras.splice(Number($(this).data('index')), 1);
        renderQuotationExtras();
        renderQuotationTable(readQuotationRows());
    });
    $('#extras-toggle').on('change', function () {
        $('#extras-wrapper').toggle(extrasEnabled());
        renderQuotationExtras();
        renderQuotationTable(readQuotationRows());
    });

    $('#extras-toggle').prop('checked', quotationExtras.length > 0);
    $('#extras-wrapper').toggle(extrasEnabled());
    renderQuotationExtras();
    renderQuotationTable(initialQuotationRows.map(row => ({ moq: row.moq, netto: row.netto_ml, keterangan: row.keterangan })));

    if (lockComposition) { $('#add-item').closest('tr').hide(); }
    $('#add-item').on('click', () => addRow());
    $('#hpp-items').on('change', '.material-select', function () {
        updateRow($(this).closest('tr'), true);
    });
    $('#hpp-items').on('input', '.price-input', function () {
        const parsed = parsePriceInput(this.value);
        this.value = parsed.display;
        $(this).siblings('.price-value-input').val(parsed.value);
        updateRow($(this).closest('tr'));
    });
    $('#hpp-items').on('input change', '.percentage-input', function () {
        updateRow($(this).closest('tr'));
    });
    $('#hpp-items').on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
        renumber();
        recalculate();
    });
    // Toggle PPN: On = form aktif dengan 11 (atau nilai terakhir); Off = nonaktif dengan 0.
    function applyVatToggle() {
        const on = $('#vat_toggle').is(':checked');
        $('#vat_status_input').val(on ? 'vat' : 'non_vat');
        $('#vat_toggle_label').text(on ? 'On' : 'Off');
        const $vat = $('#vat_percentage');
        if (on) {
            $vat.prop('readonly', false);
            if (!safeNumber($vat.val())) $vat.val(11);
        } else {
            $vat.prop('readonly', true).val(0);
        }
        recalculate();
    }
    $('#vat_toggle').on('change', applyVatToggle);
    $('#vat_percentage, #addition_input').on('input change', recalculate);
    $('#hpp-form').on('submit', function (e) {
        $('#hpp-items .price-input').trigger('input');
        @if($editingCalculation)
        e.preventDefault();
        $('#btn-open-revision').trigger('click');
        @endif
    });
    @if($editingCalculation)
    // Edit = simpan sebagai revisi baru: isi data formulasi di modal, lalu kirim lewat AJAX.
    $('#revision_customer_id').select2({
        width: '100%',
        dropdownParent: $('#revision-modal'),
        placeholder: 'Cari customer',
        ajax: {
            url: @json(route('costing.customer-search')),
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term || '', page: params.page || 1 }),
            processResults: data => data,
            cache: true
        }
    });

    // Tanda komposisi (baris, bahan, persentase) untuk mendeteksi ada tidaknya perubahan bahan.
    let compositionBaseline = null;
    function compositionSignature() {
        return $('#hpp-items tbody tr').map(function () {
            const $row = $(this);
            return [
                $row.find('input[name$="[existing_item_id]"]').val() || 'new',
                $row.find('.material-select').val() || '',
                Number($row.find('.percentage-input').val() || 0).toFixed(4)
            ].join(':');
        }).get().join('|');
    }

    $('#btn-open-revision').on('click', function () {
        const form = document.getElementById('hpp-form');
        if (!form.reportValidity()) return;
        $('#hpp-items .price-input').trigger('input');

        // Tanpa perubahan bahan/persentase/baris: langsung simpan, tidak perlu data tambahan.
        if (compositionBaseline !== null && compositionSignature() === compositionBaseline) {
            submitHpp(this, null);
            return;
        }
        $('#revision-modal').modal('show');
    });

    $('#btn-update-revision').on('click', function () {
        const customerId = $('#revision_customer_id').val();
        const productName = $('#revision_product_name').val().trim();
        if (!customerId || !productName) {
            Swal.fire('Data belum lengkap', 'Customer dan Nama Produk wajib diisi.', 'warning');
            return;
        }
        submitHpp(this, { customer_id: customerId, product_name: productName });
    });

    function submitHpp(btn, extra) {
        const original = btn.innerHTML;
        const body = new FormData(document.getElementById('hpp-form'));
        if (extra) {
            body.append('customer_id', extra.customer_id);
            body.append('product_name', extra.product_name);
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

        fetch(document.getElementById('btn-update-revision').dataset.url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: body
        })
        .then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                if (!response.ok) {
                    const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
                    throw new Error(firstError || data.message || 'HTTP ' + response.status);
                }
                return data;
            });
        })
        .then(function (data) {
            $('#revision-modal').modal('hide');
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 })
                .then(function () { window.location.href = data.redirect_url; });
        })
        .catch(function (error) {
            Swal.fire('Gagal!', error.message || 'Terjadi kesalahan. Coba lagi.', 'error');
        })
        .finally(function () {
            btn.disabled = false;
            btn.innerHTML = original;
        });
    }
    @endif
    @if(!$editingCalculation)
    $('#formula_id').select2({
        width: '100%',
        placeholder: 'Cari nomor formulasi atau gulir untuk memuat berikutnya',
        minimumInputLength: 0,
        ajax: {
            url: formulaSearchUrl,
            dataType: 'json',
            delay: 250,
            data: params => ({
                q: params.term || '',
                page: params.page || 1
            }),
            processResults: data => data,
            cache: true
        }
    }).on('change', function () {
        const id = $(this).val();
        if (!id) return;
        $.get(formulaItemsUrl.replace('__FORMULA__', id)).done(response => {
            $('#hpp-items tbody').empty();
            response.items.forEach(item => addRow(item));
            if (!response.items.length && !lockComposition) addRow();
        }).fail(xhr => {
            const message = xhr.responseJSON?.message || 'Komposisi formula gagal dimuat.';
            Swal.fire('Gagal!', `${message} (HTTP ${xhr.status})`, 'error');
        });
    });

    @if($selectedFormula)
        $('#formula_id').trigger('change');
    @else
        // Komposisi terkunci: baris diisi otomatis setelah formulasi dipilih.
    @endif
    @else
        initialItems.forEach(item => addRow(item));
        compositionBaseline = compositionSignature();
    @endif
});
</script>
@endpush