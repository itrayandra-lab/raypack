@php
    $d = $delivery;
    $fmtQty = function ($v) {
        if ($v === null || $v === '') return '';
        $n = (float) $v;
        return number_format($n, $n == floor($n) ? 0 : 3, ',', '.');
    };
@endphp

@push('styles')
<style>
    .sj-items-wrap { position: relative; }
    .sj-items-wrap .table-responsive { overflow-x: auto; }
    .sj-items-wrap .table-responsive .dropdown-menu { position: absolute !important; z-index: 1055; }
    .sj-items-wrap #items-table { width: 100%; min-width: 950px; }
    .sj-items-wrap #items-table th { white-space: nowrap; }
    .sj-items-wrap #items-table th:nth-child(1) { width: 35px; }    /* No */
    .sj-items-wrap #items-table th:nth-child(2) { width: 210px; }   /* Nama Produk lebar */
    .sj-items-wrap #items-table th.na-th { width: 85px; }           /* No NA */
    .sj-items-wrap #items-table th.qtypo-th { width: 70px; }         /* Qty PO */
    .sj-items-wrap #items-table th:nth-child(5) { width: 65px; }    /* Qty */
    .sj-items-wrap #items-table th:nth-child(6) { width: 65px; }    /* Satuan */
    .sj-items-wrap #items-table th:nth-child(7) { width: 100px; }   /* No Batch */
    .sj-items-wrap #items-table th:nth-child(8) { width: 160px; }   /* Keterangan */
    .sj-items-wrap #items-table th:nth-child(9) { width: 85px; }    /* Aksi */
    .sj-items-wrap #product_select, .sj-items-wrap .manual-item-select { min-width: 200px; }

    /* Select2 selection tetap lebar kolom, tidak melebar mengikuti teks terpilih */
    .sj-items-wrap .select2-container { width: 100% !important; max-width: 100% !important; box-sizing: border-box; }
    .sj-items-wrap .select2-container--default .select2-selection--single { width: 100% !important; max-width: 100% !important; box-sizing: border-box; }
    .sj-items-wrap .select2-selection { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; box-sizing: border-box; }
    .sj-items-wrap .select2-selection__rendered { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; padding-right: 25px; display: block; box-sizing: border-box; }
    .sj-items-wrap .select2-dropdown { width: 100% !important; }
</style>
@endpush

<div class="panel panel-primary">
    <div class="panel-heading">
        <h3 class="panel-title"><i class="fa fa-cubes"></i> Daftar Barang</h3>
    </div>
    <div class="panel-body">
        <div class="row" style="margin-bottom:15px;">
            <div class="col-md-6 sj-picker-col">
                <select id="product_select" class="form-control">
                    <option value="">-- Cari / Pilih Produk --</option>
                </select>
            </div>
            <div class="col-md-3 sj-picker-col">
                <button type="button" id="btn-add-product" class="btn btn-success btn-block">
                    <i class="fa fa-plus"></i> Tambah Produk
                </button>
            </div>
            <div class="col-md-3">
                <button type="button" id="btn-add-manual" class="btn btn-warning btn-block">
                    <i class="fa fa-pencil"></i> Tambah Manual
                </button>
            </div>
        </div>

        <div class="sj-items-wrap">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="items-table" style="width:100%;">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th class="nama-produk-th">Nama Produk</th>
                        <th class="na-th">No. NA</th>
                        <th class="qtypo-th">Qty PO</th>
                        <th>Qty</th>
                        <th class="uom-th">Satuan</th>
                        <th class="batch-th">No Batch</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($d && $d->items && $d->items->count())
                        @foreach($d->items as $i => $item)
                        <tr data-item-type="{{ $item->item_type }}" data-item-id="{{ $item->item_id }}"
                            data-po-item-id="{{ $item->po_item_id }}" data-product-id="{{ $item->product_id }}">
                            <td class="text-center row-no">{{ $i + 1 }}</td>
                            <td><input type="text" class="form-control input-sm item-nama" value="{{ $item->nama_produk }}"></td>
                            <td class="na-col"><input type="text" class="form-control input-sm item-na" value="{{ $item->na_number }}"></td>
                            <td class="qtypo-col"><input type="text" class="form-control input-sm item-qtypo text-right" value="{{ $fmtQty($item->qty_po) }}" readonly></td>
                            <td><input type="text" class="form-control input-sm item-qty text-right" value="{{ $fmtQty($item->qty) }}" inputmode="decimal"></td>
                            <td class="uom-col">
                                <select class="form-control input-sm item-uom">
                                    <option value="">--</option>
                                    @foreach($uoms ?? [] as $uom)
                                        <option value="{{ $uom->id }}" {{ $item->uom_id == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->symbol ?: $uom->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="batch-col"><input type="text" class="form-control input-sm item-batch" value="{{ $item->batch_no }}"></td>
                            <td><input type="text" class="form-control input-sm item-ket" value="{{ $item->keterangan }}"></td>
                            <td>
                                <button type="button" class="btn btn-info btn-xs btn-pilih-batch btn-batch-row" title="Fitur Batch belum release" disabled>
                                    <i class="fa fa-lock"></i> Batch
                                </button>
                                <button type="button" class="btn btn-danger btn-xs btn-remove-row" title="Hapus">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
        </div>
    </div>
</div>
