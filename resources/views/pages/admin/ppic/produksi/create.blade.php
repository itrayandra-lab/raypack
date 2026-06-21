@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <form id="form-produksi" method="POST" action="{{ route('ppic.produksi.store') }}">
                    @csrf

                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Pilih PO <span class="text-danger">*</span></label>
                                <select id="po_select" class="form-control" required>
                                    <option value="">-- Pilih PO --</option>
                                </select>
                            </div>
                            <div id="check-status" style="display:none;">
                                <div class="alert" id="check-status-alert" style="padding:10px 15px;margin-bottom:10px;"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Qty Produksi <span class="text-danger">*</span></label>
                                <input type="number" step="0.001" name="qty_production" id="qty_production" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Produk</label>
                                <input type="text" id="product_name" class="form-control" readonly>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Netto</label>
                                <div class="input-group">
                                    <input type="text" id="netto_display" class="form-control" readonly>
                                    <span class="input-group-addon" id="uom_label"></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>No. Formula</label>
                                <input type="text" id="formula_no" class="form-control" readonly>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Qty PO</label>
                                <input type="text" id="qty_po_display" class="form-control" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="row" id="totals-row">
                                <div class="col-md-4" id="overhead-col" style="display:none;">
                                    <div class="form-group">
                                        <label>Nilai Overhead</label>
                                        <div class="input-group">
                                            <input type="text" id="overhead_value_display" class="form-control" readonly>
                                            <span class="input-group-addon" id="overhead_suffix"></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6" id="total-prod-col">
                                    <div class="form-group">
                                        <label style="font-weight:700;color:#27ae60;">Total Produksi (<span id="total_uom_label"></span>)</label>
                                        <div class="input-group">
                                            <input type="text" id="total_production_display" class="form-control" readonly style="font-weight:700;color:#27ae60;">
                                            <span class="input-group-addon" id="total_uom" style="font-weight:700;color:#27ae60;"></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6" id="total-kg-col">
                                    <div class="form-group">
                                        <label style="font-weight:700;color:#2980b9;">Total Produksi (kg)</label>
                                        <div class="input-group">
                                            <input type="text" id="total_kg_display" class="form-control" readonly style="font-weight:700;color:#2980b9;">
                                            <span class="input-group-addon" style="font-weight:700;color:#2980b9;">kg</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Mesin (acuan hitung lot)</label>
                                        <select name="machine_id" id="machine_id" class="form-control">
                                            <option value="">-- Pilih Mesin --</option>
                                            @foreach($machines as $m)
                                                <option value="{{ $m->id }}" data-cap="{{ rtrim(rtrim(number_format($m->max_cap_kg, 3, '.', ''), '0'), '.') }}">
                                                    {{ $m->machine_name }} ({{ rtrim(rtrim(number_format($m->max_cap_kg, 3, '.', ''), '0'), '.') }} kg - {{ $m->process_type }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Total Lot</label>
                                        <input type="text" id="total_lot_display" class="form-control" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Batch Items Table --}}
                    <div id="batch-section" class="row" style="display:none;">
                        <div class="col-md-12">
                            <hr>
                            <h4>Batch / Item Produksi</h4>
                            <div id="calc-loading" style="display:none;padding:20px;text-align:center;color:#666;">
                                <i class="fa fa-spinner fa-spin"></i> Sedang menghitung batch...
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="batch-table">
                                    <thead>
                                        <tr>
                                            <th style="width:30px;">#</th>
                                            <th>No Batch</th>
                                            <th>No Formulasi</th>
                                            <th>Nama Produk</th>
                                            <th>Netto</th>
                                            <th>Mesin</th>
                                            <th>Total Produksi (kg)</th>
                                            <th>Total Produksi (<span class="batch-uom"></span>)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="batch-body">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Hidden fields --}}
                    <input type="hidden" name="check_id" id="check_id" value="">
                    <input type="hidden" id="overhead_type_hidden" value="">
                    <input type="hidden" name="po_id" id="po_id" value="">
                    <input type="hidden" name="po_item_id" id="po_item_id" value="">
                    <input type="hidden" name="product_id" id="product_id" value="">
                    <input type="hidden" name="formula_id" id="formula_id" value="">
                    <input type="hidden" name="netto" id="netto" value="">
                    <input type="hidden" name="uom_id" id="uom_id" value="">
                    <input type="hidden" name="qty_po" id="qty_po" value="">
                    <input type="hidden" name="total_production" id="total_production_hidden" value="0">
                    <input type="hidden" name="total_lot" id="total_lot_hidden" value="0">

                    <hr>

                    <div class="row">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                            <a href="{{ route('ppic.produksi.index') }}" class="btn btn-default">Batal</a>
                        </div>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.select2-container .select2-selection--single { height: 34px; border-color: #ddd; }
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 34px; }
.is-invalid { border-color: #dc3545 !important; }
.invalid-feedback { display: block; width: 100%; margin-top: 5px; font-size: 80%; color: #dc3545; }
.select2-results__option--highlighted .select2-result-item { color: #fff !important; }
.select2-results__option--highlighted .select2-result-sub { color: #fff !important; }
</style>
@endpush

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {

    $('#machine_id').select2({ placeholder: '-- Pilih Mesin --', allowClear: true, width: '100%' });
    $('#po_select').select2({
        placeholder: '-- Pilih PO --',
        allowClear: true,
        width: '100%',
        ajax: {
            url: '{{ route("ppic.produksi.api.checks") }}',
            dataType: 'json',
            delay: 400,
            data: function (params) {
                return { search: params.term || '', page: params.page || 1 };
            },
            processResults: function (data) {
                return data;
            },
            cache: true
        },
        templateResult: function (d) {
            if (!d.id) return d.text;
            var $el = $(
                '<div style="padding:2px 0;">' +
                    '<div class="select2-result-item" style="font-weight:600;font-size:13px;">' + (d.po || '') + '</div>' +
                    '<div class="select2-result-sub" style="font-size:11px;color:#666;">' + (d.product || '') + ' — Qty: ' + (d.qty_remaining || '0') + ' ' + (d.uom || '') + '</div>' +
                '</div>'
            );
            return $el;
        },
        templateSelection: function (d) {
            if (d.product) {
                return d.po ? d.po + ' - ' + d.product + ' (' + (d.qty_remaining || '0') + ' ' + (d.uom || '') + ')' : d.text;
            }
            return d.po ? d.po + ' (' + (d.qty_remaining || '0') + ' ' + (d.uom || '') + ')' : d.text;
        }
    });

    var currentCheckData = null;
    var _recommendingMachine = false;
    var _calcTimer = null;

    function fmt(v) {
        var n = parseFloat(v);
        if (isNaN(n)) return '0';
        return n === Math.floor(n) ? n.toString() : parseFloat(n.toFixed(3)).toString();
    }

    var kgFactor = 0.001;
    var uomSymbol = '';
    var machineOptions = '<option value="">-- Pilih Mesin --</option>';
    @foreach($machines as $m)
        machineOptions += '<option value="{{ $m->id }}" data-cap="{{ rtrim(rtrim(number_format($m->max_cap_kg, 3, '.', ''), '0'), '.') }}">{{ $m->machine_name }} ({{ rtrim(rtrim(number_format($m->max_cap_kg, 3, '.', ''), '0'), '.') }} kg - {{ $m->process_type }})</option>';
    @endforeach

    $('#po_select').on('change', function () {
        var d = $(this).select2('data')[0];
        if (!d || !d.id) return;

        currentCheckData = d;
        var uom = d.uom || 'gr';
        uomSymbol = uom;
        kgFactor = (uom === 'kg' || uom === 'L') ? 1 : 0.001;

        var bbCukup = parseInt(d.bb_cukup) || 0;
        var bbKurang = parseInt(d.bb_kurang) || 0;
        var bbBooking = parseInt(d.bb_booking) || 0;
        var pckCukup = parseInt(d.pck_cukup) || 0;
        var pckKurang = parseInt(d.pck_kurang) || 0;
        var pckBooking = parseInt(d.pck_booking) || 0;
        var checkId = d.id;
        var pckCheckId = d.pck_check_id;

        var $status = $('#check-status');
        var $alert = $('#check-status-alert');
        var html = '<div style="display:flex;gap:20px;flex-wrap:wrap;">';

        html += '<div style="flex:1;min-width:180px;">';
        html += '<strong style="font-size:12px;color:#555;">Bahan Baku</strong><br>';
        html += '<span style="color:#4caf50;font-weight:600;">' + bbCukup + ' Cukup</span>';
        if (bbKurang > 0) html += ' &nbsp;|&nbsp; <span style="color:#f44336;font-weight:600;">' + bbKurang + ' Kurang</span>';
        html += ' &nbsp;|&nbsp; <span style="color:#337ab7;font-weight:600;">' + bbBooking + ' Booking</span>';
        html += ' &nbsp; <a href="' + '{{ route("ppic.material-check.show", ["check" => "__MID__"]) }}'.replace('__MID__', checkId) + '" class="btn btn-xs btn-info" target="_blank"><i class="fa fa-eye"></i> Detail</a>';
        html += '</div>';

        html += '<div style="flex:1;min-width:180px;">';
        html += '<strong style="font-size:12px;color:#555;">Kemasan</strong><br>';
        html += '<span style="color:#4caf50;font-weight:600;">' + pckCukup + ' Cukup</span>';
        if (pckKurang > 0) html += ' &nbsp;|&nbsp; <span style="color:#f44336;font-weight:600;">' + pckKurang + ' Kurang</span>';
        html += ' &nbsp;|&nbsp; <span style="color:#337ab7;font-weight:600;">' + pckBooking + ' Booking</span>';
        if (pckCheckId) {
            html += ' &nbsp; <a href="' + '{{ route("ppic.packaging-check.show", ["check" => "__PID__"]) }}'.replace('__PID__', pckCheckId) + '" class="btn btn-xs btn-info" target="_blank"><i class="fa fa-eye"></i> Detail</a>';
        }
        html += '</div>';

        html += '</div>';

        var allCukup = (bbKurang === 0 && pckKurang === 0);
        var anyCheckExists = (bbCukup + bbKurang + pckCukup + pckKurang) > 0;
        $alert.removeClass('alert-success alert-warning alert-danger');
        if (!anyCheckExists) {
            $status.hide();
        } else if (allCukup) {
            $alert.addClass('alert-success').html('<i class="fa fa-check-circle"></i> Semua bahan baku & kemasan tersedia. ' + html);
            $status.show();
        } else {
            $alert.addClass('alert-warning').html('<i class="fa fa-exclamation-triangle"></i> Masih ada bahan/kemasan kurang. ' + html);
            $status.show();
        }

        $('#product_name').val(d.product);
        $('#netto_display').val(fmt(d.netto));
        $('#uom_label').text(uom);
        $('#total_uom_label').text(uom);
        $('#total_uom').text(uom);
        $('.batch-uom').text(uom);
        $('#formula_no').val(d.formula);
        $('#qty_po_display').val(fmt(d.qty_po));

        $('#check_id').val(d.id);
        $('#po_id').val(d.po_id);
        $('#po_item_id').val(d.po_item_id);
        $('#product_id').val(d.product_id);
        $('#formula_id').val(d.formula_id);
        $('#netto').val(fmt(d.netto));
        $('#uom_id').val(d.uom_id);
        $('#qty_po').val(fmt(d.qty_po));

        $('#qty_production').val(fmt(d.qty_prod)).prop('readonly', false);

        $('#overhead_type_hidden').val(d.overhead_type || 'None');

        if (d.overhead_type && d.overhead_type !== 'None') {
            $('#overhead-col').show();
            $('#total-prod-col, #total-kg-col').removeClass('col-md-6').addClass('col-md-4');
            $('#overhead_value_display').val(fmt(d.overhead_value || 0));
            $('#overhead_suffix').text(d.overhead_type === 'Persentase' ? '%' : uom);
        } else {
            $('#overhead-col').hide();
            $('#total-prod-col, #total-kg-col').removeClass('col-md-4').addClass('col-md-6');
        }

        calculateTotal();
    });

    $('#machine_id').on('change', function () { if ($('#qty_production').val() && !_recommendingMachine) calculateTotal(); });
    $('#qty_production').on('input', function () {
        clearTimeout(_calcTimer);
        _calcTimer = setTimeout(calculateTotal, 400);
    });

    $('#form-produksi').on('submit', function (e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('button[type="submit"]');

        if (!$('#po_select').val()) {
            $('#po_select').next('.select2-container').find('.select2-selection').addClass('is-invalid');
            return;
        }
        if (!$('#qty_production').val() || parseFloat($('#qty_production').val()) <= 0) {
            $('#qty_production').addClass('is-invalid').after('<div class="invalid-feedback">Qty produksi wajib diisi.</div>');
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
            return;
        }
        if ($('#batch-body tr').length === 0) {
            alert('Silakan generate batch terlebih dahulu.');
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
            return;
        }
        var batchMissingMachine = false;
        $('#batch-body .machine-select').each(function () {
            if (!$(this).val()) {
                $(this).addClass('is-invalid');
                batchMissingMachine = true;
            }
        });
        if (batchMissingMachine) {
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
            return;
        }

        form.find('.is-invalid').removeClass('is-invalid');
        form.find('.invalid-feedback').remove();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function (response) {
                window.location.href = response.redirect || response.url || '{{ route("ppic.produksi.index") }}';
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
                if (xhr.status === 422) {
                    var errors = xhr.responseJSON.errors;
                    form.find('.is-invalid').removeClass('is-invalid');
                    form.find('.invalid-feedback').remove();
                    $.each(errors, function (field, messages) {
                        var input = form.find('[name="' + field + '"]');
                        if (input.length) {
                            input.addClass('is-invalid');
                            input.after('<div class="invalid-feedback">' + messages[0] + '</div>');
                        } else {
                            var m = field.match(/items\.(\d+)\.(.+)/);
                            if (m) form.find('[name="items[' + m[1] + '][' + m[2] + ']"]').addClass('is-invalid');
                            else alert(messages[0]);
                        }
                    });
                } else {
                    alert('Terjadi kesalahan. Silakan coba lagi.');
                }
            }
        });
    });

    function recommendMachine(totalKg) {
        var bestId = null;
        var bestCap = 0;
        var bestLot = Infinity;

        $('#machine_id option').each(function () {
            var cap = parseFloat($(this).data('cap')) || 0;
            if (cap <= 0) return;
            var lot = Math.ceil(totalKg / cap);

            // prefer machine with smallest cap that fits in 1 lot
            // else pick machine with fewest lots
            if (lot === 1) {
                if (bestLot > 1 || cap < bestCap || bestCap === 0) {
                    bestId = $(this).val();
                    bestCap = cap;
                    bestLot = 1;
                }
            } else if (bestLot > 1 && lot < bestLot) {
                bestId = $(this).val();
                bestCap = cap;
                bestLot = lot;
            } else if (bestLot > 1 && lot === bestLot && cap < bestCap) {
                bestId = $(this).val();
                bestCap = cap;
            }
        });

        if (bestId) {
            _recommendingMachine = true;
            $('#machine_id').val(bestId).trigger('change');
            _recommendingMachine = false;
        }
    }

    function calculateTotal() {
        var qtyProd = parseFloat($('#qty_production').val()) || 0;
        var netto = parseFloat($('#netto').val()) || 0;

        var totalBase = qtyProd * netto;
        var ohType = $('#overhead_type_hidden').val();
        var ohValue = parseFloat($('#overhead_value_display').val()) || 0;
        var totalProd = totalBase;
        if (ohType === 'Nominal') {
            totalProd = totalBase + ohValue;
        } else if (ohType === 'Persentase') {
            totalProd = totalBase * (1 + ohValue / 100);
        }
        var totalKg = totalProd * kgFactor;

        recommendMachine(totalKg);

        $('#total_production_display').val(fmt(totalProd));
        $('#total_production_hidden').val(totalProd);
        $('#total_kg_display').val(fmt(totalKg));

        var machineId = $('#machine_id').val();
        var productId = $('#product_id').val();

        if (totalKg > 0 && machineId && productId) {
            $('#calc-loading').show();
            $.ajax({
                url: '{{ route("ppic.produksi.calculate-batches") }}',
                method: 'POST',
                data: {
                    product_id: productId,
                    qty_production: qtyProd,
                    netto: netto,
                    machine_id: machineId,
                    uom: uomSymbol,
                    overhead_type: ohType,
                    overhead_value: ohValue,
                    _token: '{{ csrf_token() }}'
                },
                success: function (res) {
                    $('#calc-loading').hide();
                    $('#total_lot_display').val(fmt(res.total_lot));
                    $('#total_lot_hidden').val(res.total_lot);
                    renderBatches(res.items, machineId);
                },
                error: function () {
                    $('#calc-loading').hide();
                    $('#total_lot_display').val('0');
                    $('#total_lot_hidden').val('0');
                    $('#batch-section').hide();
                }
            });
        } else {
            $('#total_lot_display').val('0');
            $('#total_lot_hidden').val('0');
            $('#calc-loading').hide();
            $('#batch-section').hide();
        }
    }

    function renderBatches(items, defaultMachineId) {
        if (!items || items.length === 0) { $('#calc-loading').hide(); $('#batch-section').hide(); return; }

        $('#batch-section').show();
        var tbody = $('#batch-body');
        tbody.empty();

        var formulaNo = $('#formula_no').val() || '-';
        var productName = $('#product_name').val() || '-';
        var nettoVal = $('#netto_display').val() || '0';

        $.each(items, function (i, item) {
            var qtyGr = item.qty_kg / kgFactor;

            var selectedAttr = defaultMachineId ? ' selected' : '';
            var machineSelect = '<select name="items[' + item.index + '][machine_id]" class="form-control input-sm machine-select">' +
                machineOptions.replace('value="' + defaultMachineId + '"', 'value="' + defaultMachineId + '"' + selectedAttr) +
                '</select>';

            var row = '<tr>' +
                '<td class="text-center">' + item.index + '</td>' +
                '<td><input type="text" name="items[' + item.index + '][batch_no]" class="form-control input-sm" value="' + item.batch_no + '"></td>' +
                '<td>' + formulaNo + '</td>' +
                '<td>' + productName + '</td>' +
                '<td>' + nettoVal + ' ' + uomSymbol + '</td>' +
                '<td>' + machineSelect + '</td>' +
                '<td><input type="number" step="0.001" name="items[' + item.index + '][qty]" class="form-control input-sm batch-kg" value="' + fmt(item.qty_kg) + '" min="0"></td>' +
                '<td><input type="number" step="0.001" name="items[' + item.index + '][qty_ml]" class="form-control input-sm batch-ml" value="' + fmt(qtyGr) + '" readonly></td>' +
                '<td style="display:none;">' +
                    '<input type="date" name="items[' + item.index + '][expired_date]">' +
                '</td>' +
                '</tr>';
            tbody.append(row);
        });

        $('#batch-body .machine-select').select2({ placeholder: '-- Pilih Mesin --', allowClear: true, width: '100%' });
    }

    $('#batch-body').on('input', '.batch-kg', function () {
        var kg = parseFloat($(this).val()) || 0;
        $(this).closest('tr').find('.batch-ml').val(parseFloat((kg / kgFactor).toFixed(3)));
    });

});
</script>
@endpush
