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
            $totalCheckedQty = $existingChecks->sum('qty_produksi');
            $poQty = (float) $poItem->qty;
            $remainingQty = max(0, $poQty - $totalCheckedQty);
            $allSelesai = $existingChecks->every(fn($c) => $c->booking_status === 'Selesai');
        @endphp
        <div class="panel panel-warning" style="margin-bottom:16px;">
            <div class="panel-heading" style="padding:8px 15px;">
                <h4 class="panel-title" style="font-size:13px;">
                    <i class="fa fa-exclamation-triangle"></i>
                    PO ini sudah memiliki <strong>{{ $existingChecks->count() }} sesi pengecekan</strong>
                </h4>
            </div>
            <div class="panel-body" style="padding:8px 15px;">
                <table class="table table-condensed table-bordered" style="margin-bottom:10px;font-size:12px;">
                    <tr>
                        <th style="text-align:center;width:25%;">Qty PO</th>
                        <th style="text-align:center;width:25%;">Total Dicek</th>
                        <th style="text-align:center;width:25%;">Sisa</th>
                        <th style="text-align:center;width:25%;">Status</th>
                    </tr>
                    <tr>
                        <td style="text-align:center;"><strong>{{ $fmtQty($poQty) }}</strong> unit</td>
                        <td style="text-align:center;"><strong>{{ $fmtQty($totalCheckedQty) }}</strong> unit</td>
                        <td style="text-align:center;"><strong>{{ $fmtQty($remainingQty) }}</strong> unit</td>
                        <td style="text-align:center;">
                            @if ($allSelesai)
                                <span class="badge badge-success">Semua Selesai</span>
                            @else
                                <span class="badge badge-warning">Belum Selesai</span>
                            @endif
                        </td>
                    </tr>
                </table>
                @foreach ($existingChecks as $i => $ec)
                    @php
                        $bookingStatus = $ec->booking_status;
                        $statusBadge = '';
                        if ($bookingStatus === 'Selesai') {
                            $statusBadge = '<span class="badge badge-success">Selesai</span>';
                        } elseif ($bookingStatus === 'Ada Booking Aktif') {
                            $statusBadge = '<span class="badge badge-warning">Booking Aktif</span>';
                        } else {
                            $statusBadge = '<span class="badge badge-secondary" style="background:#6c757d;color:#fff;">Hanya Cek</span>';
                        }
                    @endphp
                    <div style="display:flex;align-items:center;justify-content:space-between;{{ $i > 0 ? 'border-top:1px solid #f0f0f0;margin-top:8px;padding-top:8px;' : '' }}">
                        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                            <strong style="font-size:11px;min-width:42px;">Check {{ $i + 1 }}</strong>
                            <span style="font-size:12px;color:#999;">{{ $ec->created_at->format('d/m/Y H:i') }}</span>
                            <strong style="font-size:12px;">{{ $fmtQty($ec->qty_produksi) }} unit</strong>
                            {!! $statusBadge !!}
                        </div>
                        <a href="{{ route('ppic.packaging-check.show', $ec->id) }}" class="btn btn-info btn-xs"><i class="fa fa-eye"></i> Lihat Detail Pengecekan</a>
                    </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    @if(!$formula || $formula->status !== 'release')
        <div class="col-md-12">
            <div class="alert alert-danger">
                <i class="fa fa-exclamation-triangle"></i>
                <strong>Perhatian:</strong> Formulasi produk ini belum berstatus Release. Pengecekan kebutuhan kemasan tidak dapat dilakukan.
            </div>
        </div>
    @else
        <div class="col-md-4">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ $page }}</h3>
                </div>
                <div class="panel-body">
                    <form action="{{ route('ppic.packaging-check.store') }}" method="POST" id="form-create-check">
                        @csrf
                        <input type="hidden" name="po_item_id" value="{{ $poItem->id }}">
                        <input type="hidden" name="overhead_type" value="None">
                        <input type="hidden" name="overhead_value" value="0">

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Qty Produksi <span class="text-danger">*</span></label>
                                    <input type="number" name="qty_produksi" id="qty_produksi"
                                        class="form-control" required step="0.001" min="0.001"
                                        placeholder="Jumlah unit produksi"
                                        value="{{ old('qty_produksi', $poItem->qty) }}">
                                    <small class="text-muted">Qty PO: {{ $qtyFmt }} unit</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Catatan</label>
                                    <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)">{{ old('notes') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="panel panel-info" id="preview-panel" style="display:none;">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-calculator"></i> Preview Kalkulasi Total Produksi</h4>
                            </div>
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
                                <a href="{{ route('ppic.packaging-check.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Simpan Pengecekan
                                </button>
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
                    <div>
                        <button type="button" class="btn btn-success btn-sm" id="btn-capture">
                            <i class="fa fa-camera"></i> Capture
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" id="btn-calc-print">
                            <i class="fa fa-print"></i> Print PDF
                        </button>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="row" style="margin-bottom:12px;">
                        <div class="col-md-10">
                            <div class="form-group" style="margin-bottom:0;">
                                <label style="font-weight:600;font-size:12px;">Cari & Pilih Kemasan</label>
                                <div class="input-group" style="width:100%;">
                                    <select id="select-packaging-type" class="form-control" style="width:100%;"></select>
                                    <span class="input-group-btn">
                                        <button type="button" id="btn-add-packaging" class="btn btn-success">
                                            <i class="fa fa-plus"></i> Tambah
                                        </button>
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
        {{-- Modal Capture Result --}}
        <div class="modal fade" id="modal-capture" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title"><i class="fa fa-camera"></i> Hasil Capture Kalkulator</h4>
                    </div>
                    <div class="modal-body text-center" style="max-height:70vh;overflow-y:auto;">
                        <div id="capture-loading" class="text-center" style="padding:40px;">
                            <i class="fa fa-spinner fa-spin fa-2x"></i>
                            <p>Memproses...</p>
                        </div>
                        <div id="capture-result" style="display:none;">
                            <img id="capture-image" src="" alt="Capture Result" style="max-width:100%;border:1px solid #ddd;border-radius:4px;box-shadow:0 2px 8px rgba(0,0,0,.1);">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-success" id="btn-capture-download">
                            <i class="fa fa-download"></i> Download
                        </button>
                        <button type="button" class="btn btn-info" id="btn-capture-copy">
                            <i class="fa fa-copy"></i> Copy Image
                        </button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                    </div>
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
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
$(document).ready(function() {
    var netto = {{ (float) ($poItem->netto ?? 0) }};
    var poItemId = {{ $poItem->id }};
    var LS_KEY = 'pc_selected_packaging_' + poItemId;
    var selectedPackaging = {};
    var previewTimer = null;
    var isPreviewLoading = false;
    var capturedCanvas = null;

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
            container.append('<input type="hidden" name="packaging_types[' + idx + '][packaging_type_id]" value="' + item.id + '">');
            container.append('<input type="hidden" name="packaging_types[' + idx + '][qty_kebutuhan]" value="' + item.qty + '">');
        });
    }

    function saveToLocalStorage() {
        try {
            var data = {};
            Object.keys(selectedPackaging).forEach(function(key) {
                data[key] = selectedPackaging[key];
            });
            localStorage.setItem(LS_KEY, JSON.stringify(data));
        } catch(e) {}
    }

    function loadFromLocalStorage() {
        try {
            var raw = localStorage.getItem(LS_KEY);
            if (raw) {
                var data = JSON.parse(raw);
                Object.keys(data).forEach(function(key) {
                    selectedPackaging[key] = data[key];
                });
                if (Object.keys(selectedPackaging).length > 0) {
                    calculatePreview();
                }
            }
        } catch(e) {}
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

        $('#preview-tbody tr').each(function() {
            $(this).find('.col-stok, .col-status, .col-kekurangan').html('<i class="fa fa-spinner fa-pulse text-muted"></i>');
        });

        var qtyKebutuhan = {};
        Object.keys(selectedPackaging).forEach(function(key) {
            qtyKebutuhan[key] = selectedPackaging[key].qty;
        });

        if (isPreviewLoading) return;
        isPreviewLoading = true;
        $.get('{{ route("ppic.packaging-check.calculate-preview") }}', {
            po_item_id: poItemId,
            qty_produksi: qty,
            packaging_ids: packagingIds,
            qty_kebutuhan: qtyKebutuhan,
        }, function(res) {
            if (!res.success) return;

            var tbody = $('#preview-tbody');
            var keys = Object.keys(selectedPackaging);
            if (keys.length === 0) {
                tbody.empty();
                tbody.html('<tr id="no-packaging-row"><td colspan="8" class="text-center text-muted">Belum ada kemasan dipilih. Gunakan pencarian di atas untuk menambah kemasan.</td></tr>');
                return;
            }
            tbody.empty();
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
            return $('<span>').text(data.text);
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
            supplier_id: item.supplier_id || null,
            supplier_name: item.supplier_name || null,
            qty: qtyProduksi,
        };
        select.val(null).trigger('change');
        saveToLocalStorage();
        calculatePreview();
    });

    $(document).on('click', '.btn-remove-packaging', function() {
        var key = $(this).data('key');
        delete selectedPackaging[key];
        saveToLocalStorage();
        calculatePreview();
    });

    $(document).on('input', '.qty-kebutuhan', function() {
        var key = $(this).data('key');
        var val = parseFloat($(this).val()) || 0;
        if (selectedPackaging[key]) {
            selectedPackaging[key].qty = val;
            syncHiddenInputs();
            saveToLocalStorage();
        }
        clearTimeout(previewTimer);
        previewTimer = setTimeout(calculatePreview, 600);
    });

    $('#form-create-check').on('submit', function(e) {
        if (Object.keys(selectedPackaging).length === 0) {
            e.preventDefault();
            alert('Silakan pilih minimal satu kemasan.');
            return false;
        }
        try { localStorage.removeItem(LS_KEY); } catch(e) {}
    });

    $('#qty_produksi').on('input', function() {
        var qtyProduksi = parseFloat($(this).val()) || 0;
        if (qtyProduksi > 0 && Object.keys(selectedPackaging).length > 0) {
            Object.keys(selectedPackaging).forEach(function(key) {
                selectedPackaging[key].qty = qtyProduksi;
            });
            saveToLocalStorage();
        }
        debouncedPreview();
    });

    loadFromLocalStorage();
    updatePreview();

    $('#btn-capture').on('click', function() {
        var qty = $('#qty_produksi').val();
        if (!qty || parseFloat(qty) <= 0) {
            alert('Isi Qty Produksi terlebih dahulu.');
            return;
        }
        if (Object.keys(selectedPackaging).length === 0) {
            alert('Silakan pilih minimal satu kemasan terlebih dahulu.');
            return;
        }

        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Capturing...');
        $('#capture-image').attr('src', '');
        $('#modal-capture').modal('show');
        $('#capture-loading').show();
        $('#capture-result').hide();

        setTimeout(function() {
            var poRows = $('.panel:has(.panel-title:contains("Informasi Purchase Order")) .table tr');
            var productName = poRows.eq(1).find('td').eq(0).text().trim();
            var nettoText = $.trim(poRows.eq(2).find('td').eq(0).text());
            var formulaNo = poRows.eq(2).find('td').eq(1).text().trim();

            var calcPanel = btn.closest('.panel');
            var calcTable = calcPanel.find('table').clone(true, true);
            calcTable.find('.btn, .btn-remove-packaging, button').remove();
            calcTable.find('input').each(function() {
                var val = $(this).val() || '0';
                $(this).replaceWith('<span style="font-weight:600;">' + val + '</span>');
            });

            var temp = $('<div>').css({
                'width': '800px',
                'padding': '20px',
                'background': '#fff',
                'font-family': 'Arial, sans-serif',
                'font-size': '12px',
                'color': '#333',
                'position': 'absolute',
                'left': '-9999px',
                'top': '0'
            }).appendTo('body');

            temp.append('<h2 style="margin:0 0 4px 0;font-size:16px;">Kalkulator Kebutuhan Kemasan</h2>');
            temp.append('<div style="font-size:11px;color:#666;margin-bottom:12px;border-bottom:2px solid #333;padding-bottom:8px;">Formula: ' + formulaNo + '</div>');

            var infoHtml =
                '<table style="width:100%;border-collapse:collapse;margin-bottom:12px;font-size:12px;">' +
                '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;width:120px;">Nama Produk</td><td style="padding:4px 8px;border:1px solid #ddd;">' + productName + '</td></tr>' +
                '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;">Netto Produk</td><td style="padding:4px 8px;border:1px solid #ddd;">' + nettoText + '</td></tr>' +
                '</table>';
            temp.append(infoHtml);
            temp.append(calcTable);

            html2canvas(temp[0], {
                scale: 2,
                useCORS: true,
                backgroundColor: '#ffffff',
                logging: false
            }).then(function(canvas) {
                capturedCanvas = canvas;
                $('#capture-image').attr('src', canvas.toDataURL('image/png'));
                $('#capture-loading').hide();
                $('#capture-result').show();
            }).catch(function(err) {
                $('#modal-capture').modal('hide');
                alert('Gagal mengambil screenshot: ' + err.message);
            }).finally(function() {
                temp.remove();
                btn.prop('disabled', false).html('<i class="fa fa-camera"></i> Capture');
            });
        }, 100);
    });

    $('#btn-capture-download').on('click', function() {
        if (!capturedCanvas) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Download...');

        setTimeout(function() {
            var link = document.createElement('a');
            link.download = 'Kalkulator_Kebutuhan_Kemasan_' + new Date().toISOString().slice(0, 10) + '.png';
            link.href = capturedCanvas.toDataURL('image/png');
            link.click();
            btn.prop('disabled', false).html('<i class="fa fa-download"></i> Download');
        }, 100);
    });

    $('#btn-capture-copy').on('click', function() {
        if (!capturedCanvas) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Copy...');

        setTimeout(function() {
            capturedCanvas.toBlob(function(blob) {
                try {
                    navigator.clipboard.write([
                        new ClipboardItem({ 'image/png': blob })
                    ]).then(function() {
                        btn.prop('disabled', false).html('<i class="fa fa-copy"></i> Copy Image');
                        alert('Gambar berhasil disalin ke clipboard.');
                    }).catch(function() {
                        btn.prop('disabled', false).html('<i class="fa fa-copy"></i> Copy Image');
                        alert('Gagal menyalin gambar. Coba gunakan tombol Download.');
                    });
                } catch (e) {
                    btn.prop('disabled', false).html('<i class="fa fa-copy"></i> Copy Image');
                    alert('Browser tidak mendukung copy image. Gunakan tombol Download.');
                }
            });
        }, 100);
    });

    $('#btn-calc-print').on('click', function() {
        var qty = $('#qty_produksi').val();
        if (!qty || parseFloat(qty) <= 0) {
            alert('Isi Qty Produksi terlebih dahulu.');
            return;
        }
        var packagingIds = Object.keys(selectedPackaging).map(Number);
        if (packagingIds.length === 0) {
            alert('Silakan pilih minimal satu kemasan terlebih dahulu.');
            return;
        }

        var qtyKebutuhan = {};
        Object.keys(selectedPackaging).forEach(function(key) {
            qtyKebutuhan[key] = selectedPackaging[key].qty;
        });

        var url = '{{ route("ppic.packaging-check.calculator-print") }}'
            + '?po_item_id={{ $poItem->id }}'
            + '&qty_produksi=' + encodeURIComponent(qty)
            + '&packaging_ids[]=' + packagingIds.join('&packaging_ids[]=')
            + Object.keys(qtyKebutuhan).map(function(k) {
                return '&qty_kebutuhan[' + k + ']=' + encodeURIComponent(qtyKebutuhan[k]);
            }).join('');
        window.open(url, '_blank');
    });
});
</script>
@endpush