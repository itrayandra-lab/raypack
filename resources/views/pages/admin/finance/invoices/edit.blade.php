@extends('layouts.admin.app')
@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-pencil"></i> Edit Invoice: <strong>{{ $invoice->invoice_no }}</strong>
                    <span class="label {{ $invoice->type === 'PROFORMA' ? 'label-info' : 'label-success' }} ml-1">{{ $invoice->type }}</span>
                </h3>
                <div class="pull-right" style="margin-top: -25px;">
                    <a href="{{ route('invoices.show', $invoice->id) }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>

            <div class="panel-body">
                {{-- PO Info (read-only) --}}
                @if($invoice->po)
                <div class="well well-sm" style="background:#f9f9f9;">
                    <div class="row">
                        <div class="col-md-3">
                            <small class="text-muted">No. PO</small>
                            <div><strong>{{ $invoice->po->po_number }}</strong></div>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted">Supplier</small>
                            <div>{{ $invoice->po->supplier ? (($invoice->po->supplier->prefix ? $invoice->po->supplier->prefix . ' ' : '') . $invoice->po->supplier->supplier_name) : '-' }}</div>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted">Tanggal PO</small>
                            <div>{{ $invoice->po->po_date ? $invoice->po->po_date->format('d/m/Y') : '-' }}</div>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted">Total Dibayar</small>
                            <div class="text-success"><strong>Rp {{ number_format($invoice->total_paid, 0, ',', '.') }}</strong></div>
                        </div>
                    </div>
                </div>
                @endif

                <form id="form-edit" method="POST" action="{{ route('invoices.update', $invoice->id) }}">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>No. Invoice <span class="text-danger">*</span></label>
                                <input type="text" name="invoice_no" id="invoice_no" class="form-control" value="{{ $invoice->invoice_no }}" placeholder="No. Invoice" required>
                                <small class="text-muted">Bisa diubah sesuai kebutuhan.</small>
                                <small class="text-danger" id="invoice-no-error" style="display:none;"></small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3" style="display:none;">
                            <div class="form-group">
                                <label>Company</label>
                                <select name="company_id" class="form-control select2">
                                    <option value="">-- Pilih Company --</option>
                                    @foreach($companies as $c)
                                        <option value="{{ $c->id }}" {{ $invoice->company_id == $c->id ? 'selected' : '' }}>
                                            {{ $c->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Rekening Bank <span class="text-danger">*</span></label>
                                <select name="bank_account_id" class="form-control" required>
                                    <option value="">-- Pilih Rekening --</option>
                                    @foreach($bankAccounts as $acc)
                                        <option value="{{ $acc->id }}" {{ $invoice->bank_account_id == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->bank->bank_name ?? 'Bank' }} - {{ $acc->account_number }} ({{ $acc->account_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>PPN</label>
                                <select name="ppn_mode" id="ppn_mode" class="form-control">
                                    <option value="0" {{ !$invoice->is_ppn ? 'selected' : '' }}>Non PPN (0%)</option>
                                    <option value="ppn" {{ $invoice->is_ppn ? 'selected' : '' }}>PPN ({{ $ppnRate }}%)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Jatuh Tempo</label>
                                <input type="date" name="due_date" class="form-control"
                                    value="{{ $invoice->due_date ? $invoice->due_date->format('Y-m-d') : '' }}">
                            </div>
                        </div>
                    </div>

                    {{-- DP / Uang Muka (hanya PROFORMA) --}}
                    @if($invoice->type === 'PROFORMA')
                    <div id="proforma-section" class="well well-sm" style="background:#f5faff;border-color:#d0e7ff;">
                        <h5 style="margin-top:0;"><i class="fa fa-money"></i> Pengaturan Uang Muka (DP)</h5>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Mode DP</label>
                                    <select name="dp_mode" id="dp_mode" class="form-control">
                                        <option value="percentage" {{ $invoice->dp_percentage > 0 ? 'selected' : '' }}>Persentase (%)</option>
                                        <option value="nominal" {{ $invoice->dp_amount > 0 && $invoice->dp_percentage == 0 ? 'selected' : '' }}>Nominal (Rp)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3" id="dp-pct-group">
                                <div class="form-group">
                                    <label>DP Persen</label>
                                    <div class="input-group">
                                        <input type="number" name="dp_percentage" id="dp_percentage" class="form-control"
                                            value="{{ $invoice->dp_percentage }}" min="0" max="100" step="any">
                                        <span class="input-group-addon">%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3" id="dp-nom-group" {{ $invoice->dp_percentage > 0 ? 'style="display:none;"' : '' }}>
                                <div class="form-group">
                                    <label>DP Nominal</label>
                                    <div class="input-group">
                                        <span class="input-group-addon">Rp</span>
                                        <input type="number" name="dp_amount" id="dp_amount_input" class="form-control"
                                            value="{{ $invoice->dp_amount }}" min="0" step="any">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="notes" class="form-control" rows="2">{{ $invoice->notes }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h5><i class="fa fa-list"></i> Rincian Item</h5>

                    <div class="table-responsive">
                        <table class="table table-bordered table-condensed" id="items-table">
                            <thead style="background:#f7f7f7;">
                                <tr>
                                    <th>Item / Deskripsi</th>
                                    <th width="100">Netto</th>
                                    <th width="130">Qty</th>
                                    <th width="150">Harga/Satuan</th>
                                    <th width="150">Subtotal</th>
                                    <th width="40"></th>
                                </tr>
                            </thead>
                            <tbody id="items-body">
                                @php $itemLabels = $invoice->itemLabels(); @endphp
                                @foreach($invoice->items as $idx => $item)
                                @php $itemLabel = $itemLabels[$item->id] ?? $item->description; @endphp
                                <tr>
                                    <td>
                                        <input type="hidden" name="items[{{ $idx }}][description]" value="{{ $itemLabel }}">
                                        <input type="hidden" name="items[{{ $idx }}][netto]" value="{{ $item->netto }}">
                                        <strong>{{ $itemLabel }}</strong>
                                        @if($item->netto)
                                            <br><small class="text-muted">{{ $item->netto == floor($item->netto) ? number_format($item->netto, 0, ',', '.') : number_format($item->netto, 2, ',', '.') }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        {{ $item->netto ? ($item->netto == floor($item->netto) ? number_format($item->netto, 0, ',', '.') : number_format($item->netto, 2, ',', '.')) : '-' }}
                                    </td>
                                    <td>
                                        <input type="number" name="items[{{ $idx }}][qty]"
                                            class="form-control input-sm item-qty"
                                            value="{{ $item->qty == floor($item->qty) ? (int)$item->qty : $item->qty }}" step="any" min="0" required>
                                    </td>
                                    <td>
                                        <input type="number" name="items[{{ $idx }}][price]"
                                            class="form-control input-sm item-price"
                                            value="{{ $item->price }}" step="any" required>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control input-sm item-subtotal" readonly>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i></button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot></tfoot>
                        </table>
                    </div>

                    <button type="button" class="btn btn-default btn-sm" id="btn-add-row">
                        <i class="fa fa-plus"></i> Tambah Item
                    </button>

                    {{-- Summary --}}
                    <div class="row" style="margin-top:15px;">
                        <div class="col-md-6 col-md-offset-6">
                            <table class="table table-condensed table-bordered">
                                <tr><td>Subtotal Item</td><td class="text-right" id="subtotal-display">-</td></tr>
                                <tr id="row-discount" style="{{ $invoice->discount_amount > 0 ? '' : 'display:none;' }}">
                                    <td>Diskon <span id="discount-label-pct">{{ $invoice->discount_percentage > 0 ? '('.$invoice->discount_percentage.'%)' : '' }}</span></td>
                                    <td class="text-right text-danger" id="sum-discount">- Rp {{ number_format($invoice->discount_amount,0,',','.') }}</td>
                                </tr>
                                <tr>
                                    <td>
                                        <button type="button" class="btn btn-xs btn-warning" id="btn-discount" title="Atur Diskon"><i class="fa fa-tag"></i> Diskon</button>
                                    </td>
                                    <td class="text-right" id="sum-after-discount">-</td>
                                </tr>
                                <tr id="row-ppn" style="{{ $invoice->is_ppn ? '' : 'display:none;' }}">
                                    <td>PPN {{ $ppnRate }}%</td>
                                    <td class="text-right" id="ppn-display">-</td>
                                </tr>
                                <tr id="row-pph23" style="{{ $invoice->is_pph23 ? '' : 'display:none;' }}">
                                    <td>PPh Pasal 23 {{ $pph23Rate }}% <small class="text-muted">(pengurang)</small></td>
                                    <td class="text-right text-danger" id="pph23-display">-</td>
                                </tr>
                                <tr class="active">
                                    <td><strong>Grand Total</strong></td>
                                    <td class="text-right text-primary" style="font-size:15px;" id="grand-display"><strong>-</strong></td>
                                </tr>
                                @if($invoice->type === 'PROFORMA')
                                <tr id="row-dp" style="display:none;">
                                    <td>Uang Muka (DP) <span id="dp-pct-label"></span></td>
                                    <td class="text-right text-info" id="sum-dp">Rp 0</td>
                                </tr>
                                @endif
                            </table>
                            <div class="form-group">
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="is_pph23" id="is_pph23" value="1" {{ $invoice->is_pph23 ? 'checked' : '' }}>
                                        Kenakan PPh Pasal 23 ({{ $pph23Rate }}%)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="ppn_mode_val" value="">
                    <input type="hidden" name="discount_mode" id="discount_mode" value="{{ $invoice->discount_percentage > 0 ? 'percentage' : 'nominal' }}">
                    <input type="hidden" name="discount_percentage" id="discount_percentage" value="{{ $invoice->discount_percentage }}">
                    <input type="hidden" name="discount_amount" id="discount_amount" value="{{ $invoice->discount_amount }}">

                    <div class="form-group" style="margin-top:20px;">
                        <a href="{{ route('invoices.show', $invoice->id) }}" class="btn btn-default">
                            <i class="fa fa-times"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-primary" id="btn-save">
                            <i class="fa fa-save"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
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
                    <div class="input-group"><span class="input-group-addon">Rp</span><input type="number" id="modal-discount-nominal" class="form-control" value="0" min="0" step="any"></div>
                </div>
                <div class="form-group" id="modal-disc-pct-group" style="display:none;">
                    <label>Persentase Diskon</label>
                    <div class="input-group"><input type="number" id="modal-discount-pct" class="form-control" value="0" min="0" max="100" step="any"><span class="input-group-addon">%</span></div>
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
<script>
$(document).ready(function() {
    var ppnRate   = {{ $ppnRate }};
    var pph23Rate = {{ $pph23Rate }};
    var invoiceType = '{{ $invoice->type }}';
    var discountAmt  = {{ $invoice->discount_amount ?? 0 }};
    var discountPct  = {{ $invoice->discount_percentage ?? 0 }};
    var discountMode = '{{ ($invoice->discount_percentage ?? 0) > 0 ? "percentage" : "nominal" }}';
    var dpPct        = {{ $invoice->dp_percentage ?? 0 }};
    var dpAmt        = {{ $invoice->dp_amount ?? 0 }};
    var dpMode       = '{{ $invoice->dp_percentage > 0 ? "percentage" : "nominal" }}';
    var rowIdx = {{ $invoice->items->count() }};

    if ($.fn.select2) { $('.select2').select2(); }

    calculateAll();

    $(document).on('input', '.item-qty, .item-price', calculateAll);
    $('#ppn_mode, #is_pph23').on('change', calculateAll);
    $('#dp_mode, #dp_percentage, #dp_amount_input').on('input change', calculateAll);

    // Toggle DP mode groups
    $('#dp_mode').on('change', function() {
        dpMode = $(this).val();
        if (dpMode === 'percentage') {
            $('#dp-pct-group').show();
            $('#dp-nom-group').hide();
        } else {
            $('#dp-pct-group').hide();
            $('#dp-nom-group').show();
        }
        calculateAll();
    });

    // Discount modal
    $('#btn-discount').on('click', function() {
        $('#modal-discount-mode').val(discountMode).trigger('change');
        $('#modal-discount-nominal').val(discountAmt);
        $('#modal-discount-pct').val(discountPct);
        $('#modal-discount').modal('show');
    });
    $('#modal-discount-mode').on('change', function() {
        if ($(this).val()==='percentage') { $('#modal-disc-nom-group').hide(); $('#modal-disc-pct-group').show(); }
        else { $('#modal-disc-nom-group').show(); $('#modal-disc-pct-group').hide(); }
    });
    $('#btn-apply-discount').on('click', function() {
        discountMode = $('#modal-discount-mode').val();
        discountPct  = parseFloat($('#modal-discount-pct').val())||0;
        discountAmt  = parseFloat($('#modal-discount-nominal').val())||0;
        $('#discount_mode').val(discountMode);
        $('#discount_percentage').val(discountPct);
        $('#discount_amount').val(discountAmt);
        $('#modal-discount').modal('hide');
        calculateAll();
    });

    function calculateAll() {
        var subtotal = 0;
        $('.item-qty').each(function() {
            var row   = $(this).closest('tr');
            var qty   = parseFloat($(this).val()) || 0;
            var price = parseFloat(row.find('.item-price').val()) || 0;
            var sub   = qty * price;
            row.find('.item-subtotal').val('Rp ' + fmt(sub));
            subtotal += sub;
        });
        var disc      = discountMode === 'percentage' ? subtotal * discountPct / 100 : discountAmt;
        var afterDisc = subtotal - disc;

        // DP (hanya PROFORMA) - sama seperti create: DP dari afterDisc
        var dpCalculated = 0;
        if (invoiceType === 'PROFORMA') {
            if (dpMode === 'percentage') {
                dpCalculated = afterDisc * ((parseFloat($('#dp_percentage').val().replace(/,/g,'.'))||0) / 100);
                dpPct = parseFloat($('#dp_percentage').val().replace(/,/g,'.'))||0;
            } else {
                dpCalculated = parseFloat($('#dp_amount_input').val().replace(/,/g,'.'))||0;
                dpAmt = parseFloat($('#dp_amount_input').val().replace(/,/g,'.'))||0;
            }
            if (dpCalculated <= 0) {
                dpCalculated = afterDisc;
                dpPct = 100;
                dpMode = 'percentage';
            }
            // Normalisasi decimal: 50,00 -> 50
            dpPct = Math.floor(dpPct);
            dpAmt = Math.floor(dpCalculated);
            $('#dp_percentage').val(dpPct);
            $('#dp_amount_input').val(dpAmt);
        }

        // PPN pada dasar DP (sama seperti create)
        var isPpn     = $('#ppn_mode').val() === 'ppn';
        var ppn       = isPpn && invoiceType === 'PROFORMA' ? dpCalculated * ppnRate / 100 : (isPpn ? afterDisc * ppnRate / 100 : 0);

        var isPph23   = $('#is_pph23').is(':checked');
        var pph23     = isPph23 && invoiceType === 'PROFORMA' ? dpCalculated * pph23Rate / 100 : (isPph23 ? afterDisc * pph23Rate / 100 : 0);

        // Grand Total = DP + PPN - PPh23 (sama seperti create)
        var grand     = invoiceType === 'PROFORMA' ? (dpCalculated + ppn - pph23) : (afterDisc + ppn - pph23);

        $('#subtotal-display').text('Rp ' + fmt(subtotal));
        if (disc > 0) {
            $('#row-discount').show();
            $('#discount-label-pct').text(discountMode==='percentage' ? '('+discountPct+'%)' : '');
            $('#sum-discount').text('- Rp ' + fmt(disc));
        } else { $('#row-discount').hide(); }
        $('#sum-after-discount').text('Rp ' + fmt(afterDisc));
        if (isPpn) { $('#row-ppn').show(); $('#ppn-display').text('Rp ' + fmt(ppn)); } else { $('#row-ppn').hide(); }
        if (isPph23) { $('#row-pph23').show(); $('#pph23-display').text('- Rp ' + fmt(pph23)); } else { $('#row-pph23').hide(); }
        $('#grand-display').html('<strong>Rp ' + fmt(grand) + '</strong>');
        if (invoiceType === 'PROFORMA') {
            $('#row-dp').show();
            var dpLabel = dpMode === 'percentage' ? '(' + dpPct + '%)' : '';
            $('#dp-pct-label').text(dpLabel);
            $('#sum-dp').text('Rp ' + fmt(dpCalculated));
        } else {
            $('#row-dp').hide();
        }
    }

    function fmt(val) { return parseFloat(val||0).toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 0}); }

    $('#btn-add-row').on('click', function() {
        $('#items-body').append('<tr><td><input type="text" name="items['+rowIdx+'][description]" class="form-control input-sm" placeholder="Deskripsi item" required><input type="hidden" name="items['+rowIdx+'][netto]" value="0"></td><td class="text-center">-</td><td><input type="number" name="items['+rowIdx+'][qty]" class="form-control input-sm item-qty" value="1" step="any" min="0" required></td><td><input type="number" name="items['+rowIdx+'][price]" class="form-control input-sm item-price" value="0" step="any" required></td><td><input type="text" class="form-control input-sm item-subtotal" readonly></td><td class="text-center"><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i></button></td></tr>');
        rowIdx++; calculateAll();
    });

    $(document).on('click', '.btn-remove-row', function() {
        if ($('#items-body tr').length <= 1) { Swal.fire('Peringatan','Minimal harus ada 1 item.','warning'); return; }
        $(this).closest('tr').remove(); calculateAll();
    });

    $('#form-edit').on('submit', function() {
        $('#btn-save').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
    });

    // Cek keunikan No. Invoice langsung ke database (kecuali invoice ini sendiri)
    function checkInvoiceNoUnique() {
        var val = $.trim($('#invoice_no').val());
        var $err = $('#invoice-no-error');
        if (!val) { $err.hide(); $('#btn-save').prop('disabled', false); return; }
        $.get("{{ url('portal/invoices/check-no') }}", { invoice_no: val, id: {{ $invoice->id }} }).done(function(res) {
            if (res.exists) {
                $err.text('No. Invoice "' + val + '" sudah digunakan oleh invoice lain. Gunakan nomor lain.');
                $err.show();
                $('#btn-save').prop('disabled', true);
            } else {
                $err.hide();
                $('#btn-save').prop('disabled', false);
            }
        });
    }
    $('#invoice_no').on('blur change', checkInvoiceNoUnique);
    checkInvoiceNoUnique();
});
</script>
@endpush

