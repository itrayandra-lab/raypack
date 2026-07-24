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
                        {{-- <div class="col-md-4">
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
                        </div> --}}
                        <input type="hidden" name="overhead_type" value="None">
                        <input type="hidden" name="overhead_value" value="0">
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

                    {{-- Packaging Type Selection --}}
                    <div class="panel panel-default" style="margin-top:16px;">
                        <div class="panel-heading">
                            <h4 class="panel-title"><i class="fa fa-cube"></i> Pilih Kemasan</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-10">
                                    <div class="form-group">
                                        <label>Cari & Pilih Kemasan</label>
                                        <select id="select-packaging-type" class="form-control" style="width:100%;"></select>
                                    </div>
                                </div>
                                <div class="col-md-2" style="padding-top:25px;">
                                    <button type="button" id="btn-add-packaging" class="btn btn-success" style="width:100%;">
                                        <i class="fa fa-plus"></i> Tambah
                                    </button>
                                </div>
                            </div>

                            <table class="table table-bordered" id="table-selected-packaging" style="margin-top:12px;margin-bottom:0;">
                                <thead>
                                    <tr>
                                        <th style="width:5%;">#</th>
                                        <th>Nama Kemasan</th>
                                        <th>Supplier</th>
                                        <th style="width:15%;">Qty Kebutuhan</th>
                                        <th style="width:8%;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr id="no-packaging-row">
                                        <td colspan="5" class="text-center text-muted">Belum ada kemasan dipilih</td>
                                    </tr>
                                </tbody>
                            </table>

                            <div id="packaging-hidden-inputs"></div>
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

@push('styles')
<style>
.select2-container--open .select2-dropdown {
    min-width: 100% !important;
}
</style>
@endpush
@push('scripts')
<script>
$(document).ready(function() {
    var netto = {{ (float) ($poItem->netto ?? 0) }};
    var uomSymbol = '{{ $poItem->uom ? $poItem->uom->symbol : '' }}';
    var selectedPackaging = {};
    var rowIndex = 0;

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

    function syncHiddenInputs() {
        var container = $('#packaging-hidden-inputs');
        container.empty();
        var keys = Object.keys(selectedPackaging);
        keys.forEach(function(key, idx) {
            var item = selectedPackaging[key];
            container.append('<input type="hidden" name="packaging_types[' + idx + '][packaging_type_id]" value="' + item.id + '">');
            container.append('<input type="hidden" name="packaging_types[' + idx + '][qty_kebutuhan]" value="' + item.qty + '">');
        });
    }

    function renderTable() {
        var tbody = $('#table-selected-packaging tbody');
        tbody.empty();
        var keys = Object.keys(selectedPackaging);
        if (keys.length === 0) {
            tbody.html('<tr id="no-packaging-row"><td colspan="5" class="text-center text-muted">Belum ada kemasan dipilih</td></tr>');
            syncHiddenInputs();
            return;
        }
        keys.forEach(function(key, idx) {
            var item = selectedPackaging[key];
            var tr = '<tr>' +
                '<td class="text-center">' + (idx + 1) + '</td>' +
                '<td>' + $('<span>').text(item.text).html() + '</td>' +
                '<td>' + (item.supplier_name ? $('<span>').text(item.supplier_name).html() : '<span class="text-muted">-</span>') + '</td>' +
                '<td>' +
                    '<input type="number" name="_qty_' + key + '" class="form-control input-sm qty-kebutuhan" data-key="' + key + '" value="' + item.qty + '" step="0.001" min="0.001" style="width:100%;">' +
                '</td>' +
                '<td class="text-center">' +
                    '<button type="button" class="btn btn-danger btn-xs btn-remove-packaging" data-key="' + key + '"><i class="fa fa-trash"></i></button>' +
                '</td>' +
                '</tr>';
            tbody.append(tr);
        });
        syncHiddenInputs();
    }

    $('#select-packaging-type').select2({
        ajax: {
            url: '{{ route("ppic.packaging-check.search-packaging-types") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    search: params.term,
                    page: params.page || 1,
                };
            },
            processResults: function(data) {
                return {
                    results: data.results,
                    pagination: { more: data.pagination.more },
                };
            },
            cache: true
        },
        placeholder: 'Ketik nama kemasan...',
        minimumInputLength: 0,
        allowClear: true,
        width: '100%',
    });

    $('#btn-add-packaging').on('click', function() {
        var select = $('#select-packaging-type');
        var data = select.select2('data');
        if (!data || !data[0] || !data[0].id) {
            alert('Silakan pilih kemasan terlebih dahulu.');
            return;
        }
        var item = data[0];
        if (selectedPackaging[item.id]) {
            alert('Kemasan "' + item.text + '" sudah ditambahkan.');
            return;
        }
        var qtyProduksi = parseFloat($('#qty_produksi').val()) || 0;
        if (qtyProduksi <= 0) {
            alert('Isi Qty Produksi terlebih dahulu.');
            return;
        }
        selectedPackaging[item.id] = {
            id: item.id,
            text: item.text,
            supplier_id: item.supplier_id || null,
            supplier_name: item.supplier_name || null,
            qty: qtyProduksi,
        };
        renderTable();
        select.val(null).trigger('change');
    });

    $(document).on('click', '.btn-remove-packaging', function() {
        var key = $(this).data('key');
        delete selectedPackaging[key];
        renderTable();
    });

    $(document).on('input change', '.qty-kebutuhan', function() {
        var key = $(this).data('key');
        var val = parseFloat($(this).val()) || 0;
        if (selectedPackaging[key]) {
            selectedPackaging[key].qty = val;
            syncHiddenInputs();
        }
    });

    $('#form-create-check').on('submit', function(e) {
        if (Object.keys(selectedPackaging).length === 0) {
            e.preventDefault();
            alert('Silakan pilih minimal satu kemasan.');
            return false;
        }
    });

    $('#qty_produksi, #overhead_type, #overhead_value').on('input change', function() {
        updatePreview();
        var qtyProduksi = parseFloat($('#qty_produksi').val()) || 0;
        if (qtyProduksi > 0 && Object.keys(selectedPackaging).length > 0) {
            Object.keys(selectedPackaging).forEach(function(key) {
                selectedPackaging[key].qty = qtyProduksi;
            });
            renderTable();
        }
    });
    updatePreview();
});
</script>
@endpush
