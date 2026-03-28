@extends('layouts.admin.app')
@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-file-text-o"></i> Buat Invoice
                    <span id="po-title-label"></span>
                </h3>
                <div class="pull-right" style="margin-top:-25px;">
                    <a href="{{ route('invoices.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>

            <div class="panel-body">

                {{-- Pilih PO --}}
                <div class="form-group">
                    <label><strong>Pilih Purchase Order <span class="text-danger">*</span></strong></label>
                    <select id="select-po" class="form-control select2" style="width:100%;">
                        <option value="">-- Pilih PO --</option>
                        @foreach($pos as $p)
                            <option value="{{ $p->id }}" {{ ($po && $po->id == $p->id) ? 'selected' : '' }}>
                                {{ $p->po_number }} — {{ $p->supplier->supplier_name ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Pilih PO untuk mengisi item otomatis, atau isi item manual di bawah.</small>
                </div>

                {{-- PO Info Bar --}}
                <div id="po-info-bar" style="display:none;" class="well well-sm" style="background:#f0f8ff;">
                    <div class="row">
                        <div class="col-md-3">
                            <small class="text-muted">Supplier</small>
                            <div id="po-supplier"><strong>-</strong></div>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted">Tanggal PO</small>
                            <div id="po-date">-</div>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted">Grand Total PO</small>
                            <div id="po-grand-total">-</div>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted">PPN</small>
                            <div id="po-ppn">-</div>
                        </div>
                    </div>
                </div>

                <hr>

                <form id="form-generate" method="POST" action="">
                    @csrf
                    <input type="hidden" id="total-dp-paid" value="{{ $po ? $totalDpPaid : 0 }}">

                    {{-- Baris 1: Tipe, Company, Bank --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tipe Invoice <span class="text-danger">*</span></label>
                                <select name="type" id="type" class="form-control" required>
                                    <option value="PROFORMA" {{ (!$po || $existingProformas->count() == 0) ? 'selected' : '' }}>Proforma Invoice (DP)</option>
                                    <option value="FINAL" {{ ($po && $existingProformas->count() > 0) ? 'selected' : '' }}>Invoice Final (Pelunasan)</option>
                                </select>
                                <small class="text-muted" id="type-hint"><i class="fa fa-lightbulb-o"></i> Proforma = tagih uang muka (DP).</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Company <span class="text-danger">*</span></label>
                                <select name="company_id" id="company_id" class="form-control select2-form">
                                    <option value="">-- Pilih Company --</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}">{{ $company->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Rekening Bank <span class="text-danger">*</span></label>
                                <select name="bank_account_id" id="bank_account_id" class="form-control" required>
                                    <option value="">-- Pilih Rekening --</option>
                                    @foreach($bankAccounts as $acc)
                                        <option value="{{ $acc->id }}">
                                            {{ $acc->bank->bank_name ?? 'Bank' }} - {{ $acc->account_number }} ({{ $acc->account_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Baris 2: PPN, Invoice Date, Jatuh Tempo --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PPN</label>
                                <select name="tax_attribute_id" id="tax_attribute_id" class="form-control">
                                    <option value="">Non PPN</option>
                                    @foreach($taxes as $tax)
                                        <option value="{{ $tax->id }}" {{ ($po && $po->tax_status && $tax->id == $defaultTaxId) ? 'selected' : '' }}>
                                            {{ $tax->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Invoice Date <span class="text-danger">*</span></label>
                                <input type="date" name="invoice_date" id="invoice_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Jatuh Tempo</label>
                                <input type="date" name="due_date" class="form-control" value="{{ now()->addDays(30)->format('Y-m-d') }}">
                            </div>
                        </div>
                    </div>

                    {{-- Baris 3: Catatan --}}
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)..."></textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Proforma DP Section --}}
                    <div id="proforma-section" class="well well-sm" style="background:#f5faff;border-color:#d0e7ff;">
                        <h5 style="margin-top:0;"><i class="fa fa-money"></i> Pengaturan Uang Muka (DP)</h5>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Mode DP</label>
                                    <select name="dp_mode" id="dp_mode" class="form-control">
                                        <option value="percentage">Persentase (%)</option>
                                        <option value="nominal">Nominal (Rp)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3" id="dp-pct-group">
                                <div class="form-group">
                                    <label>DP Persen</label>
                                    <div class="input-group">
                                        <input type="number" name="dp_percentage" id="dp_percentage" class="form-control" value="50" min="1" max="100" step="any">
                                        <span class="input-group-addon">%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3" id="dp-nom-group" style="display:none;">
                                <div class="form-group">
                                    <label>DP Nominal</label>
                                    <div class="input-group">
                                        <span class="input-group-addon">Rp</span>
                                        <input type="number" name="dp_amount" id="dp_amount" class="form-control" value="0" min="0" step="any">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label>Estimasi DP</label>
                                <p class="form-control-static" style="font-size:18px;font-weight:bold;color:#2196F3;" id="dp-preview">-</p>
                            </div>
                        </div>
                    </div>

                    {{-- Final Invoice Section --}}
                    <div id="final-section" style="display:none;">
                        <div class="well well-sm" style="background:#f5fff5;border-color:#c5e8c5;">
                            <h5 style="margin-top:0;"><i class="fa fa-balance-scale"></i> Info Pelunasan</h5>
                            <div class="row">
                                <div class="col-md-4">
                                    <label class="text-muted">Total DP Terverifikasi</label>
                                    <p style="font-size:16px;font-weight:bold;color:#4CAF50;" id="dp-paid-display">Rp 0</p>
                                </div>
                                <div class="col-md-4">
                                    <label class="text-muted">Estimasi Sisa Tagihan</label>
                                    <p style="font-size:16px;font-weight:bold;color:#F44336;" id="sisa-tagihan-display">-</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Items Table --}}
                    <hr>
                    <h5><i class="fa fa-list"></i> Rincian Item</h5>
                    <p class="text-muted small">Item terisi otomatis saat PO dipilih, atau tambah manual.</p>

                    <div class="table-responsive">
                        <table class="table table-bordered table-condensed">
                            <thead style="background:#f7f7f7;">
                                <tr>
                                    <th>Item / Deskripsi</th>
                                    <th width="100">Netto</th>
                                    <th width="100">Qty PO</th>
                                    <th width="130">Qty Invoice</th>
                                    <th width="150">Harga/Satuan</th>
                                    <th width="150">Subtotal</th>
                                    <th width="40"></th>
                                </tr>
                            </thead>
                            <tbody id="items-body">
                                @if($po)
                                    @foreach($po->items as $idx => $item)
                                        @php
                                            $brand = $item->product->brand->brand_name ?? '';
                                            $prodName = $item->product->name ?? '';
                                            $noBpom = $item->product->no_bpom ?? '';
                                            $label = $item->product
                                                ? trim($brand . ' ' . $prodName)
                                                : ($item->description ?? '-');
                                        @endphp
                                        <tr>
                                            <td>
                                                <input type="hidden" name="items[{{ $idx }}][description]" value="{{ $label }}">
                                                <input type="hidden" name="items[{{ $idx }}][netto]" value="{{ $item->netto ?? 0 }}">
                                                <strong>{{ $label }}</strong>
                                                @if($noBpom)<br><small class="text-muted"><i class="fa fa-certificate"></i> {{ $noBpom }}</small>@endif
                                            </td>
                                            <td class="text-center">
                                                {{ $item->netto ? number_format($item->netto, 2, ',', '.') : '-' }}
                                                @if($item->netto && $item->uom) <small class="text-muted">{{ $item->uom->symbol }}</small>@endif
                                            </td>
                                            <td class="text-right">{{ number_format($item->qty, 0, ',', '.') }}</td>
                                            <td><input type="number" name="items[{{ $idx }}][qty]" class="form-control input-sm item-qty" value="{{ $item->qty }}" step="any" min="0" required></td>
                                            <td><input type="number" name="items[{{ $idx }}][price]" class="form-control input-sm item-price" value="{{ $item->price_per_qty ?? 0 }}" step="any" required></td>
                                            <td><input type="text" class="form-control input-sm item-subtotal" readonly></td>
                                            <td><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i></button></td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                            <tfoot>
                                <tr><th colspan="5" class="text-right">Subtotal Item</th><th><span id="subtotal-display">-</span></th><th></th></tr>
                                <tr id="ppn-row" style="display:none;"><th colspan="5" class="text-right text-muted" id="ppn-label">PPN</th><th class="text-muted"><span id="ppn-display">-</span></th><th></th></tr>
                                <tr id="dp-summary-row"><th colspan="5" class="text-right text-info">Tagihan DP</th><th class="text-info"><span id="dp-total-display">-</span></th><th></th></tr>
                                <tr class="active"><th colspan="5" class="text-right" style="font-size:14px;">Total yang Ditagih</th><th class="text-primary" style="font-size:16px;"><span id="grand-display">-</span></th><th></th></tr>
                            </tfoot>
                        </table>
                    </div>

                    <button type="button" class="btn btn-default btn-sm" id="btn-add-row">
                        <i class="fa fa-plus"></i> Tambah Item Manual
                    </button>

                    <div class="form-group" style="margin-top:20px;">
                        <button type="submit" class="btn btn-success btn-lg" id="btn-submit">
                            <i class="fa fa-check"></i> <span id="btn-label">Simpan Proforma Invoice</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var defaultTaxId  = {{ $defaultTaxId ?? 'null' }};
    var rowIdx        = {{ $po ? $po->items->count() : 0 }};

    if ($.fn.select2) {
        $('#select-po').select2({ placeholder: '-- Pilih PO --' });
        $('.select2-form').select2();
    }

    @if($po)
        $('#form-generate').attr('action', "{{ route('invoices.generate-from-po', $po->id) }}");
        $('#po-title-label').html('dari PO: <strong>{{ $po->po_number }}</strong>');
        renderPoInfoBar({
            supplier_name : "{{ $po->supplier->supplier_name ?? '-' }}",
            po_date_fmt   : "{{ $po->po_date ? $po->po_date->format('d/m/Y') : '-' }}",
            grand_total   : {{ $po->grand_total ?? 0 }},
            tax_status    : {{ $po->tax_status ?? 0 }}
        });
        $('#total-dp-paid').val({{ $totalDpPaid }});
        $('#dp-paid-display').text('Rp ' + fmtRp({{ $totalDpPaid }}));
    @endif

    calculateAll();
    toggleSections();

    // ── PO change ──────────────────────────────────────────────────────────
    $('#select-po').on('change', function() {
        var poId = $(this).val();
        if (!poId) {
            $('#items-body').empty();
            $('#po-info-bar').hide();
            $('#po-title-label').text('');
            $('#form-generate').attr('action', '');
            $('#total-dp-paid').val(0);
            rowIdx = 0;
            calculateAll();
            return;
        }

        $.get("{{ url('portal/purchase-orders-in') }}/" + poId)
            .done(function(res) {
                // form action
                $('#form-generate').attr('action', "{{ url('portal/invoices/generate-from-po') }}/" + poId);
                $('#po-title-label').html('dari PO: <strong>' + res.po_number + '</strong>');

                // PO info bar
                renderPoInfoBar({
                    supplier_name : res.supplier ? res.supplier.supplier_name : '-',
                    po_date_fmt   : res.po_date ? formatDate(res.po_date) : '-',
                    grand_total   : parseFloat(res.grand_total) || 0,
                    tax_status    : res.tax_status
                });

                // tax
                if (res.tax_status == 1 && defaultTaxId) {
                    $('#tax_attribute_id').val(defaultTaxId).trigger('change');
                } else {
                    $('#tax_attribute_id').val('').trigger('change');
                }

                // DP paid
                var dpPaid = parseFloat(res.total_dp_paid) || 0;
                $('#total-dp-paid').val(dpPaid);
                $('#dp-paid-display').text('Rp ' + fmtRp(dpPaid));

                // populate items
                $('#items-body').empty();
                rowIdx = 0;
                if (res.items && res.items.length > 0) {
                    res.items.forEach(function(item) {
                        var brand    = (item.product && item.product.brand) ? item.product.brand.brand_name : '';
                        var prodName = (item.product) ? (item.product.name || '') : '';
                        var noBpom   = (item.product) ? (item.product.no_bpom || '') : '';
                        var label    = item.product ? (brand + ' ' + prodName).trim() : (item.description || '-');
                        var netto    = parseFloat(item.netto) || 0;
                        var uomSym   = (item.uom) ? (item.uom.symbol || '') : '';
                        var qty      = parseFloat(item.qty) || 0;
                        var price    = parseFloat(item.price_per_qty) || 0;

                        var bpomHtml  = noBpom ? '<br><small class="text-muted"><i class="fa fa-certificate"></i> ' + noBpom + '</small>' : '';
                        var nettoCell = netto > 0 ? fmtNum(netto) + ' <small class="text-muted">' + uomSym + '</small>' : '-';

                        $('#items-body').append(
                            '<tr>' +
                            '<td>' +
                                '<input type="hidden" name="items[' + rowIdx + '][description]" value="' + escHtml(label) + '">' +
                                '<input type="hidden" name="items[' + rowIdx + '][netto]" value="' + netto + '">' +
                                '<strong>' + escHtml(label) + '</strong>' + bpomHtml +
                            '</td>' +
                            '<td class="text-center">' + nettoCell + '</td>' +
                            '<td class="text-right">' + fmtNum(qty) + '</td>' +
                            '<td><input type="number" name="items[' + rowIdx + '][qty]" class="form-control input-sm item-qty" value="' + qty + '" step="any" min="0" required></td>' +
                            '<td><input type="number" name="items[' + rowIdx + '][price]" class="form-control input-sm item-price" value="' + price + '" step="any" required></td>' +
                            '<td><input type="text" class="form-control input-sm item-subtotal" readonly></td>' +
                            '<td><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i></button></td>' +
                            '</tr>'
                        );
                        rowIdx++;
                    });
                }
                calculateAll();
            })
            .fail(function() {
                Swal.fire('Error', 'Gagal memuat data PO.', 'error');
            });
    });

    // ── Helpers ────────────────────────────────────────────────────────────
    function renderPoInfoBar(data) {
        $('#po-supplier').html('<strong>' + data.supplier_name + '</strong>');
        $('#po-date').text(data.po_date_fmt);
        $('#po-grand-total').text('Rp ' + fmtRp(data.grand_total));
        $('#po-ppn').html(data.tax_status == 1
            ? '<span class="label label-success">PPN</span>'
            : '<span class="label label-default">Non PPN</span>');
        $('#po-info-bar').show();
    }

    function formatDate(str) {
        // str: "2026-03-01" → "01/03/2026"
        var p = str.split('T')[0].split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }

    function fmtRp(val) {
        return parseFloat(val || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function fmtNum(val) {
        return parseFloat(val || 0).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    function escHtml(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // ── Add manual row ─────────────────────────────────────────────────────
    $('#btn-add-row').on('click', function() {
        $('#items-body').append(
            '<tr>' +
            '<td>' +
                '<input type="text" name="items[' + rowIdx + '][description]" class="form-control input-sm" placeholder="Merek + Nama Produk" required>' +
                '<input type="hidden" name="items[' + rowIdx + '][netto]" value="0">' +
            '</td>' +
            '<td class="text-center">-</td>' +
            '<td class="text-right">-</td>' +
            '<td><input type="number" name="items[' + rowIdx + '][qty]" class="form-control input-sm item-qty" value="1" step="any" min="0" required></td>' +
            '<td><input type="number" name="items[' + rowIdx + '][price]" class="form-control input-sm item-price" value="0" step="any" required></td>' +
            '<td><input type="text" class="form-control input-sm item-subtotal" readonly></td>' +
            '<td><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i></button></td>' +
            '</tr>'
        );
        rowIdx++;
        calculateAll();
    });

    $(document).on('click', '.btn-remove-row', function() {
        if ($('#items-body tr').length <= 1) { Swal.fire('Peringatan', 'Minimal 1 item.', 'warning'); return; }
        $(this).closest('tr').remove();
        calculateAll();
    });

    // ── Events ─────────────────────────────────────────────────────────────
    $('#type').on('change', function() { toggleSections(); calculateAll(); });
    $('#dp_mode').on('change', function() {
        if ($(this).val() === 'percentage') { $('#dp-pct-group').show(); $('#dp-nom-group').hide(); }
        else { $('#dp-pct-group').hide(); $('#dp-nom-group').show(); }
        calculateAll();
    });
    $(document).on('input', '.item-qty, .item-price, #dp_percentage, #dp_amount', calculateAll);
    $('#tax_attribute_id').on('change', calculateAll);

    function toggleSections() {
        var type = $('#type').val();
        if (type === 'PROFORMA') {
            $('#proforma-section').show(); $('#final-section').hide(); $('#dp-summary-row').show();
            $('#type-hint').html('<i class="fa fa-lightbulb-o"></i> Proforma = tagih uang muka (DP).');
            $('#btn-label').text('Simpan Proforma Invoice');
        } else {
            $('#proforma-section').hide(); $('#final-section').show(); $('#dp-summary-row').hide();
            $('#type-hint').html('<i class="fa fa-lightbulb-o"></i> Invoice Final = tagih pelunasan.');
            $('#btn-label').text('Simpan Invoice Final');
        }
    }

    function calculateAll() {
        var subtotal = 0;
        $('.item-qty').each(function() {
            var row   = $(this).closest('tr');
            var qty   = parseFloat($(this).val()) || 0;
            var price = parseFloat(row.find('.item-price').val()) || 0;
            var sub   = qty * price;
            row.find('.item-subtotal').val('Rp ' + fmtRp(sub));
            subtotal += sub;
        });

        var taxRate = 0;
        var match = $('#tax_attribute_id option:selected').text().match(/(\d+)%/);
        if (match) taxRate = parseInt(match[1]);

        var type       = $('#type').val();
        var totalDpPaid = parseFloat($('#total-dp-paid').val()) || 0;

        if (type === 'PROFORMA') {
            var dpAmount = $('#dp_mode').val() === 'percentage'
                ? subtotal * ((parseFloat($('#dp_percentage').val()) || 0) / 100)
                : (parseFloat($('#dp_amount').val()) || 0);
            var taxOnDp = taxRate > 0 ? dpAmount * taxRate / 100 : 0;
            var grand   = dpAmount + taxOnDp;
            $('#subtotal-display').text('Rp ' + fmtRp(subtotal));
            $('#dp-preview').text('Rp ' + fmtRp(dpAmount));
            if (taxRate > 0) { $('#ppn-row').show(); $('#ppn-label').text('PPN (' + taxRate + '%) atas DP'); $('#ppn-display').text('Rp ' + fmtRp(taxOnDp)); }
            else { $('#ppn-row').hide(); }
            $('#dp-total-display').text('Rp ' + fmtRp(dpAmount));
            $('#grand-display').text('Rp ' + fmtRp(grand));
        } else {
            var taxAmount = taxRate > 0 ? subtotal * taxRate / 100 : 0;
            var grand     = subtotal + taxAmount;
            $('#subtotal-display').text('Rp ' + fmtRp(subtotal));
            if (taxRate > 0) { $('#ppn-row').show(); $('#ppn-label').text('PPN (' + taxRate + '%)'); $('#ppn-display').text('Rp ' + fmtRp(taxAmount)); }
            else { $('#ppn-row').hide(); }
            $('#grand-display').text('Rp ' + fmtRp(grand));
            $('#sisa-tagihan-display').text('Rp ' + fmtRp(Math.max(0, grand - totalDpPaid)));
        }
    }

    // ── Submit ─────────────────────────────────────────────────────────────
    $('#form-generate').on('submit', function(e) {
        e.preventDefault();
        if (!$(this).attr('action')) {
            Swal.fire('Peringatan', 'Pilih Purchase Order terlebih dahulu.', 'warning');
            return;
        }
        var btn = $('#btn-submit');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        $.ajax({
            url: $(this).attr('action'), type: 'POST', data: $(this).serialize(),
            success: function(res) {
                if (res.success) {
                    Swal.fire({ title: 'Berhasil!', text: res.message, icon: 'success', confirmButtonText: 'Lihat Invoice' })
                        .then(function() { window.location.href = res.redirect; });
                } else {
                    Swal.fire('Gagal!', res.message || 'Terjadi kesalahan.', 'error');
                    btn.prop('disabled', false).html('<i class="fa fa-check"></i> <span id="btn-label">Simpan</span>');
                }
            },
            error: function(err) {
                var msg = err.responseJSON?.message || Object.values(err.responseJSON?.errors || {}).flat().join('\n') || 'Terjadi kesalahan.';
                Swal.fire('Gagal!', msg, 'error');
                btn.prop('disabled', false).html('<i class="fa fa-check"></i> <span id="btn-label">Simpan</span>');
            }
        });
    });
});
</script>
@endpush
