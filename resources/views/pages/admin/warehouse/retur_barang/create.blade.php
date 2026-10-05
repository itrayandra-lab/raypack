@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .table-bordered>thead>tr>th {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 32px; padding-left: 12px; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 32px; }
.step-badge {
    display: inline-flex; align-items: center; justify-content: center;
    width: 28px; height: 28px; border-radius: 50%;
    background: #337ab7; color: #fff; font-weight: 700; font-size: 13px;
    margin-right: 8px; flex-shrink: 0;
}
.step-title { font-size: 15px; font-weight: 600; color: #333; display: flex; align-items: center; margin-bottom: 16px; }
.info-box-po { background: #f0f7ff; border: 1px solid #b8d4f0; border-radius: 6px; padding: 12px 16px; margin-bottom: 16px; font-size: 13px; }
.info-box-po .info-row { display: flex; gap: 24px; flex-wrap: wrap; }
.info-box-po .info-item strong { color: #555; font-size: 11px; text-transform: uppercase; display: block; }
.info-box-po .info-item span { font-size: 14px; font-weight: 600; color: #222; }
.table > tbody > tr > td { vertical-align: middle; }
.item-row-disabled { background: #f9f9f9; opacity: 0.6; }
.batch-row { display: flex; align-items: center; gap: 6px; margin-bottom: 4px; padding: 3px 0; border-bottom: 1px dashed #eee; }
.batch-row:last-child { border-bottom: none; margin-bottom: 0; }
.batch-label { white-space: nowrap; font-size: 11px; flex-shrink: 0; }
.batch-input { max-width: 120px; flex-shrink: 0; }
.batch-input .form-control { height: 26px; padding: 2px 4px; font-size: 11px; }
.batch-input .input-group-addon { padding: 2px 6px; font-size: 11px; }
</style>
@endpush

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

                    {{-- STEP 1: Pilih PO --}}
                    <div class="step-title">
                        <span class="step-badge">1</span> Pilih Pesanan Pembelian (PO)
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Pesanan Pembelian <span class="text-danger">*</span></label>
                                <select name="procurement_order_id" id="select-po" class="form-control" required style="width:100%">
                                    <option value="">-- Pilih No. PO --</option>
                                    @foreach($pos as $po)
                                        <option value="{{ $po->id }}"
                                            data-supplier="{{ $po->supplier?->full_name ?? '-' }}"
                                            data-date="{{ \Carbon\Carbon::parse($po->po_date)->format('d/m/Y') }}"
                                            data-status="{{ $po->status }}"
                                            {{ (old('procurement_order_id', $selectedPoId) ?? '') == $po->id ? 'selected' : '' }}>
                                            {{ $po->po_number }} — {{ $po->supplier?->full_name ?? '-' }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted"><i class="fa fa-info-circle"></i> Hanya PO yang sudah diterima (Partial/Received) yang bisa diretur</small>
                            </div>
                        </div>
                    </div>

                    {{-- Info PO (muncul setelah pilih PO) --}}
                    <div id="po-info-box" class="info-box-po" style="display:none">
                        <div class="info-row">
                            <div class="info-item">
                                <strong>No. PO</strong>
                                <span id="info-po-number">-</span>
                            </div>
                            <div class="info-item">
                                <strong>Supplier</strong>
                                <span id="info-supplier">-</span>
                            </div>
                            <div class="info-item">
                                <strong>Tanggal PO</strong>
                                <span id="info-date">-</span>
                            </div>
                            <div class="info-item">
                                <strong>Status</strong>
                                <span id="info-status">-</span>
                            </div>
                        </div>
                    </div>

                    <hr>

                    {{-- STEP 2: Detail Retur --}}
                    <div class="step-title">
                        <span class="step-badge">2</span> Informasi Retur
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Retur <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_retur" class="form-control"
                                    value="{{ old('tanggal_retur', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>No. Invoice Retur</label>
                                <input type="text" name="no_invoice_retur" class="form-control"
                                    value="{{ old('no_invoice_retur') }}"
                                    placeholder="Contoh: INV-RETUR-001">
                                <small class="text-muted">Nomor dokumen retur dari supplier (opsional)</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Alasan Retur <span class="text-danger">*</span></label>
                                <textarea name="alasan" class="form-control" rows="3" required
                                    placeholder="Contoh: Barang rusak, tidak sesuai spesifikasi, kelebihan pengiriman...">{{ old('alasan') }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan Tambahan</label>
                                <textarea name="catatan" class="form-control" rows="3"
                                    placeholder="Catatan lainnya (opsional)...">{{ old('catatan') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr>

                    {{-- STEP 3: Item --}}
                    <div class="step-title">
                        <span class="step-badge">3</span> Pilih Item yang Diretur
                    </div>

                    <div id="items-container">
                        <div id="no-po-msg" class="alert alert-info">
                            <i class="fa fa-arrow-up"></i> Pilih PO di langkah 1 terlebih dahulu untuk melihat daftar item.
                        </div>
                        <div class="table-responsive" id="items-table-wrapper" style="display:none">
                            <table class="table table-bordered" id="items-table">
                                <thead class="bg-primary" style="background-color:#337ab7; color:#fff;">
                                    <tr>
                                        <th width="5%" class="text-center">
                                            <input type="checkbox" id="check-all" checked title="Pilih/Hapus Semua">
                                        </th>
                                        <th width="30%">Nama Item</th>
                                        <th width="12%" class="text-center">Qty Diterima</th>
                                        <th width="10%" class="text-center">Satuan</th>
                                        <th width="30%">Stok Batch & Qty Retur <span class="text-danger">*</span></th>
                                        <th width="15%">Alasan Spesifik Item</th>
                                    </tr>
                                </thead>
                                <tbody id="items-body"></tbody>
                            </table>
                            <small class="text-muted"><i class="fa fa-info-circle"></i> Hilangkan centang pada item yang tidak ingin diretur.</small>
                        </div>
                    </div>

                    <div style="margin-top:20px">
                        <a href="{{ route('warehouse.retur-barang.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-warning" id="btn-submit" disabled>
                            <i class="fa fa-save"></i> Simpan Retur
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {

    // Init Select2 untuk PO
    $('#select-po').select2({
        placeholder: '-- Pilih No. PO --',
        allowClear: true,
        language: { noResults: function() { return "Tidak ada PO ditemukan"; } }
    });

    // Saat PO dipilih
    $('#select-po').on('change', function () {
        const poId = $(this).val();
        const selected = $(this).find('option:selected');

        if (!poId) {
            $('#po-info-box').hide();
            $('#no-po-msg').show();
            $('#items-table-wrapper').hide();
            $('#btn-submit').prop('disabled', true);
            return;
        }

        // Tampilkan info PO
        $('#info-po-number').text(selected.text().split(' — ')[0]);
        $('#info-supplier').text(selected.data('supplier'));
        $('#info-date').text(selected.data('date'));
        $('#info-status').text(selected.data('status'));
        $('#po-info-box').show();

        // Load items
        $.get("{{ route('warehouse.retur-barang.po-items') }}", { po_id: poId }, function (res) {
            const tbody = $('#items-body').empty();

            res.items.forEach(function (item, idx) {
                const qtyReceived = parseFloat(item.qty_received);
                const qtyDisplay = qtyReceived % 1 === 0 ? qtyReceived.toFixed(0) : qtyReceived.toString().replace(/\.?0+$/, '');

                let batchHtml = '';
                if (item.stocks && item.stocks.length > 0) {
                    batchHtml = '';
                    item.stocks.forEach(function (s, si) {
                        const batchQty = parseFloat(s.qty_total);
                        const batchDisplay = batchQty % 1 === 0 ? batchQty.toFixed(0) : batchQty.toString().replace(/\.?0+$/, '');
                        batchHtml += `
                            <div class="batch-row">
                                <small class="batch-label"><strong>${s.batch_number}</strong> (${batchDisplay} ${s.uom_symbol})</small>
                                <div class="input-group input-group-sm batch-input">
                                    <input type="number" name="items[${idx}][stocks][${si}][qty_retur]"
                                        class="form-control text-right batch-qty"
                                        min="0" step="0.001"
                                        max="${batchDisplay}"
                                        value="${batchDisplay}">
                                    <input type="hidden" name="items[${idx}][stocks][${si}][stock_id]" value="${s.id}">
                                    <span class="input-group-addon">${s.uom_symbol}</span>
                                </div>
                            </div>
                        `;
                    });
                } else {
                    const qtyValue = qtyReceived % 1 === 0 ? qtyReceived.toFixed(0) : qtyReceived.toString().replace(/0+$/, '');
                    batchHtml = `
                        <small class="text-muted">Belum masuk stok</small>
                        <div class="input-group input-group-sm" style="max-width:130px; margin:4px auto 0;">
                            <input type="number" name="items[${idx}][stocks][0][qty_retur]"
                                class="form-control text-right"
                                min="0.001" step="0.001"
                                max="${item.qty_received}"
                                value="${qtyValue}">
                            <input type="hidden" name="items[${idx}][stocks][0][stock_id]" value="">
                            <span class="input-group-addon">${item.uom_symbol}</span>
                        </div>
                    `;
                }

                tbody.append(`
                    <tr id="row-${idx}">
                        <td class="text-center">
                            <input type="checkbox" class="item-check" data-idx="${idx}" checked>
                        </td>
                        <td>
                            <strong>${item.item_name}</strong>
                            <input type="hidden" name="items[${idx}][procurement_order_item_id]" value="${item.id}">
                        </td>
                        <td class="text-center">
                            <strong class="text-success">${qtyDisplay}</strong>
                        </td>
                        <td class="text-center text-muted">${item.uom_symbol}</td>
                        <td class="text-center">${batchHtml}</td>
                        <td>
                            <input type="text" name="items[${idx}][alasan_item]"
                                class="form-control input-sm"
                                placeholder="Alasan spesifik (opsional)">
                        </td>
                    </tr>
                `);
            });

            $('#no-po-msg').hide();
            $('#items-table-wrapper').show();
            $('#btn-submit').prop('disabled', false);
        });
    });

    // Check all
    $('#check-all').on('change', function () {
        const checked = $(this).is(':checked');
        $('.item-check').prop('checked', checked).trigger('change');
    });

    // Auto-select dari query param (?po_id=...) — dipanggil SETELAH semua handler terdaftar
    if ($('#select-po').val()) {
        $('#select-po').trigger('change');
    }

    // Toggle item row
    $(document).on('change', '.item-check', function () {
        const idx = $(this).data('idx');
        const row = $(`#row-${idx}`);
        const isChecked = $(this).is(':checked');

        if (isChecked) {
            row.removeClass('item-row-disabled');
            row.find('input[type=number], input[type=text], input[type=hidden], select').each(function () {
                if ($(this).data('saved-name')) {
                    $(this).attr('name', $(this).data('saved-name'));
                }
            });
        } else {
            row.addClass('item-row-disabled');
            row.find('input[type=number], input[type=text], input[type=hidden], select').each(function () {
                $(this).data('saved-name', $(this).attr('name'));
                $(this).removeAttr('name');
            });
        }
    });
});
</script>
@endpush
