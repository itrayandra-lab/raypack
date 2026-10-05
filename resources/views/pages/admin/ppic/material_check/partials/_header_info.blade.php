{{-- Header Info Panel --}}
<div class="panel panel-primary">
    <div class="panel-heading">
        <h3 class="panel-title">{{ $page }}</h3>
    </div>
    <div
        style="padding:8px 12px;background:#eef4fb;border-bottom:2px solid #c5d9ed;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
        <a href="{{ route('ppic.material-check.index') }}" class="btn btn-default btn-sm">
            <i class="fa fa-arrow-left"></i> Kembali
        </a>
        <div style="display:flex;gap:6px;align-items:center;">
            <button type="button" class="btn btn-success btn-sm" id="btn-capture"
                style="box-shadow:0 1px 3px rgba(0,0,0,.12);" data-produk="{{ $mcProduk }}"
                data-netto="{{ $mcNetto }}" data-formula="{{ $mcFormula }}"
                data-qty="{{ $mcQty }}" data-ponumber="{{ $mcPo }}">
                <i class="fa fa-camera"></i> Capture
            </button>
            <button type="button" class="btn btn-danger btn-sm" id="btn-calc-print"
                style="box-shadow:0 1px 3px rgba(0,0,0,.12);">
                <i class="fa fa-print"></i> Print PDF
            </button>
            <button type="button" class="btn btn-info btn-sm" id="btn-sync-stok"
                data-check-id="{{ $data->id }}"
                style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;">
                <i class="fa fa-refresh"></i> Sync Stok
            </button>
            <button type="button" class="btn btn-default btn-sm" id="btn-lihat-riwayat"
                style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;"
                onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop='-1px'"
                onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                <i class="fa fa-history"></i> Riwayat Perubahan Bahan
            </button>
            <span style="width:1px;height:20px;background:#c5d9ed;margin-left:4px;"></span>
            <button type="button" class="btn btn-warning btn-sm" id="btn-edit-show"
                style="box-shadow:0 1px 3px rgba(0,0,0,.12);">
                <i class="fa fa-edit"></i> Edit
            </button>
            <button type="button" class="btn btn-success btn-sm" id="btn-save-show"
                style="display:none;box-shadow:0 1px 3px rgba(0,0,0,.12);">
                <i class="fa fa-save"></i> Simpan
            </button>
            <button type="button" class="btn btn-default btn-sm" id="btn-cancel-show"
                style="display:none;box-shadow:0 1px 3px rgba(0,0,0,.12);">
                <i class="fa fa-times"></i> Batal
            </button>
            <button type="button" class="btn btn-danger btn-sm" id="btn-delete-show"
                style="box-shadow:0 1px 3px rgba(0,0,0,.12);">
                <i class="fa fa-trash"></i> Hapus
            </button>
            <form id="form-delete-show" method="POST" style="display:none;">
                @csrf
                @method('DELETE')
            </form>
            <form id="form-delete-show" method="POST" style="display:none;">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
    <div class="panel-body">
        <table class="table table-bordered">
            <tr>
                <th width="20%">Nomor PO</th>
                <td>{{ $po->po_number }}</td>
                <th width="20%">Nama Produk</th>
                <td>
                    @php
                        $brandN =
                            $poItem->product && $poItem->product->brand
                                ? $poItem->product->brand->brand_name
                                : null;
                        $prodN = $poItem->product ? $poItem->product->name : '-';
                        echo $brandN ? $brandN . ' ' . $prodN : $prodN;
                    @endphp
                </td>
            </tr>
            <tr>
                <th>Qty Produksi</th>
                <td>
                    <span id="view-qty" class="editable-view"
                        style="cursor:pointer;border-bottom:1px dashed #f39c12;padding:2px 6px;display:inline-block;"
                        title="Klik Edit untuk mengubah">
                        <i class="fa fa-pencil text-warning"
                            style="font-size:10px;margin-right:4px;"></i>{{ fmtNum($data->qty_produksi) }} pcs
                    </span>
                    <div id="edit-qty"
                        style="display:none;background:#fffbe6;padding:6px 10px;border-radius:4px;border:1px solid #f39c12;">
                        <input type="number" id="input-qty" class="form-control input-sm"
                            style="width:150px;display:inline-block;" step="0.001" min="0.001"
                            value="{{ (float) $data->qty_produksi }}">
                        <small class="text-muted">pcs</small>
                    </div>
                </td>
                <th>Overhead</th>
                <td>
                    <span id="view-overhead" class="editable-view"
                        style="cursor:pointer;border-bottom:1px dashed #f39c12;padding:2px 6px;display:inline-block;"
                        title="Klik Edit untuk mengubah">
                        <i class="fa fa-pencil text-warning" style="font-size:10px;margin-right:4px;"></i>
                        @if ($data->overhead_type === 'None' || $data->overhead_value == 0)
                            <span class="text-muted">Tidak ada overhead</span>
                        @elseif($data->overhead_type === 'Persentase')
                            {{ fmtNum($data->overhead_value) }}%
                        @else
                            {{ fmtNum($data->overhead_value) }} {{ $data->uom ? $data->uom->symbol : 'gr' }}
                        @endif
                    </span>
                    <div id="edit-overhead"
                        style="display:none;background:#fffbe6;padding:6px 10px;border-radius:4px;border:1px solid #f39c12;">
                        <select id="input-overhead-type" class="form-control input-sm"
                            style="width:140px;display:inline-block;">
                            <option value="None" {{ $data->overhead_type === 'None' ? 'selected' : '' }}>None
                            </option>
                            <option value="Persentase"
                                {{ $data->overhead_type === 'Persentase' ? 'selected' : '' }}>Persentase
                            </option>
                            <option value="Nominal" {{ $data->overhead_type === 'Nominal' ? 'selected' : '' }}>
                                Nominal</option>
                        </select>
                        <input type="number" id="input-overhead-value" class="form-control input-sm"
                            style="width:120px;display:inline-block;" step="0.001" min="0"
                            value="{{ (float) $data->overhead_value }}">
                    </div>
                </td>
            </tr>
            <tr>
                <th>Total Produksi</th>
                <td><strong class="text-primary" id="view-total">{{ fmtNum($data->total_produksi) }}</strong>
                    {{ $data->uom ? $data->uom->symbol : 'gr' }}</td>
                <th>Tanggal Cek</th>
                <td>{{ $data->created_at->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <th>Formulasi</th>
                <td>
                    <strong>{{ $formula ? $formula->formula_no : '-' }}</strong>
                </th>
                <th>Dibuat Oleh</th>
                <td>{{ $data->creator ? $data->creator->name : '-' }}</td>
            </tr>
            <tr>
                <th style="vertical-align:top;">Catatan</th>
                <td colspan="3">
                    <textarea id="notes-textarea" class="form-control" rows="3" style="resize:vertical;">{{ $data->notes }}</textarea>
                    <small id="notes-saved" class="text-muted" style="display:none;">Tersimpan</small>
                </td>
            </tr>
        </table>
    </div>
</div>
