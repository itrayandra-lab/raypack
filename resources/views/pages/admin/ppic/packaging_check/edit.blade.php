@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">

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
        @endphp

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
                    @php
                        $fmtQty = function($val) {
                            $val = (float) $val;
                            return $val == floor($val)
                                ? number_format($val, 0, ',', '.')
                                : rtrim(number_format($val, 3, ',', '.'), '0');
                        };
                    @endphp
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 15px;font-size:13px;background:#f9f9f9;">
                        <div>
                            <span class="text-muted" style="margin-right:8px;">{{ $check->created_at->format('d/m/Y H:i') }}</span>
                            <strong>{{ $fmtQty($check->qty_produksi) }} {{ $check->uom ? $check->uom->symbol : 'pcs' }}</strong>
                            <span class="text-muted" style="margin:0 4px;">·</span>
                            {{ $check->creator ? $check->creator->name : '-' }}
                            <span class="label label-warning" style="margin-left:6px;">Sedang Diedit</span>
                        </div>
                        <a href="{{ route('ppic.packaging-check.show', $check->id) }}" class="btn btn-info btn-xs"><i class="fa fa-eye"></i> Lihat</a>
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
                            <a href="{{ route('ppic.packaging-check.show', $ec->id) }}" class="btn btn-info btn-xs"><i class="fa fa-eye"></i> Lihat</a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        @if($readonly)
        <div class="col-md-12">
            <div class="alert alert-warning">
                <i class="fa fa-lock"></i> <strong>Read Only:</strong> Sesi ini sudah diturunkan (consumed), tidak dapat diubah.
            </div>
            <div class="panel panel-default">
                <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-list"></i> Daftar Kemasan ({{ $check->details->count() }})</h4></div>
                <div class="panel-body" style="padding:0;">
                    <table class="table table-bordered" style="margin-bottom:0;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama Kemasan</th>
                                <th class="text-right">Qty Kebutuhan</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($check->details as $detail)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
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
                                <tr><td colspan="4" class="text-center text-muted">Belum ada data kemasan</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <a href="{{ route('ppic.packaging-check.show', $check->id) }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
        </div>
        @else
        <div class="col-md-4">
            <div class="panel panel-primary">
                <div class="panel-heading"><h3 class="panel-title">{{ $page }}</h3></div>
                <div class="panel-body">
                    <form action="{{ route('ppic.packaging-check.update', $check->id) }}" method="POST" id="form-edit">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Qty Produksi <span class="text-danger">*</span></label>
                                    <input type="number" name="qty_produksi" id="qty_produksi"
                                        class="form-control" required step="0.001" min="0.001"
                                        value="{{ old('qty_produksi', rtrim(rtrim(number_format((float) $check->qty_produksi, 3, '.', ''), '0'), '.')) }}">
                                    <small class="text-muted">Qty PO: {{ $qtyFmt }} unit</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Catatan</label>
                                    <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)">{{ old('notes', $check->notes) }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="panel panel-info" id="preview-panel" style="display:none;">
                            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-calculator"></i> Preview Kalkulasi Total Produksi</h4></div>
                            <div class="panel-body">
                                <table class="table table-condensed" style="margin-bottom:0;">
                                    <tr>
                                        <td width="40%">Qty Produksi</td>
                                        <td><span id="preview-qty">0</span> unit</td>
                                    </tr>
                                    <tr>
                                        <td>Netto Produk</td>
                                        <td><span id="preview-netto">0</span></td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <div id="packaging-hidden-inputs"></div>

                        <div class="row" style="margin-top:16px;">
                            <div class="col-md-12">
                                <a href="{{ route('ppic.packaging-check.show', $check->id) }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Batal</a>
                                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Perubahan</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                    <h3 class="panel-title"><i class="fa fa-calculator"></i> Kalkulator Kebutuhan Kemasan Realtime</h3>
                </div>
                <div class="panel-body">
                    <div class="row" style="margin-bottom:12px;">
                        <div class="col-md-8">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="font-weight:600;font-size:12px;">Cari & Pilih Kemasan</label>
                                <div class="input-group">
                                    <select id="select-packaging-type" class="form-control" style="width:100%;"></select>
                                    <span class="input-group-btn">
                                        <button type="button" id="btn-add-packaging" class="btn btn-success"><i class="fa fa-plus"></i> Tambah</button>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="table-selected-packaging" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th style="width:5%;">#</th>
                                    <th>Nama Kemasan</th>
                                    <th>Supplier</th>
                                    <th style="width:12%;">Qty Kebutuhan</th>
                                    <th style="width:12%;">Stok Tersedia</th>
                                    <th style="width:8%;">Status</th>
                                    <th style="width:10%;">Kekurangan</th>
                                    <th style="width:6%;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="preview-tbody">
                                <tr id="no-packaging-row">
                                    <td colspan="8" class="text-center text-muted">Belum ada kemasan dipilih. Gunakan pencarian di atas untuk menambah kemasan.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif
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
    var poItemId = {{ $poItem->id }};
    var checkId = {{ $check->id }};
    var selectedPackaging = {};
    var previewTimer = null;
    var isPreviewLoading = false;

    function formatNum(val) {
        val = parseFloat(val) || 0;
        if (val % 1 === 0) {
            return val.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
        }
        var str = val.toFixed(3).replace('.', ',');
        str = str.replace(/,?0+$/, '');
        var parts = str.split(',');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return parts.join(',');
    }

    function updatePreview() {
        var qty = parseFloat($('#qty_produksi').val()) || 0;
        $('#preview-qty').text(formatNum(qty));
        $('#preview-netto').text(formatNum(netto));
        if (qty > 0) {
            $('#preview-panel').show();
        } else {
            $('#preview-panel').hide();
        }
    }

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

    function calculatePreview() {
        var qty = parseFloat($('#qty_produksi').val()) || 0;
        var packagingIds = Object.keys(selectedPackaging).map(Number);

        if (qty <= 0 || packagingIds.length === 0) {
            var tbody = $('#preview-tbody');
            tbody.empty();
            tbody.html('<tr id="no-packaging-row"><td colspan="8" class="text-center text-muted">Belum ada kemasan dipilih. Gunakan pencarian di atas untuk menambah kemasan.</td></tr>');
            return;
        }

        if (isPreviewLoading) return;
        isPreviewLoading = true;

        var qtyKebutuhan = {};
        Object.keys(selectedPackaging).forEach(function(key) {
            qtyKebutuhan[key] = selectedPackaging[key].qty;
        });

        $.get('{{ route("ppic.packaging-check.calculate-preview") }}', {
            po_item_id: poItemId,
            qty_produksi: qty,
            packaging_ids: packagingIds,
            qty_kebutuhan: qtyKebutuhan,
        }, function(res) {
            if (!res.success) return;

            var tbody = $('#preview-tbody');
            tbody.empty();
            var keys = Object.keys(selectedPackaging);
            if (keys.length === 0) {
                tbody.html('<tr id="no-packaging-row"><td colspan="8" class="text-center text-muted">Belum ada kemasan dipilih. Gunakan pencarian di atas untuk menambah kemasan.</td></tr>');
                return;
            }
            keys.forEach(function(key, idx) {
                var item = selectedPackaging[key];
                var detail = res.details.find(function(d) { return d.packaging_type_id == key; });
                var stokTersedia = detail ? detail.stok_tersedia : 0;
                var status = detail ? detail.status : 'KURANG';
                var kekurangan = detail ? detail.kekurangan : 0;
                var supplierName = item.supplier_name || '-';

                var statusHtml = status === 'CUKUP'
                    ? '<span class="label label-success">CUKUP</span>'
                    : '<span class="label label-danger">KURANG</span>';

                var stokHtml = stokTersedia > 0
                    ? '<span class="text-success">' + formatNum(stokTersedia) + '</span>'
                    : '<span class="text-muted">' + formatNum(stokTersedia) + '</span>';

                var kekuranganHtml = kekurangan > 0
                    ? '<span class="text-danger">' + formatNum(kekurangan) + '</span>'
                    : '<span class="text-success">0</span>';

                var tr = '<tr>' +
                    '<td>' + (idx + 1) + '</td>' +
                    '<td><strong>' + $('<span>').text(item.text).html() + '</strong></td>' +
                    '<td>' + (supplierName !== '-' ? $('<span>').text(supplierName).html() : '<span class="text-muted">-</span>') + '</td>' +
                    '<td class="col-kebutuhan">' +
                        '<input type="number" class="form-control input-sm qty-kebutuhan" data-key="' + key + '" value="' + item.qty + '" step="0.001" min="0.001" style="width:100%;">' +
                    '</td>' +
                    '<td class="col-stok">' + stokHtml + '</td>' +
                    '<td class="col-status">' + statusHtml + '</td>' +
                    '<td class="col-kekurangan">' + kekuranganHtml + '</td>' +
                    '<td class="text-center">' +
                        '<button type="button" class="btn btn-danger btn-xs btn-remove-packaging" data-key="' + key + '"><i class="fa fa-trash"></i></button>' +
                    '</td>' +
                    '</tr>';
                tbody.append(tr);
            });
            syncHiddenInputs();
            isPreviewLoading = false;
        }).always(function() {
            isPreviewLoading = false;
        });
    }

    function debouncedPreview() {
        updatePreview();
        clearTimeout(previewTimer);
        previewTimer = setTimeout(calculatePreview, 600);
    }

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

    $('#select-packaging-type').select2({
        ajax: {
            url: '{{ route("ppic.packaging-check.search-packaging-types") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return { search: params.term, page: params.page || 1 };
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
        templateResult: function(data) {
            if (!data.id) return data.text;
            var html = '<div>' + $('<span>').text(data.text).html();
            if (data.total_stok !== undefined) {
                html += ' <small class="text-muted">(Stok: ' + data.total_stok + ')</small>';
            }
            html += '</div>';
            return $(html);
        },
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
        select.val(null).trigger('change');
        calculatePreview();
    });

    $(document).on('click', '.btn-remove-packaging', function() {
        var key = $(this).data('key');
        delete selectedPackaging[key];
        calculatePreview();
    });

    $(document).on('input', '.qty-kebutuhan', function() {
        var key = $(this).data('key');
        var val = parseFloat($(this).val()) || 0;
        if (selectedPackaging[key]) {
            selectedPackaging[key].qty = val;
            syncHiddenInputs();
        }
        clearTimeout(previewTimer);
        previewTimer = setTimeout(calculatePreview, 600);
    });

    $('#form-edit').on('submit', function(e) {
        if (Object.keys(selectedPackaging).length === 0) {
            e.preventDefault();
            alert('Silakan pilih minimal satu kemasan.');
            return false;
        }
    });

    $('#qty_produksi').on('input', function() {
        var qtyProduksi = parseFloat($(this).val()) || 0;
        if (qtyProduksi > 0 && Object.keys(selectedPackaging).length > 0) {
            Object.keys(selectedPackaging).forEach(function(key) {
                selectedPackaging[key].qty = qtyProduksi;
            });
        }
        debouncedPreview();
    });

    updatePreview();
    calculatePreview();
});
</script>
@endpush