@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-10 col-md-offset-1">

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0" style="margin:0;padding-left:18px;">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- PO Info Panel --}}
        <div class="panel panel-default">            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-info-circle"></i> Informasi Purchase Order</h3>
            </div>
            <div class="panel-body">
                <table class="table table-bordered" style="margin-bottom:0;">
                    <tr>
                        <th width="25%">Nomor PO</th>
                        <td>{{ $po->po_number }}</td>
                        <th width="25%">Nama Customer</th>
                        <td>{{ $po->customer ? $po->customer->full_name : '-' }}</td>
                    </tr>
                    <tr>
                        <th>Nama Produk</th>
                        <td>
                            @php
                                $brandN = $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : null;
                                $prodN  = $poItem->product ? $poItem->product->name : '-';
                                echo $brandN ? $brandN . ' ' . $prodN : $prodN;
                            @endphp
                        </td>
                        <th>Qty PO</th>
                        <td id="qty-po-display">
                            @php
                                $qtyVal = (float) $poItem->qty;
                                $qtyFmt = $qtyVal == floor($qtyVal)
                                    ? number_format($qtyVal, 0, ',', '.')
                                    : rtrim(number_format($qtyVal, 3, ',', '.'), '0');
                            @endphp
                            <strong>{{ $qtyFmt }}</strong> unit
                        </td>
                    </tr>
                    <tr>
                        <th>Netto Produk</th>
                        <td>
                            @php
                                $nettoVal = (float) $poItem->netto;
                                $nettoFmt = $nettoVal == floor($nettoVal)
                                    ? number_format($nettoVal, 0, ',', '.')
                                    : rtrim(number_format($nettoVal, 3, ',', '.'), '0');
                            @endphp
                            <strong id="netto-display">{{ $nettoFmt }}</strong>
                            {{ $poItem->uom ? $poItem->uom->symbol : '' }}
                        </td>
                        <th>Nomor Formulasi</th>
                        <td>
                            @if($formula)
                                {{ $formula->formula_no }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- Accordion: Sesi Cek yang Sudah Ada --}}
        @if($existingChecks->isNotEmpty())
        @php
            $fmtQty = function($val) {
                $val = (float) $val;
                return $val == floor($val)
                    ? number_format($val, 0, ',', '.')
                    : rtrim(number_format($val, 3, ',', '.'), '0');
            };
        @endphp
        <div class="panel panel-warning" style="margin-bottom:16px;">
            <div class="panel-heading" style="cursor:pointer;padding:8px 15px;"
                 data-toggle="collapse" data-target="#accordion-existing-checks">
                <h4 class="panel-title" style="font-size:13px;">
                    <i class="fa fa-exclamation-triangle"></i>
                    PO ini sudah memiliki <strong>{{ $existingChecks->count() }} sesi pengecekan</strong>
                    <i class="fa fa-chevron-down pull-right" style="margin-top:2px;font-size:11px;"></i>
                </h4>
            </div>
            <div id="accordion-existing-checks" class="collapse">
                <div class="panel-body" style="padding:0;">
                    @foreach($existingChecks as $i => $ec)
                    @php
                        $jumlahCukup  = $ec->details->where('status_ketersediaan', 'CUKUP')->count();
                        $jumlahKurang = $ec->details->where('status_ketersediaan', 'KURANG')->count();
                        $total        = $ec->details->count();
                    @endphp
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 15px;{{ $i > 0 ? 'border-top:1px solid #f0f0f0;' : '' }}font-size:13px;">
                        <div>
                            <span class="text-muted" style="margin-right:8px;">{{ $ec->created_at->format('d/m/Y H:i') }}</span>
                            <strong>{{ $fmtQty($ec->qty_produksi) }} unit</strong>
                            <span class="text-muted" style="margin:0 4px;">·</span>
                            {{ $ec->creator ? $ec->creator->name : '-' }}
                        </div>
                        <div style="display:flex;align-items:center;gap:6px;">
                            @if($total > 0)
                                @if($jumlahKurang === 0)
                                    <span class="label label-success">Semua Cukup</span>
                                @elseif($jumlahCukup === 0)
                                    <span class="label label-danger">Semua Kurang</span>
                                @else
                                    <span class="label label-warning">{{ $jumlahCukup }}✓ {{ $jumlahKurang }}✗</span>
                                @endif
                            @endif
                            <a href="{{ route('ppic.material-check.show', $ec->id) }}" class="btn btn-info btn-xs">
                                <i class="fa fa-eye"></i> Lihat
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        {{-- Warnings --}}
        @if(!$poItem->formula_id || !$formula)
            <div class="alert alert-danger">
                <i class="fa fa-exclamation-triangle"></i>
                <strong>Perhatian:</strong> Produk ini belum memiliki formulasi. Hubungi tim R&D untuk melengkapi data formulasi.
            </div>
        @elseif($formula->status !== 'release')
            <div class="alert alert-danger">
                <i class="fa fa-exclamation-triangle"></i>
                <strong>Perhatian:</strong> Formulasi produk ini belum berstatus Release. Pengecekan kebutuhan bahan baku tidak dapat dilakukan.
            </div>
        @else
            @if(isset($formula->total_percentage) && $formula->total_percentage != 100)
                <div class="alert alert-warning">
                    <i class="fa fa-exclamation-triangle"></i>
                    <strong>Perhatian:</strong> Total persentase formulasi adalah {{ number_format($formula->total_percentage, 2) }}%, bukan 100%.
                    Hasil perhitungan mungkin tidak akurat. Hubungi tim R&D.
                </div>
            @endif

            {{-- Input Form --}}
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ $page }}</h3>
                </div>
                <div class="panel-body">

                    <form action="{{ route('ppic.material-check.store') }}" method="POST" id="form-cek">
                        @csrf
                        <input type="hidden" name="po_item_id" value="{{ $poItem->id }}">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group @error('qty_produksi') has-error @enderror">
                                    <label>Qty Produksi <span class="text-danger">*</span></label>
                                    <input type="number" name="qty_produksi" id="qty_produksi"
                                        class="form-control" required step="0.001" min="0.001"
                                        value="{{ old('qty_produksi') }}"
                                        placeholder="Masukkan qty produksi">
                                    @error('qty_produksi')
                                        <span class="help-block">{{ $message }}</span>
                                    @enderror
                                    <small class="text-muted">Qty PO: {{ $qtyFmt }} unit</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group @error('overhead_type') has-error @enderror">
                                    <label>Jenis Overhead</label>
                                    <select name="overhead_type" id="overhead_type" class="form-control">
                                        <option value="None" {{ old('overhead_type', 'None') === 'None' ? 'selected' : '' }}>None</option>
                                        <option value="Persentase" {{ old('overhead_type') === 'Persentase' ? 'selected' : '' }}>Persentase (%)</option>
                                        <option value="Nominal" {{ old('overhead_type') === 'Nominal' ? 'selected' : '' }}>Nominal</option>
                                    </select>
                                    @error('overhead_type')
                                        <span class="help-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group @error('overhead_value') has-error @enderror">
                                    <label>Nilai Overhead</label>
                                    <div class="input-group">
                                        <input type="number" name="overhead_value" id="overhead_value"
                                            class="form-control" step="0.001" min="0"
                                            value="{{ old('overhead_value', 0) }}"
                                            placeholder="0">
                                        <span class="input-group-addon" id="overhead-unit-label">-</span>
                                    </div>
                                    @error('overhead_value')
                                        <span class="help-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group @error('notes') has-error @enderror">
                                    <label>Catatan</label>
                                    <textarea name="notes" class="form-control" rows="2"
                                        placeholder="Catatan tambahan (opsional)">{{ old('notes') }}</textarea>
                                    @error('notes')
                                        <span class="help-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Real-time Preview --}}
                        <div class="panel panel-info" id="preview-panel" style="display:none;">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-calculator"></i> Preview Kalkulasi Total Produksi</h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-condensed" style="margin-bottom:0;">
                                    <tr>
                                        <td width="40%">Qty Produksi</td>
                                        <td><span id="prev-qty">0</span> unit</td>
                                    </tr>
                                    <tr>
                                        <td>Netto Produk</td>
                                        <td><span id="prev-netto">{{ $poItem->netto }}</span> {{ $poItem->uom ? $poItem->uom->symbol : '' }}</td>
                                    </tr>
                                    <tr>
                                        <td>Overhead</td>
                                        <td><span id="prev-overhead">0</span></td>
                                    </tr>
                                    <tr>
                                        <th>Total Produksi</th>
                                        <th><span id="prev-total" class="text-primary" style="font-size:16px;">0</span> {{ $poItem->uom ? $poItem->uom->symbol : '' }}</th>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <div class="row" style="margin-top:16px;">
                            <div class="col-md-12">
                                <a href="{{ route('ppic.material-check.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Cek Kebutuhan Bahan Baku
                                </button>
                            </div>
                        </div>
                    </form>

                </div>
            </div>
        @endif

    </div>
</div>
@endsection

@push('scripts')
<script>
var QTY_PO = {{ $poItem->qty }};
var NETTO  = {{ $poItem->netto }};

// Format angka: hilangkan trailing zeros, gunakan titik ribuan dan koma desimal
function formatNum(val) {
    val = parseFloat(val) || 0;
    // Cek apakah bilangan bulat
    if (val % 1 === 0) {
        return val.toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 0});
    }
    // Ada desimal — tampilkan sampai 3 digit, hilangkan trailing zeros
    var str = val.toFixed(3).replace('.', ',');
    str = str.replace(/,?0+$/, '');
    // Tambahkan titik ribuan pada bagian integer
    var parts = str.split(',');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return parts.join(',');
}

function updatePreview() {
    var qty          = parseFloat($('#qty_produksi').val()) || 0;
    var overheadType = $('#overhead_type').val();
    var overheadVal  = parseFloat($('#overhead_value').val()) || 0;
    var base         = qty * NETTO;
    var total        = base;
    var overheadDesc = 'None';

    if (overheadType === 'Persentase') {
        total        = base * (1 + overheadVal / 100);
        overheadDesc = overheadVal + '%';
    } else if (overheadType === 'Nominal') {
        total        = base + overheadVal;
        overheadDesc = overheadVal.toFixed(3);
    }

    $('#prev-qty').text(formatNum(qty));
    $('#prev-overhead').text(overheadDesc);
    $('#prev-total').text(formatNum(total));

    if (qty > 0) {
        $('#preview-panel').show();
    } else {
        $('#preview-panel').hide();
    }
}

function updateOverheadUnit() {
    var type = $('#overhead_type').val();
    if (type === 'Persentase') {
        $('#overhead-unit-label').text('%');
        $('#overhead_value').attr('max', 100);
    } else if (type === 'Nominal') {
        $('#overhead-unit-label').text('{{ $poItem->uom ? $poItem->uom->symbol : "unit" }}');
        $('#overhead_value').removeAttr('max');
    } else {
        $('#overhead-unit-label').text('-');
        $('#overhead_value').removeAttr('max');
    }
    updatePreview();
}

$(document).ready(function () {
    updateOverheadUnit();

    $('#qty_produksi, #overhead_value').on('input', updatePreview);
    $('#overhead_type').on('change', updateOverheadUnit);

    $('#form-cek').on('submit', function (e) {
        var qty = parseFloat($('#qty_produksi').val()) || 0;
        if (qty > QTY_PO) {
            if (!confirm('Qty produksi (' + formatNum(qty) + ') melebihi qty PO (' + formatNum(QTY_PO) + ' unit). Apakah Anda yakin ingin melanjutkan?')) {
                e.preventDefault();
            }
        }
    });
});
</script>
@endpush
