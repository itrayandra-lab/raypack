@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <form action="{{ route('purchase-requests.update', $purchaseRequest->id) }}" method="POST" id="pr-form">
            @csrf
            @method('PUT')
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ $page }} — {{ $purchaseRequest->request_number }}</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal Request <span class="text-danger">*</span></label>
                                <input type="date" name="request_date" class="form-control"
                                       value="{{ $purchaseRequest->request_date->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tujuan <span class="text-danger">*</span></label>
                                <select name="submission_type" class="form-control">
                                    <option value="warehouse" {{ $purchaseRequest->stage === 'warehouse' ? 'selected' : '' }}>Cek Gudang</option>
                                    <option value="purchasing" {{ $purchaseRequest->stage === 'purchasing' ? 'selected' : '' }}>Langsung ke Purchasing</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="note" class="form-control" rows="2">{{ $purchaseRequest->note }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h4>Item yang Diminta</h4>
                    <table class="table table-bordered" id="items-table">
                        <thead>
                            <tr>
                                <th width="15%">Jenis Barang</th>
                                <th width="23%">Nama Barang</th>
                                <th width="18%">Supplier (Opsional)</th>
                                <th width="8%">Qty</th>
                                <th width="10%">Satuan</th>
                                <th width="11%">Tgl Dibutuhkan</th>
                                <th width="10%">Catatan</th>
                                <th width="5%">
                                    <button type="button" class="btn btn-success btn-xs" id="add-row">
                                        <i class="fa fa-plus"></i>
                                    </button>
                                </th>
                            </tr>
                        </thead>
                        <tbody id="items-body"></tbody>
                    </table>
                </div>
                <div class="panel-footer text-right">
                    <a href="{{ route('purchase-requests.show', $purchaseRequest->id) }}" class="btn btn-default">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Update</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    window.existingItems = @json($itemsData);
</script>

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container { width: 100% !important; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    let rowIdx = 0;
    const searchUrl = "{{ route('purchase-requests.search-items') }}";

    const uomOptions = '<option value="">--</option>' +
        @foreach($uoms as $uom)
        '<option value="{{ $uom->id }}">{{ $uom->symbol }}</option>' +
        @endforeach
        '';

    const supplierOptions = '<option value="">-- Pilih Supplier (Opsional) --</option>' +
        @foreach($suppliers as $supplier)
        '<option value="{{ $supplier->id }}">{{ $supplier->prefix ? $supplier->prefix . ' ' . $supplier->supplier_name : $supplier->supplier_name }}</option>' +
        @endforeach
        '';

    function buildRow(idx) {
        return '<tr data-idx="' + idx + '">' +
            '<td>' +
                '<select name="items[' + idx + '][item_type]" class="form-control item-type-select" required>' +
                    '<option value="">-- Pilih --</option>' +
                    '<option value="INGREDIENT">Bahan Baku</option>' +
                    '<option value="PACKAGING">Kemasan</option>' +
                    '<option value="OTHER">Lainnya</option>' +
                '</select>' +
            '</td>' +
            '<td class="item-name-cell">' +
                '<input type="text" name="items[' + idx + '][item_name]" class="form-control item-name-text" placeholder="Nama barang...">' +
                '<input type="hidden" name="items[' + idx + '][item_id]" class="item-id-hidden">' +
                '<select class="form-control item-select2" style="display:none;width:100%"></select>' +
            '</td>' +
            '<td><select name="items[' + idx + '][supplier_id]" class="form-control supplier-select2">' + supplierOptions + '</select></td>' +
            '<td><input type="number" name="items[' + idx + '][quantity]" class="form-control" value="1" min="0.0001" step="any" required></td>' +
            '<td><select name="items[' + idx + '][uom_id]" class="form-control uom-select2" required>' + uomOptions + '</select></td>' +
            '<td><input type="date" name="items[' + idx + '][required_date]" class="form-control"></td>' +
            '<td><input type="text" name="items[' + idx + '][note]" class="form-control" placeholder="Catatan..."></td>' +
            '<td><button type="button" class="btn btn-danger btn-xs remove-row"><i class="fa fa-trash"></i></button></td>' +
        '</tr>';
    }

    function initSelect2(row, type) {
        const sel = row.find('.item-select2');
        if (sel.data('select2')) sel.select2('destroy');

        sel.select2({
            placeholder: type === 'INGREDIENT' ? 'Cari bahan baku...' : 'Cari kemasan...',
            allowClear: true,
            minimumInputLength: 0,
            ajax: {
                url: searchUrl,
                dataType: 'json',
                delay: 250,
                data: function (params) { return { type: type, q: params.term || '' }; },
                processResults: function (data) { return { results: data.results }; }
            }
        });

        sel.on('select2:select', function (e) {
            const d = e.params.data;
            row.find('.item-id-hidden').val(d.id);
            row.find('.item-name-text').val(d.text);
        });

        sel.on('select2:clear', function () {
            row.find('.item-id-hidden').val('');
            row.find('.item-name-text').val('');
        });
    }

    function handleTypeChange(row, skipReset) {
        const type = row.find('.item-type-select').val();
        const textInput = row.find('.item-name-text');
        const sel = row.find('.item-select2');

        if (!skipReset) {
            textInput.val('');
            row.find('.item-id-hidden').val('');
        }

        if (type === 'INGREDIENT' || type === 'PACKAGING') {
            textInput.hide();
            sel.show();
            initSelect2(row, type);
        } else {
            sel.hide();
            if (sel.data('select2')) sel.select2('destroy');
            textInput.show();
        }
    }

    function addRow(data) {
        const idx = rowIdx++;
        const newRow = $(buildRow(idx));
        $('#items-body').append(newRow);

        // Init uom select2
        newRow.find('.uom-select2').select2({ placeholder: 'Pilih satuan...', allowClear: true });
        
        // Init supplier select2
        newRow.find('.supplier-select2').select2({ placeholder: 'Pilih supplier (opsional)...', allowClear: true });

        if (data) {
            // Pre-populate existing item
            newRow.find('.item-type-select').val(data.item_type);
            newRow.find('[name="items[' + idx + '][quantity]"]').val(data.quantity);
            newRow.find('.uom-select2').val(data.uom_id).trigger('change');
            newRow.find('.supplier-select2').val(data.supplier_id || '').trigger('change');
            newRow.find('[name="items[' + idx + '][required_date]"]').val(data.required_date || '');
            newRow.find('[name="items[' + idx + '][note]"]').val(data.note || '');

            const type = data.item_type;
            if (type === 'INGREDIENT' || type === 'PACKAGING') {
                handleTypeChange(newRow, true);

                if (data.item_id && data.item_name) {
                    // Inject existing option into select2
                    const sel = newRow.find('.item-select2');
                    const opt = new Option(data.item_name, data.item_id, true, true);
                    sel.append(opt).trigger('change');
                    newRow.find('.item-id-hidden').val(data.item_id);
                    newRow.find('.item-name-text').val(data.item_name);
                }
            } else {
                handleTypeChange(newRow, true);
                newRow.find('.item-name-text').val(data.item_name || '');
            }
        }

        return newRow;
    }

    // Load existing items
    (window.existingItems || []).forEach(function (item) { addRow(item); });

    // If no items, add empty row
    if (!window.existingItems || window.existingItems.length === 0) addRow(null);

    $('#add-row').on('click', function () { addRow(null); });

    $(document).on('change', '.item-type-select', function () {
        handleTypeChange($(this).closest('tr'), false);
    });

    $(document).on('click', '.remove-row', function () {
        if ($('#items-body tr').length > 1) $(this).closest('tr').remove();
    });

    $('#pr-form').on('submit', function (e) {
        e.preventDefault();

        $('#items-body tr').each(function () {
            const row = $(this);
            const type = row.find('.item-type-select').val();
            if (type === 'INGREDIENT' || type === 'PACKAGING') {
                const sel = row.find('.item-select2');
                const opt = sel.find('option:selected');
                if (opt.val()) {
                    row.find('.item-id-hidden').val(opt.val());
                    row.find('.item-name-text').val(opt.text());
                }
                row.find('.item-name-text').prop('disabled', false);
            }
        });

        const btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                window.location.href = res.redirect || "{{ route('purchase-requests.index') }}";
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Update');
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
