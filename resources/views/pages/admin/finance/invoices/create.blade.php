@extends('layouts.admin.app')
@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-file-text-o"></i> Buat Invoice
                    @if($po)
                        dari PO: <strong>{{ $po->po_number }}</strong>
                    @endif
                </h3>
                <div class="pull-right" style="margin-top: -25px;">
                    <a href="{{ route('invoices.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>

            <div class="panel-body">

                {{-- Step 1: Pilih PO --}}
                <div class="form-group">
                    <label><strong>Pilih Purchase Order <span class="text-danger">*</span></strong></label>
                    <select id="select-po" class="form-control select2" style="width:100%;">
                        <option value="">-- Pilih PO --</option>
                        @foreach($pos as $p)
                            <option value="{{ $p->id }}"
                                {{ ($po && $po->id == $p->id) ? 'selected' : '' }}>
                                {{ $p->po_number }} — {{ $p->supplier->supplier_name ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Loading indicator --}}
                <div id="po-loading" style="display:none;" class="text-center text-muted" style="padding:20px;">
                    <i class="fa fa-spinner fa-spin"></i> Memuat data PO...
                </div>

                {{-- Form area (loaded after PO selected) --}}
                <div id="invoice-form-area" style="{{ $po ? '' : 'display:none;' }}">
                    @if($po)
                        @include('pages.admin.finance.invoices._form', [
                            'po'               => $po,
                            'existingProformas' => $existingProformas,
                            'totalDpPaid'      => $totalDpPaid,
                            'bankAccounts'     => $bankAccounts,
                            'taxes'            => $taxes,
                            'defaultTaxId'     => $defaultTaxId,
                            'companies'        => $companies,
                        ])
                    @endif
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    if ($.fn.select2) {
        $('#select-po').select2({ placeholder: '-- Pilih PO --' });
    }

    @if($po)
    initForm({{ $po->id }});
    @endif

    $('#select-po').on('change', function() {
        var poId = $(this).val();
        if (!poId) {
            $('#invoice-form-area').hide().html('');
            return;
        }
        $('#po-loading').show();
        $('#invoice-form-area').hide();

        window.location.href = "{{ route('invoices.create') }}?po_id=" + poId;
    });

    function initForm(poId) {
        // init select2 inside form
        if ($.fn.select2) { $('.select2-form').select2(); }
        calculateAll();
        bindFormEvents();
    }

    function bindFormEvents() {
        $('#type').off('change').on('change', function() { toggleSections(); calculateAll(); });
        toggleSections();

        $('#dp_mode').off('change').on('change', function() {
            if ($(this).val() === 'percentage') {
                $('#dp-pct-group').show(); $('#dp-nom-group').hide();
            } else {
                $('#dp-pct-group').hide(); $('#dp-nom-group').show();
            }
            calculateAll();
        });

        $(document).off('input.inv').on('input.inv', '.item-qty, .item-price, #dp_percentage, #dp_amount', calculateAll);
        $('#tax_attribute_id').off('change.inv').on('change.inv', calculateAll);

        $('#form-generate').off('submit').on('submit', function(e) {
            e.preventDefault();
            var btn = $('#btn-submit');
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    if (res.success) {
                        Swal.fire({ title: 'Berhasil!', text: res.message, icon: 'success', confirmButtonText: 'Lihat Invoice' })
                            .then(function() { window.location.href = res.redirect; });
                    } else {
                        Swal.fire('Gagal!', res.message || 'Terjadi kesalahan.', 'error');
                        btn.prop('disabled', false).html('<i class="fa fa-check"></i> Simpan Invoice');
                    }
                },
                error: function(err) {
                    var msg = err.responseJSON?.message || Object.values(err.responseJSON?.errors || {}).flat().join('\n') || 'Terjadi kesalahan.';
                    Swal.fire('Gagal!', msg, 'error');
                    btn.prop('disabled', false).html('<i class="fa fa-check"></i> Simpan Invoice');
                }
            });
        });
    }

    function toggleSections() {
        var type = $('#type').val();
        if (type === 'PROFORMA') {
            $('#proforma-section').show(); $('#final-section').hide(); $('#dp-summary-row').show();
            $('#type-hint').html('<i class="fa fa-lightbulb-o"></i> Proforma = tagih uang muka (DP).');
            $('#btn-label').text('Simpan Proforma Invoice');
        } else {
            $('#proforma-section').hide(); $('#final-section').show(); $('#dp-summary-row').hide();
            $('#type-hint').html('<i class="fa fa-lightbulb-o"></i> Invoice Final = tagih pelunasan setelah barang dikirim.');
            $('#btn-label').text('Simpan Invoice Final');
        }
    }

    function calculateAll() {
        var subtotal = 0;
        $('.item-qty').each(function() {
            var row = $(this).closest('tr');
            var qty   = parseFloat($(this).val()) || 0;
            var price = parseFloat(row.find('.item-price').val()) || 0;
            var sub   = qty * price;
            row.find('.item-subtotal').val(fmt(sub));
            subtotal += sub;
        });

        var taxRate = 0;
        var taxText = $('#tax_attribute_id option:selected').text();
        var match = taxText.match(/(\d+)%/);
        if (match) taxRate = parseInt(match[1]);

        var type = $('#type').val();
        var totalDpPaid = parseFloat($('#total-dp-paid').val() || 0);

        if (type === 'PROFORMA') {
            var dpMode = $('#dp_mode').val();
            var dpAmount = dpMode === 'percentage'
                ? subtotal * ((parseFloat($('#dp_percentage').val()) || 0) / 100)
                : (parseFloat($('#dp_amount').val()) || 0);
            var taxOnDp  = taxRate > 0 ? dpAmount * taxRate / 100 : 0;
            var grand    = dpAmount + taxOnDp;

            $('#subtotal-display').text(fmt(subtotal));
            $('#dp-preview').text('Rp ' + fmt(dpAmount));
            if (taxRate > 0) { $('#ppn-row').show(); $('#ppn-label').text('PPN (' + taxRate + '%) atas DP'); $('#ppn-display').text(fmt(taxOnDp)); }
            else { $('#ppn-row').hide(); }
            $('#dp-total-display').text(fmt(dpAmount));
            $('#grand-display').text(fmt(grand));
        } else {
            var taxAmount = taxRate > 0 ? subtotal * taxRate / 100 : 0;
            var grand     = subtotal + taxAmount;
            var sisa      = Math.max(0, grand - totalDpPaid);

            $('#subtotal-display').text(fmt(subtotal));
            if (taxRate > 0) { $('#ppn-row').show(); $('#ppn-label').text('PPN (' + taxRate + '%)'); $('#ppn-display').text(fmt(taxAmount)); }
            else { $('#ppn-row').hide(); }
            $('#grand-display').text(fmt(grand));
            $('#sisa-tagihan-display').text('Rp ' + fmt(sisa));
        }
    }

    function fmt(val) {
        return val.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
});
</script>
@endpush
