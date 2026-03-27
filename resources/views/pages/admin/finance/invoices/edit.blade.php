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
                            <div>{{ $invoice->po->supplier->supplier_name ?? '-' }}</div>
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
                        <div class="col-md-3">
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
                                <select name="tax_attribute_id" id="tax_attribute_id" class="form-control">
                                    <option value="">Non PPN</option>
                                    @foreach($taxes as $tax)
                                        <option value="{{ $tax->id }}" {{ $invoice->tax_attribute_id == $tax->id ? 'selected' : '' }}>
                                            {{ $tax->name }}
                                        </option>
                                    @endforeach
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
                                    <th width="130">Qty</th>
                                    <th width="150">Harga/Satuan</th>
                                    <th width="150">Subtotal</th>
                                    <th width="50"></th>
                                </tr>
                            </thead>
                            <tbody id="items-body">
                                @foreach($invoice->items as $idx => $item)
                                <tr>
                                    <td>
                                        <input type="hidden" name="items[{{ $idx }}][description]" value="{{ $item->description }}">
                                        <input type="hidden" name="items[{{ $idx }}][netto]" value="{{ $item->netto }}">
                                        <strong>{{ $item->description }}</strong>
                                        @if($item->netto)
                                            <br><small class="text-muted">{{ number_format($item->netto, 2) }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $item->netto ? number_format($item->netto, 2) : '-' }}</td>
                                    <td>
                                        <input type="number" name="items[{{ $idx }}][qty]"
                                            class="form-control input-sm item-qty"
                                            value="{{ $item->qty }}" step="any" min="0" required>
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
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-right">Subtotal</th>
                                    <th><span id="subtotal-display">-</span></th>
                                    <th></th>
                                </tr>
                                <tr id="ppn-row">
                                    <th colspan="3" class="text-right text-muted" id="ppn-label">PPN</th>
                                    <th class="text-muted"><span id="ppn-display">-</span></th>
                                    <th></th>
                                </tr>
                                <tr class="active">
                                    <th colspan="3" class="text-right">Grand Total</th>
                                    <th class="text-primary" style="font-size:15px;"><span id="grand-display">-</span></th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <button type="button" class="btn btn-default btn-sm" id="btn-add-row">
                        <i class="fa fa-plus"></i> Tambah Item
                    </button>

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
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    if ($.fn.select2) { $('.select2').select2(); }

    calculateAll();

    $(document).on('input', '.item-qty, .item-price', calculateAll);
    $('#tax_attribute_id').on('change', calculateAll);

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

        var taxAmount = taxRate > 0 ? (subtotal * taxRate / 100) : 0;
        var grand = subtotal + taxAmount;

        $('#subtotal-display').text(fmt(subtotal));
        if (taxRate > 0) {
            $('#ppn-row').show();
            $('#ppn-label').text('PPN (' + taxRate + '%)');
            $('#ppn-display').text(fmt(taxAmount));
        } else {
            $('#ppn-row').hide();
        }
        $('#grand-display').text(fmt(grand));
    }

    function fmt(val) {
        return 'Rp ' + val.toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 0});
    }

    // Add row
    var rowIdx = {{ $invoice->items->count() }};
    $('#btn-add-row').on('click', function() {
        var html = `<tr>
            <td>
                <input type="text" name="items[${rowIdx}][description]" class="form-control input-sm" placeholder="Deskripsi item" required>
                <input type="hidden" name="items[${rowIdx}][netto]" value="0">
            </td>
            <td><input type="number" name="items[${rowIdx}][qty]" class="form-control input-sm item-qty" value="1" step="any" min="0" required></td>
            <td><input type="number" name="items[${rowIdx}][price]" class="form-control input-sm item-price" value="0" step="any" required></td>
            <td><input type="text" class="form-control input-sm item-subtotal" readonly></td>
            <td class="text-center"><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i></button></td>
        </tr>`;
        $('#items-body').append(html);
        rowIdx++;
        calculateAll();
    });

    // Remove row
    $(document).on('click', '.btn-remove-row', function() {
        if ($('#items-body tr').length <= 1) {
            Swal.fire('Peringatan', 'Minimal harus ada 1 item.', 'warning');
            return;
        }
        $(this).closest('tr').remove();
        calculateAll();
    });

    // Submit
    $('#form-edit').on('submit', function() {
        $('#btn-save').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
    });
});
</script>
@endpush
