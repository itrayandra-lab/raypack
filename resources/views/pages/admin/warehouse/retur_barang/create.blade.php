@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-undo"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <form action="{{ route('warehouse.retur-barang.store') }}" method="POST" id="form-retur">
                    @csrf

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Pesanan Pembelian (PO) <span class="text-danger">*</span></label>
                                <select name="procurement_order_id" id="select-po" class="form-control" required>
                                    <option value="">Pilih PO...</option>
                                    @foreach($pos as $po)
                                        <option value="{{ $po->id }}"
                                            data-supplier="{{ $po->supplier?->full_name ?? '-' }}"
                                            {{ old('procurement_order_id') == $po->id ? 'selected' : '' }}>
                                            {{ $po->po_number }} — {{ $po->supplier?->full_name ?? '-' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Retur <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_retur" class="form-control"
                                    value="{{ old('tanggal_retur', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>No. Invoice Retur <span class="text-danger">*</span></label>
                                <input type="text" name="no_invoice_retur" class="form-control"
                                    value="{{ old('no_invoice_retur') }}"
                                    placeholder="No. dokumen retur ke supplier" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Alasan Retur <span class="text-danger">*</span></label>
                                <textarea name="alasan" class="form-control" rows="2" required
                                    placeholder="Jelaskan alasan retur barang...">{{ old('alasan') }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan Tambahan</label>
                                <textarea name="catatan" class="form-control" rows="2"
                                    placeholder="Catatan lainnya...">{{ old('catatan') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h4>Item yang Diretur</h4>
                    <div id="items-container">
                        <p class="text-muted" id="no-po-msg">Pilih PO terlebih dahulu untuk melihat item.</p>
                        <div class="table-responsive" id="items-table-wrapper" style="display:none">
                            <table class="table table-bordered" id="items-table">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Qty Diterima</th>
                                        <th>Satuan</th>
                                        <th>Qty Retur <span class="text-danger">*</span></th>
                                        <th>Alasan Item</th>
                                        <th>Sertakan?</th>
                                    </tr>
                                </thead>
                                <tbody id="items-body"></tbody>
                            </table>
                        </div>
                    </div>

                    <div style="margin-top:16px">
                        <a href="{{ route('warehouse.retur-barang.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-warning" id="btn-submit" disabled>
                            <i class="fa fa-undo"></i> Simpan Retur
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
$(document).ready(function () {
    $('#select-po').on('change', function () {
        const poId = $(this).val();
        if (!poId) {
            $('#no-po-msg').show();
            $('#items-table-wrapper').hide();
            $('#btn-submit').prop('disabled', true);
            return;
        }

        $.get("{{ route('warehouse.retur-barang.po-items') }}", { po_id: poId }, function (res) {
            const tbody = $('#items-body').empty();
            res.items.forEach(function (item, idx) {
                tbody.append(`
                    <tr>
                        <td>
                            ${item.item_name}
                            <input type="hidden" name="items[${idx}][procurement_order_item_id]" value="${item.id}">
                        </td>
                        <td class="text-right">${parseFloat(item.qty_received).toFixed(2)}</td>
                        <td>${item.uom_symbol}</td>
                        <td>
                            <input type="number" name="items[${idx}][qty_retur]"
                                class="form-control input-sm" min="0.001" step="0.001"
                                max="${item.qty_received}" style="width:100px"
                                value="${parseFloat(item.qty_received).toFixed(3)}">
                        </td>
                        <td>
                            <input type="text" name="items[${idx}][alasan_item]"
                                class="form-control input-sm" placeholder="Alasan spesifik..." style="width:180px">
                        </td>
                        <td class="text-center">
                            <input type="checkbox" class="item-check" data-idx="${idx}" checked>
                        </td>
                    </tr>
                `);
            });

            $('#no-po-msg').hide();
            $('#items-table-wrapper').show();
            $('#btn-submit').prop('disabled', false);
            updateItemNames();
        });
    });

    // Uncheck = hapus name attribute supaya tidak terkirim
    $(document).on('change', '.item-check', function () {
        const idx = $(this).data('idx');
        const row = $(this).closest('tr');
        if ($(this).is(':checked')) {
            row.find('input[data-name]').each(function () {
                $(this).attr('name', $(this).data('name'));
            });
        } else {
            row.find('input[type=number], input[type=text]').each(function () {
                $(this).data('name', $(this).attr('name'));
                $(this).removeAttr('name');
            });
        }
    });

    function updateItemNames() {
        // Sudah pakai index dari forEach, tidak perlu update
    }
});
</script>
@endpush
