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
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Request <span class="text-danger">*</span></label>
                                <input type="date" name="request_date" class="form-control"
                                       value="{{ $purchaseRequest->request_date->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-8">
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
                                <th width="20%">Jenis Barang</th>
                                <th width="28%">Nama Barang</th>
                                <th width="10%">Qty</th>
                                <th width="12%">Satuan</th>
                                <th width="13%">Tgl Dibutuhkan</th>
                                <th width="12%">Catatan</th>
                                <th width="5%">
                                    <button type="button" class="btn btn-success btn-xs" id="add-row">
                                        <i class="fa fa-plus"></i>
                                    </button>
                                </th>
                            </tr>
                        </thead>
                        <tbody id="items-body">
                            @foreach($purchaseRequest->items as $i => $item)
                                @include('pages.admin.purchasing.purchase_request._item_row', ['index' => $i, 'item' => $item])
                            @endforeach
                        </tbody>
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

@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    let rowIdx = {{ $purchaseRequest->items->count() }};

    function initRow(row) {
        row.find('.select2-item-type').select2({ placeholder: 'Pilih Jenis', allowClear: true });
    }

    $('#items-body tr').each(function () { initRow($(this)); });

    $('#add-row').on('click', function () {
        const idx = rowIdx++;
        const html = `<tr>
            <td>
                <select name="items[${idx}][item_type]" class="form-control select2-item-type" required style="width:100%">
                    <option value="">-- Pilih --</option>
                    <option value="INGREDIENT">Bahan Baku</option>
                    <option value="PACKAGING">Kemasan</option>
                    <option value="SPAREPART">Sparepart</option>
                    <option value="OTHER">Lainnya</option>
                </select>
            </td>
            <td><input type="text" name="items[${idx}][item_name]" class="form-control" placeholder="Nama barang..."></td>
            <td><input type="number" name="items[${idx}][quantity]" class="form-control" value="1" min="0.0001" step="any" required></td>
            <td>
                <select name="items[${idx}][uom_id]" class="form-control" required>
                    <option value="">--</option>
                    @foreach($uoms as $uom)
                        <option value="{{ $uom->id }}">{{ $uom->symbol }}</option>
                    @endforeach
                </select>
            </td>
            <td><input type="date" name="items[${idx}][required_date]" class="form-control"></td>
            <td><input type="text" name="items[${idx}][note]" class="form-control" placeholder="Catatan..."></td>
            <td><button type="button" class="btn btn-danger btn-xs remove-row"><i class="fa fa-trash"></i></button></td>
        </tr>`;
        const newRow = $(html);
        $('#items-body').append(newRow);
        initRow(newRow);
    });

    $(document).on('click', '.remove-row', function () {
        if ($('#items-body tr').length > 1) $(this).closest('tr').remove();
    });

    $('#pr-form').on('submit', function (e) {
        e.preventDefault();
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
