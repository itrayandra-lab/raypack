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

        <div class="panel panel-default">
            <div class="panel-heading">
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
                            <strong>{{ $qtyFmt }}</strong> {{ $poItem->uom ? $poItem->uom->symbol : 'pcs' }}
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
                    <table class="table table-bordered table-condensed" style="margin-bottom:0;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tgl Cek</th>
                                <th>Qty Produksi</th>
                                <th>Total Produksi</th>
                                <th>Dicek Oleh</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($existingChecks as $i => $ec)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $ec->created_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $fmtQty($ec->qty_produksi) }} {{ $ec->uom ? $ec->uom->symbol : 'pcs' }}</td>
                                    <td>{{ $fmtQty($ec->total_produksi) }} {{ $ec->uom ? $ec->uom->symbol : '' }}</td>
                                    <td>{{ $ec->creator ? $ec->creator->name : '-' }}</td>
                                    <td>
                                        <a href="{{ route('ppic.packaging-check.show', $ec->id) }}" class="btn btn-info btn-xs">
                                            <i class="fa fa-eye"></i> Lihat
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-calculator"></i> Input Parameter Produksi</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('ppic.packaging-check.store') }}" method="POST" id="form-create-check">
                    @csrf
                    <input type="hidden" name="po_item_id" value="{{ $poItem->id }}">

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Qty Produksi <span class="text-danger">*</span></label>
                                <input type="number" name="qty_produksi" id="qty_produksi"
                                    class="form-control" required step="0.001" min="0.001"
                                    placeholder="Jumlah unit produksi"
                                    value="{{ old('qty_produksi', $poItem->qty) }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Overhead</label>
                                <div class="input-group">
                                    <select name="overhead_type" id="overhead_type" class="form-control">
                                        <option value="None" {{ old('overhead_type') === 'None' ? 'selected' : '' }}>Tidak ada</option>
                                        <option value="Persentase" {{ old('overhead_type') === 'Persentase' ? 'selected' : '' }}>Persentase (%)</option>
                                        <option value="Nominal" {{ old('overhead_type') === 'Nominal' ? 'selected' : '' }}>Nominal</option>
                                    </select>
                                    <span class="input-group-addon" id="overhead-suffix" style="min-width:40px;">-</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nilai Overhead</label>
                                <input type="number" name="overhead_value" id="overhead_value"
                                    class="form-control" step="0.001" min="0" value="{{ old('overhead_value', 0) }}">
                            </div>
                        </div>
                    </div>

                    <div class="row" style="margin-top:12px;">
                        <div class="col-md-6">
                            <table class="table table-bordered table-condensed">
                                <tr>
                                    <th style="width:40%;">Qty Produksi</th>
                                    <td><span id="preview-qty">0</span> {{ $poItem->uom ? $poItem->uom->symbol : 'pcs' }}</td>
                                </tr>
                                <tr>
                                    <th>Netto Produk</th>
                                    <td><span id="preview-netto">0</span></td>
                                </tr>
                                <tr>
                                    <th>Overhead</th>
                                    <td><span id="preview-overhead">0</span></td>
                                </tr>
                                <tr class="success">
                                    <th><strong>Total Produksi</strong></th>
                                    <td><strong id="preview-total">0</strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="row" style="margin-top:16px;">
                        <div class="col-md-12">
                            <a href="{{ route('ppic.packaging-check.index') }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-search"></i> Cek Kebutuhan Kemasan
                            </button>
                        </div>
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
    var netto = {{ (float) ($poItem->netto ?? 0) }};
    var uomSymbol = '{{ $poItem->uom ? $poItem->uom->symbol : '' }}';

    function updatePreview() {
        var qty = parseFloat($('#qty_produksi').val()) || 0;
        var overheadType = $('#overhead_type').val();
        var overheadVal = parseFloat($('#overhead_value').val()) || 0;
        var base = qty * netto;
        var total = base;

        if (overheadType === 'Persentase' && overheadVal > 0) {
            total = base * (1 + overheadVal / 100);
        } else if (overheadType === 'Nominal' && overheadVal > 0) {
            total = base + overheadVal;
        }

        var fmt = function(v) {
            return v == Math.floor(v)
                ? v.toLocaleString('id-ID')
                : parseFloat(v.toFixed(3)).toString().replace('.', ',');
        };

        $('#preview-qty').text(fmt(qty));
        $('#preview-netto').text(fmt(netto));
        $('#preview-total').text(fmt(total) + ' ' + uomSymbol);

        if (overheadType === 'None' || overheadVal === 0) {
            $('#preview-overhead').text('Tidak ada');
            $('#overhead-suffix').text('-');
        } else if (overheadType === 'Persentase') {
            $('#preview-overhead').text(overheadVal + '%');
            $('#overhead-suffix').text('%');
        } else {
            $('#preview-overhead').text(overheadVal + ' ' + uomSymbol);
            $('#overhead-suffix').text(uomSymbol);
        }
    }

    $('#qty_produksi, #overhead_type, #overhead_value').on('input change', updatePreview);
    updatePreview();
});
</script>
@endpush
