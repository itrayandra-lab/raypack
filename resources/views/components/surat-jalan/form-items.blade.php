@php
    $d = $delivery;
    $fmtQty = function ($v) {
        if ($v === null || $v === '') return '';
        $n = (float) $v;
        return number_format($n, $n == floor($n) ? 0 : 3, ',', '.');
    };
@endphp

<div class="panel panel-primary">
    <div class="panel-heading">
        <h3 class="panel-title"><i class="fa fa-cubes"></i> Daftar Barang</h3>
    </div>
    <div class="panel-body">
        <div class="row" style="margin-bottom:15px;">
            <div class="col-md-6">
                <select id="product_select" class="form-control">
                    <option value="">-- Cari / Pilih Produk --</option>
                </select>
            </div>
            <div class="col-md-3">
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

        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="items-table" style="table-layout:fixed; width:100%;">
                <thead>
                    <tr>
                        <th style="width:40px;">No</th>
                        <th>Nama Produk</th>
                        <th class="na-th" style="width:130px;">No. NA</th>
                        <th class="qtypo-th" style="width:90px;">Qty PO</th>
                        <th style="width:90px;">Qty</th>
                        <th style="width:90px;">Satuan</th>
                        <th style="width:130px;">No Batch</th>
                        <th>Keterangan</th>
                        <th style="width:120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($d && $d->items && $d->items->count())
                        @foreach($d->items as $i => $item)
                        <tr data-item-type="{{ $item->item_type }}" data-item-id="{{ $item->item_id }}"
                            data-product-id="{{ $item->product_id }}">
                            <td class="text-center row-no">{{ $i + 1 }}</td>
                            <td><input type="text" class="form-control input-sm item-nama" value="{{ $item->nama_produk }}"></td>
                            <td class="na-col"><input type="text" class="form-control input-sm item-na" value="{{ $item->na_number }}"></td>
                            <td class="qtypo-col"><input type="text" class="form-control input-sm item-qtypo text-right" value="{{ $fmtQty($item->qty_po) }}" readonly></td>
                            <td><input type="text" class="form-control input-sm item-qty text-right" value="{{ $fmtQty($item->qty) }}" inputmode="decimal"></td>
                            <td>
                                <select class="form-control input-sm item-uom">
                                    <option value="">--</option>
                                    @foreach($uoms ?? [] as $uom)
                                        <option value="{{ $uom->id }}" {{ $item->uom_id == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->symbol ?: $uom->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="text" class="form-control input-sm item-batch" value="{{ $item->batch_no }}"></td>
                            <td><input type="text" class="form-control input-sm item-ket" value="{{ $item->keterangan }}"></td>
                            <td>
                                <button type="button" class="btn btn-info btn-xs btn-pilih-batch btn-batch-row" title="Pilih Batch dari Gudang Produk Jadi">
                                    <i class="fa fa-cube"></i> Batch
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
