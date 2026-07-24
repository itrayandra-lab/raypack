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

        @php
            $brandN = $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : null;
            $prodN  = $poItem->product ? $poItem->product->name : '-';

            $qtyVal = (float) $poItem->qty;
            $qtyFmt = $qtyVal == floor($qtyVal)
                ? number_format($qtyVal, 0, ',', '.')
                : rtrim(number_format($qtyVal, 3, ',', '.'), '0');

            $nettoVal = (float) $poItem->netto;
            $nettoFmt = $nettoVal == floor($nettoVal)
                ? number_format($nettoVal, 0, ',', '.')
                : rtrim(number_format($nettoVal, 3, ',', '.'), '0');

            $fmtQty = function($val) {
                $val = (float) $val;
                return $val == floor($val)
                    ? number_format($val, 0, ',', '.')
                    : rtrim(number_format($val, 3, ',', '.'), '0');
            };
        @endphp

        {{-- PO Info Panel --}}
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
                        <td>{{ $brandN ? $brandN . ' ' . $prodN : $prodN }}</td>
                        <th>Qty PO</th>
                        <td><strong>{{ $qtyFmt }}</strong> {{ $poItem->uom ? $poItem->uom->symbol : 'pcs' }}</td>
                    </tr>
                    <tr>
                        <th>Netto Produk</th>
                        <td><strong>{{ $nettoFmt }}</strong> {{ $poItem->uom ? $poItem->uom->symbol : '' }}</td>
                        <th>Nomor Formulasi</th>
                        <td>{{ $poItem->formula ? $poItem->formula->formula_no : '-' }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- Accordion: Sesi Cek Lain --}}
        @if($existingChecks->isNotEmpty())
        <div class="panel panel-warning" style="margin-bottom:16px;">
            <div class="panel-heading" style="cursor:pointer;padding:8px 15px;"
                 data-toggle="collapse" data-target="#accordion-existing-checks">
                <h4 class="panel-title" style="font-size:13px;">
                    <i class="fa fa-exclamation-triangle"></i>
                    PO ini sudah memiliki <strong>{{ $existingChecks->count() + 1 }} sesi pengecekan</strong>
                    <i class="fa fa-chevron-down pull-right" style="margin-top:2px;font-size:11px;"></i>
                </h4>
            </div>
            <div id="accordion-existing-checks" class="collapse">
                <div class="panel-body" style="padding:0;">
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 15px;font-size:13px;background:#f9f9f9;">
                        <div>
                            <span class="text-muted" style="margin-right:8px;">{{ $check->created_at->format('d/m/Y H:i') }}</span>
                            <strong>{{ $fmtQty($check->qty_produksi) }} {{ $check->uom ? $check->uom->symbol : 'pcs' }}</strong>
                            <span class="text-muted" style="margin:0 4px;">·</span>
                            {{ $check->creator ? $check->creator->name : '-' }}
                            <span class="label label-warning" style="margin-left:6px;">Sedang Diedit</span>
                        </div>
                        <div>
                            <a href="{{ route('ppic.packaging-check.show', $check->id) }}" class="btn btn-info btn-xs">
                                <i class="fa fa-eye"></i> Lihat
                            </a>
                        </div>
                    </div>
                    @foreach($existingChecks as $i => $ec)
                    @php
                        $jumlahCukup  = $ec->details->where('status_ketersediaan', 'CUKUP')->count();
                        $jumlahKurang = $ec->details->where('status_ketersediaan', 'KURANG')->count();
                        $total        = $ec->details->count();
                    @endphp
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 15px;border-top:1px solid #f0f0f0;font-size:13px;">
                        <div>
                            <span class="text-muted" style="margin-right:8px;">{{ $ec->created_at->format('d/m/Y H:i') }}</span>
                            <strong>{{ $fmtQty($ec->qty_produksi) }} {{ $ec->uom ? $ec->uom->symbol : 'pcs' }}</strong>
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
                            <a href="{{ route('ppic.packaging-check.show', $ec->id) }}" class="btn btn-info btn-xs">
                                <i class="fa fa-eye"></i> Lihat
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        {{-- Edit Form --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if($readonly)
                    <div class="alert alert-warning">
                        <i class="fa fa-lock"></i>
                        <strong>Read Only:</strong> Sesi ini sudah diturunkan (consumed), tidak dapat diubah.
                    </div>
                @else
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i>
                        <strong>Perhatian:</strong> Data detail kemasan akan dihitung ulang berdasarkan data produk BPOM terbaru.
                        Semua data yang sudah ada akan dihapus dan diganti.
                    </div>
                @endif

                <form action="{{ route('ppic.packaging-check.update', $check->id) }}" method="POST" id="form-edit">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group @error('qty_produksi') has-error @enderror">
                                <label>Qty Produksi <span class="text-danger">*</span></label>
                                <input type="number" name="qty_produksi" id="qty_produksi"
                                    class="form-control" required step="0.001" min="0.001"
                                    value="{{ old('qty_produksi', rtrim(rtrim(number_format((float) $check->qty_produksi, 3, '.', ''), '0'), '.')) }}"
                                    {{ $readonly ? 'readonly' : '' }}>
                                @error('qty_produksi')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                                <small class="text-muted">Qty PO: {{ $qtyFmt }} {{ $poItem->uom ? $poItem->uom->symbol : 'pcs' }}</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group @error('overhead_type') has-error @enderror">
                                <label>Jenis Overhead</label>
                                <select name="overhead_type" id="overhead_type" class="form-control" {{ $readonly ? 'disabled' : '' }}>
                                    <option value="None" {{ old('overhead_type', $check->overhead_type) === 'None' ? 'selected' : '' }}>Tidak ada</option>
                                    <option value="Persentase" {{ old('overhead_type', $check->overhead_type) === 'Persentase' ? 'selected' : '' }}>Persentase (%)</option>
                                    <option value="Nominal" {{ old('overhead_type', $check->overhead_type) === 'Nominal' ? 'selected' : '' }}>Nominal</option>
                                </select>
                                @error('overhead_type')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group @error('overhead_value') has-error @enderror">
                                <label>Nilai Overhead</label>
                                <input type="number" name="overhead_value" id="overhead_value"
                                    class="form-control" step="0.001" min="0"
                                    value="{{ old('overhead_value', rtrim(rtrim(number_format((float) $check->overhead_value, 3, '.', ''), '0'), '.')) }}"
                                    {{ $readonly ? 'readonly' : '' }}>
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
                                    placeholder="Catatan tambahan (opsional)" {{ $readonly ? 'readonly' : '' }}>{{ old('notes', $check->notes) }}</textarea>
                                @error('notes')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Preview --}}
                    <div class="row" style="margin-top:12px;">
                        <div class="col-md-6">
                            <table class="table table-bordered table-condensed">
                                <tr>
                                    <th style="width:40%;">Qty Produksi</th>
                                    <td><span id="preview-qty">0</span> {{ $check->uom ? $check->uom->symbol : 'pcs' }}</td>
                                </tr>
                                <tr>
                                    <th>Netto Produk</th>
                                    <td><span id="preview-netto">{{ $nettoFmt }}</span> {{ $poItem->uom ? $poItem->uom->symbol : '' }}</td>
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

                    @if($readonly)
                    {{-- Readonly: tampilkan tabel statis --}}
                    <div class="panel panel-default" style="margin-top:16px;">
                        <div class="panel-heading">
                            <h4 class="panel-title"><i class="fa fa-list"></i> Daftar Kemasan ({{ $check->details->count() }})</h4>
                        </div>
                        <div class="panel-body" style="padding:0;">
                            <table class="table table-bordered" style="margin-bottom:0;">
                                <thead>
                                    <tr>
                                        <th>Nama Kemasan</th>
                                        <th class="text-right">Qty Kebutuhan</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($check->details as $detail)
                                        <tr>
                                            <td><strong>{{ $detail->packagingType ? $detail->packagingType->full_name : '-' }}</strong></td>
                                            <td class="text-right">{{ rtrim(rtrim(number_format((float) $detail->qty_kebutuhan, 3, '.', ''), '0'), '.') }} Unit</td>
                                            <td class="text-center">
                                                @if($detail->status_ketersediaan === 'CUKUP')
                                                    <span class="label label-success">CUKUP</span>
                                                @else
                                                    <span class="label label-danger">KURANG</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">Belum ada data kemasan</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @else
                    {{-- Interactive: Pilih Kemasan (seperti create) --}}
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
                    @endif

                    <div class="row" style="margin-top:16px;">
                        <div class="col-md-12">
                            <a href="{{ route('ppic.packaging-check.show', $check->id) }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Batal
                            </a>
                            @if(!$readonly)
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> Simpan Perubahan
                            </button>
                            @endif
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
        } else if (overheadType === 'Persentase') {
            $('#preview-overhead').text(overheadVal + '%');
        } else {
            $('#preview-overhead').text(overheadVal + ' ' + uomSymbol);
        }
    }

    $('#qty_produksi, #overhead_type, #overhead_value').on('input change', updatePreview);
    updatePreview();

    @if(!$readonly)
    // === Pilih Kemasan (seperti create) ===
    var selectedPackaging = {};
    var rowIndex = 0;

    // Pre-populate from existing details
    @foreach($check->details as $detail)
    selectedPackaging['{{ $detail->packaging_type_id }}'] = {
        id: '{{ $detail->packaging_type_id }}',
        text: '{{ $detail->packagingType ? str_replace("'", "\'", $detail->packagingType->full_name) : "-" }}',
        supplier_name: '{{ $detail->packagingType && $detail->packagingType->supplier ? str_replace("'", "\'", $detail->packagingType->supplier->supplier_name) : "" }}',
        qty: {{ (float) $detail->qty_kebutuhan }},
        detail_id: '{{ $detail->id }}',
    };
    @endforeach

    function syncHiddenInputs() {
        var container = $('#packaging-hidden-inputs');
        container.empty();
        var keys = Object.keys(selectedPackaging);
        keys.forEach(function(key, idx) {
            var item = selectedPackaging[key];
            container.append('<input type="hidden" name="details[' + idx + '][detail_id]" value="' + (item.detail_id || '') + '">');
            container.append('<input type="hidden" name="details[' + idx + '][packaging_type_id]" value="' + item.id + '">');
            container.append('<input type="hidden" name="details[' + idx + '][qty_kebutuhan]" value="' + item.qty + '">');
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
            supplier_name: item.supplier_name || null,
            qty: qtyProduksi,
            detail_id: null,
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

    $('#form-edit').on('submit', function(e) {
        if (Object.keys(selectedPackaging).length === 0) {
            e.preventDefault();
            alert('Silakan pilih minimal satu kemasan.');
            return false;
        }
    });

    renderTable();
    @endif
});
</script>
@endpush